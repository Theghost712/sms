<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\DatabaseConnection;
use PDO;

class AttendanceRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    public function getEnrolledStudents(int $courseId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.student_id, u.email AS student_email
             FROM enrollments e
             JOIN users u ON u.id = e.student_id
             WHERE e.course_id = :course_id
             ORDER BY u.email ASC"
        );
        $stmt->execute([':course_id' => $courseId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTeacherCourses(int $teacherId): array
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT c.id, c.course_name, c.course_code
             FROM courses c
             INNER JOIN enrollments e ON e.course_id = c.id
             ORDER BY c.course_name ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllCourses(): array
    {
        $stmt = $this->db->query("SELECT id, course_name, course_code FROM courses ORDER BY course_name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markAttendance(array $records, int $courseId, string $date, int $markedBy): int
    {
        $count = 0;
        $stmt = $this->db->prepare(
            "INSERT INTO attendance (student_id, course_id, date, status, remarks, marked_by)
             VALUES (:student_id, :course_id, :date, :status, :remarks, :marked_by)
             ON DUPLICATE KEY UPDATE 
                status = VALUES(status),
                remarks = VALUES(remarks),
                marked_by = VALUES(marked_by),
                updated_at = CURRENT_TIMESTAMP"
        );

        foreach ($records as $record) {
            $stmt->execute([
                ':student_id' => $record['student_id'],
                ':course_id' => $courseId,
                ':date' => $date,
                ':status' => $record['status'],
                ':remarks' => $record['remarks'] ?? null,
                ':marked_by' => $markedBy,
            ]);
            $count++;
        }

        return $count;
    }

    public function getAttendanceForDate(int $courseId, string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.student_id, u.email AS student_email, a.status, a.remarks
             FROM attendance a
             JOIN users u ON u.id = a.student_id
             WHERE a.course_id = :course_id AND a.date = :date
             ORDER BY u.email ASC"
        );
        $stmt->execute([':course_id' => $courseId, ':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAttendanceReport(int $courseId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $sql = "SELECT 
                    a.student_id,
                    u.email AS student_email,
                    COUNT(CASE WHEN a.status = 'present' THEN 1 END) AS days_present,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) AS days_absent,
                    COUNT(CASE WHEN a.status = 'late' THEN 1 END) AS days_late,
                    COUNT(CASE WHEN a.status = 'excused' THEN 1 END) AS days_excused,
                    COUNT(*) AS total_classes,
                    ROUND(COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0), 1) AS attendance_rate
                 FROM attendance a
                 JOIN users u ON u.id = a.student_id
                 WHERE a.course_id = :course_id";

        $params = [':course_id' => $courseId];

        if ($fromDate) {
            $sql .= " AND a.date >= :from_date";
            $params[':from_date'] = $fromDate;
        }
        if ($toDate) {
            $sql .= " AND a.date <= :to_date";
            $params[':to_date'] = $toDate;
        }

        $sql .= " GROUP BY a.student_id, u.email ORDER BY u.email ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAtRiskStudents(): array
    {
        $stmt = $this->db->query("SELECT * FROM at_risk_students ORDER BY attendance_rate ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStudentAttendance(int $studentId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM attendance_summary WHERE student_id = :student_id ORDER BY course_name ASC");
        $stmt->execute([':student_id' => $studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
