<?php
/**
 * Course Repository
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Database\DatabaseConnection;
use App\Models\Course;
use PDO;
use PDOException;
use RuntimeException;

class CourseRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    /**
     * Create new course
     */
    public function create(array $data): int
    {
        try {
            $sql = "INSERT INTO courses (course_name, course_code, created_at) 
                    VALUES (:name, :code, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':name' => $data['course_name'],
                ':code' => $data['course_code']
            ]);

            return (int)$this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('Course creation failed: ' . $e->getMessage());
            
            if ($e->getCode() == 23000) {
                throw new RuntimeException('Course code already exists.');
            }
            
            throw new RuntimeException('Failed to create course.');
        }
    }

    /**
     * Find course by ID
     */
    public function findById(int $id): ?Course
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM courses WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            $course = $stmt->fetch();
            return $course ? new Course($course) : null;

        } catch (PDOException $e) {
            error_log('Course fetch failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch course.');
        }
    }

    /**
     * Find course by code
     */
    public function findByCode(string $code): ?Course
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM courses WHERE course_code = :code");
            $stmt->execute([':code' => $code]);
            
            $course = $stmt->fetch();
            return $course ? new Course($course) : null;

        } catch (PDOException $e) {
            error_log('Course fetch by code failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch course.');
        }
    }

    /**
     * Get all courses
     */
    public function getAll(int $page = 1, int $perPage = 20): array
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $countStmt = $this->db->query("SELECT COUNT(*) FROM courses");
            $total = (int)$countStmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT c.*, 
                        (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
                 FROM courses c 
                 ORDER BY c.created_at DESC 
                 LIMIT :limit OFFSET :offset"
            );
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $courses = [];
            while ($row = $stmt->fetch()) {
                $courses[] = [
                    'course' => new Course($row),
                    'student_count' => $row['student_count']
                ];
            }

            return [
                'courses' => $courses,
                'total' => $total,
                'pages' => ceil($total / $perPage),
                'current_page' => $page
            ];

        } catch (PDOException $e) {
            error_log('Courses fetch all failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch courses.');
        }
    }

    /**
     * Update course
     */
    public function update(int $id, array $data): bool
    {
        try {
            $updates = [];
            $params = [':id' => $id];

            if (isset($data['course_name'])) {
                $updates[] = "course_name = :name";
                $params[':name'] = $data['course_name'];
            }

            if (isset($data['course_code'])) {
                $updates[] = "course_code = :code";
                $params[':code'] = $data['course_code'];
            }

            if (empty($updates)) {
                return false;
            }

            $sql = "UPDATE courses SET " . implode(', ', $updates) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($params);

        } catch (PDOException $e) {
            error_log('Course update failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to update course.');
        }
    }

    /**
     * Delete course
     */
    public function delete(int $id): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM courses WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('Course deletion failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete course.');
        }
    }

    /**
     * Search courses
     */
    public function search(string $query): array
    {
        try {
            $searchTerm = "%{$query}%";
            $stmt = $this->db->prepare(
                "SELECT * FROM courses 
                 WHERE course_name LIKE :query 
                    OR course_code LIKE :query2 
                 ORDER BY course_name"
            );
            $stmt->execute([
                ':query' => $searchTerm,
                ':query2' => $searchTerm
            ]);

            $courses = [];
            while ($row = $stmt->fetch()) {
                $courses[] = new Course($row);
            }

            return $courses;

        } catch (PDOException $e) {
            error_log('Course search failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to search courses.');
        }
    }

    /**
     * Get total courses count
     */
    public function countAll(): int
    {
        try {
            return (int)$this->db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        } catch (PDOException $e) {
            error_log('Count courses failed: ' . $e->getMessage());
            return 0;
        }
    }
}
