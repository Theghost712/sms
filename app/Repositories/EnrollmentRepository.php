<?php
/**
 * Enrollment Repository
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Database\DatabaseConnection;
use App\Models\Enrollment;
use PDO;
use PDOException;
use RuntimeException;

class EnrollmentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    /**
     * Enroll student in course
     */
    public function enroll(int $studentId, int $courseId): int
    {
        try {
            $sql = "INSERT INTO enrollments (student_id, course_id, created_at) 
                    VALUES (:student_id, :course_id, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':student_id' => $studentId,
                ':course_id' => $courseId
            ]);

            return (int)$this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('Enrollment failed: ' . $e->getMessage());
            
            if ($e->getCode() == 23000) {
                throw new RuntimeException('Student is already enrolled in this course.');
            }
            
            throw new RuntimeException('Failed to enroll student.');
        }
    }

    /**
     * Update grade
     */
    public function updateGrade(int $enrollmentId, ?float $grade): bool
    {
        try {
            $sql = "UPDATE enrollments SET grade = :grade WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([
                ':grade' => $grade,
                ':id' => $enrollmentId
            ]);

        } catch (PDOException $e) {
            error_log('Grade update failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to update grade.');
        }
    }

    /**
     * Get student enrollments
     */
    public function getStudentEnrollments(int $studentId): array
    {
        try {
            $sql = "SELECT e.*, c.course_name, c.course_code 
                    FROM enrollments e 
                    JOIN courses c ON e.course_id = c.id 
                    WHERE e.student_id = :student_id 
                    ORDER BY c.course_name";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':student_id' => $studentId]);

            return $stmt->fetchAll();

        } catch (PDOException $e) {
            error_log('Student enrollments fetch failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch enrollments.');
        }
    }

    /**
     * Get course enrollments with student details
     */
    public function getCourseEnrollments(int $courseId): array
    {
        try {
            $sql = "SELECT e.*, u.name as student_name, u.email as student_email 
                    FROM enrollments e 
                    JOIN users u ON e.student_id = u.id 
                    WHERE e.course_id = :course_id 
                    ORDER BY u.name";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':course_id' => $courseId]);

            return $stmt->fetchAll();

        } catch (PDOException $e) {
            error_log('Course enrollments fetch failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch enrollments.');
        }
    }

    /**
     * Remove enrollment
     */
    public function removeEnrollment(int $enrollmentId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM enrollments WHERE id = :id");
            return $stmt->execute([':id' => $enrollmentId]);
        } catch (PDOException $e) {
            error_log('Enrollment removal failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to remove enrollment.');
        }
    }

    /**
     * Get enrollment statistics
     */
    public function getStatistics(): array
    {
        try {
            $stats = [];
            
            // Total enrollments
            $stats['total_enrollments'] = (int)$this->db
                ->query("SELECT COUNT(*) FROM enrollments")
                ->fetchColumn();

            // Average grade
            $stmt = $this->db->query(
                "SELECT AVG(grade) FROM enrollments WHERE grade IS NOT NULL"
            );
            $stats['average_grade'] = round((float)$stmt->fetchColumn(), 2);

            // Enrollments per course
            $stmt = $this->db->query(
                "SELECT c.course_name, COUNT(e.id) as count 
                 FROM courses c 
                 LEFT JOIN enrollments e ON c.id = e.course_id 
                 GROUP BY c.id 
                 ORDER BY count DESC 
                 LIMIT 5"
            );
            $stats['top_courses'] = $stmt->fetchAll();

            return $stats;

        } catch (PDOException $e) {
            error_log('Enrollment statistics failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if student is enrolled in course
     */
    public function isEnrolled(int $studentId, int $courseId): bool
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM enrollments 
                 WHERE student_id = :student_id AND course_id = :course_id"
            );
            $stmt->execute([
                ':student_id' => $studentId,
                ':course_id' => $courseId
            ]);

            return (int)$stmt->fetchColumn() > 0;

        } catch (PDOException $e) {
            error_log('Enrollment check failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Bulk update grades
     */
    public function bulkUpdateGrades(array $grades): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "UPDATE enrollments SET grade = :grade WHERE id = :id"
            );

            foreach ($grades as $enrollmentId => $grade) {
                $stmt->execute([
                    ':grade' => $grade,
                    ':id' => $enrollmentId
                ]);
            }

            $this->db->commit();
            return true;

        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log('Bulk grade update failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to update grades.');
        }
    }
}
