<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\EnrollmentRepository;
use App\Repositories\UserRepository;
use App\Repositories\AttendanceRepository;
use App\Utils\SecurityUtils;

class ReportCardController
{
    private EnrollmentRepository $enrollmentRepo;
    private UserRepository $userRepo;
    private AttendanceRepository $attendanceRepo;
    private SecurityUtils $security;

    public function __construct()
    {
        $this->security = new SecurityUtils();
        $this->enrollmentRepo = new EnrollmentRepository($this->security);
        $this->userRepo = new UserRepository($this->security);
        $this->attendanceRepo = new AttendanceRepository();
    }

    /**
     * Student's own report card
     */
    public function myReport(): void
    {
        $user = $_SESSION['user'] ?? [];
        $studentId = (int) $user['id'];

        $this->renderReportCard($studentId);
    }

    /**
     * Admin/Teacher viewing a student's report card
     */
    public function studentReport(): void
    {
        $studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$studentId) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Invalid student ID.');
            header('Location: /?route=students');
            exit;
        }

        $this->renderReportCard($studentId);
    }

    /**
     * Render the report card for a student
     */
    private function renderReportCard(int $studentId): void
    {
        $user = $this->userRepo->findById($studentId);
        if (!$user) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Student not found.');
            header('Location: /?route=dashboard');
            exit;
        }

        $student = $user->toArray();
        $enrollments = $this->enrollmentRepo->getStudentEnrollments($studentId);
        $stats = $this->calculateStats($enrollments);
        $attendance = $this->attendanceRepo->getStudentAttendance($studentId);
        $attendanceStats = $this->calculateAttendanceStats($attendance);
        $academicYear = date('Y');
        $term = $this->getCurrentTerm();

        require VIEW_PATH . '/reports/student-report-card.php';
    }

    /**
     * Generate printable version (opens in new tab for printing)
     */
    public function printReport(): void
    {
        $studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$studentId) {
            // If no ID, show own report card
            $user = $_SESSION['user'] ?? [];
            $studentId = (int) $user['id'];
        }

        $user = $this->userRepo->findById($studentId);
        if (!$user) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Student not found.');
            header('Location: /?route=dashboard');
            exit;
        }

        $student = $user->toArray();
        $enrollments = $this->enrollmentRepo->getStudentEnrollments($studentId);
        $stats = $this->calculateStats($enrollments);
        $attendance = $this->attendanceRepo->getStudentAttendance($studentId);
        $attendanceStats = $this->calculateAttendanceStats($attendance);
        $academicYear = date('Y');
        $term = $this->getCurrentTerm();

        require VIEW_PATH . '/reports/student-report-card-print.php';
    }

    /**
     * List all students with report card links (Admin/Teacher view)
     */
    public function index(): void
    {
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $db = \App\Database\DatabaseConnection::getInstance()->getConnection();
        
        $totalStmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'Student'");
        $total = (int) $totalStmt->fetchColumn();
        $totalPages = (int) ceil($total / $perPage);

        $stmt = $db->prepare("
            SELECT id, name, email, created_at 
            FROM users 
            WHERE role = 'Student' 
            ORDER BY id 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$perPage, $offset]);
        $students = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Decrypt names and get grade averages
        foreach ($students as &$student) {
            if (!empty($student['name'])) {
                try {
                    $student['name'] = $this->security->decrypt($student['name']);
                } catch (\Exception $e) {
                    $student['name'] = 'Encrypted';
                }
            }

            // Get average grade
            $avgStmt = $db->prepare("
                SELECT AVG(grade) as avg_grade, COUNT(*) as course_count
                FROM enrollments 
                WHERE student_id = ? AND grade IS NOT NULL
            ");
            $avgStmt->execute([$student['id']]);
            $avg = $avgStmt->fetch(\PDO::FETCH_ASSOC);
            $student['avg_grade'] = $avg['avg_grade'] ? round((float) $avg['avg_grade'], 1) : null;
            $student['course_count'] = (int) $avg['course_count'];
            $student['letter_grade'] = $student['avg_grade'] !== null ? $this->getLetterGrade($student['avg_grade']) : 'N/A';
        }
        unset($student);

        require VIEW_PATH . '/reports/index.php';
    }

    /**
     * Calculate grade statistics
     */
    private function calculateStats(array $enrollments): array
    {
        $grades = [];
        $courseCount = 0;
        $gradedCount = 0;

        foreach ($enrollments as $e) {
            $courseCount++;
            if ($e['grade'] !== null) {
                $gradedCount++;
                $grades[] = (float) $e['grade'];
            }
        }

        $average = !empty($grades) ? round(array_sum($grades) / count($grades), 1) : null;
        $highest = !empty($grades) ? max($grades) : null;
        $lowest = !empty($grades) ? min($grades) : null;

        return [
            'total_courses' => $courseCount,
            'graded_courses' => $gradedCount,
            'ungraded_courses' => $courseCount - $gradedCount,
            'average' => $average,
            'highest' => $highest,
            'lowest' => $lowest,
            'letter_grade' => $average !== null ? $this->getLetterGrade($average) : 'N/A',
            'gpa' => $average !== null ? $this->getGPA($average) : null,
        ];
    }

    /**
     * Calculate attendance statistics
     */
    private function calculateAttendanceStats(array $attendance): array
    {
        $total = count($attendance);
        $present = 0;
        $absent = 0;
        $late = 0;

        foreach ($attendance as $record) {
            match ($record['status']) {
                'present' => $present++,
                'absent' => $absent++,
                'late' => $late++,
                default => null,
            };
        }

        $attendanceRate = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        return [
            'total_days' => $total,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'attendance_rate' => $attendanceRate,
        ];
    }

    /**
     * Convert numeric grade to letter grade
     */
    public function getLetterGrade(float $grade): string
    {
        return match(true) {
            $grade >= 90 => 'A',
            $grade >= 80 => 'B',
            $grade >= 70 => 'C',
            $grade >= 60 => 'D',
            default => 'F',
        };
    }

    /**
     * Convert numeric grade to GPA points
     */
    private function getGPA(float $grade): float
    {
        return match(true) {
            $grade >= 90 => 4.0,
            $grade >= 80 => 3.0,
            $grade >= 70 => 2.0,
            $grade >= 60 => 1.0,
            default => 0.0,
        };
    }

    /**
     * Get current academic term
     */
    private function getCurrentTerm(): string
    {
        $month = (int) date('n');
        return match(true) {
            $month >= 1 && $month <= 4 => 'First Term',
            $month >= 5 && $month <= 8 => 'Second Term',
            default => 'Third Term',
        };
    }
}
