<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\EnrollmentRepository;
use App\Repositories\AttendanceRepository;
use App\Repositories\UserRepository;
use App\Repositories\CourseRepository;
use App\Utils\SecurityUtils;
use PDO;

class AnalyticsController
{
    private EnrollmentRepository $enrollmentRepo;
    private AttendanceRepository $attendanceRepo;
    private UserRepository $userRepo;
    private CourseRepository $courseRepo;
    private SecurityUtils $security;

    public function __construct()
    {
        $this->security = new SecurityUtils();
        $this->enrollmentRepo = new EnrollmentRepository($this->security);
        $this->attendanceRepo = new AttendanceRepository();
        $this->userRepo = new UserRepository($this->security);
        $this->courseRepo = new CourseRepository();
    }

    /**
     * Main analytics dashboard
     */
    public function index(): void
    {
        $db = \App\Database\DatabaseConnection::getInstance()->getConnection();

        // Overall statistics
        $overallStats = $this->getOverallStats($db);

        // Grade distribution
        $gradeDistribution = $this->getGradeDistribution($db);

        // Top performing courses
        $topCourses = $this->getTopCourses($db);

        // At-risk students (average < 60)
        $atRiskStudents = $this->getAtRiskStudents($db);

        // Attendance trends
        $attendanceTrends = $this->getAttendanceTrends($db);

        require VIEW_PATH . '/analytics/index.php';
    }

    /**
     * Student-specific analytics
     */
    public function studentAnalytics(): void
    {
        $studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$studentId) {
            $user = $_SESSION['user'] ?? [];
            $studentId = (int) $user['id'];
        }

        $userObj = $this->userRepo->findById($studentId);
        if (!$userObj) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Student not found.');
            header('Location: /?route=dashboard');
            exit;
        }

        $student = $userObj->toArray();

        $enrollments = $this->enrollmentRepo->getStudentEnrollments($studentId);
        $attendance = $this->attendanceRepo->getStudentAttendance($studentId);

        // Calculate grade stats
        $grades = array_filter(array_map(fn($e) => $e['grade'] !== null ? (float) $e['grade'] : null, $enrollments));
        $avgGrade = !empty($grades) ? round(array_sum($grades) / count($grades), 1) : null;

        // Attendance stats
        $attendanceStats = $this->calculateAttendanceStats($attendance);

        // Course grades for chart
        $courseGrades = [];
        foreach ($enrollments as $e) {
            if ($e['grade'] !== null) {
                $courseGrades[] = [
                    'course' => $e['course_code'],
                    'grade' => (float) $e['grade'],
                ];
            }
        }

        require VIEW_PATH . '/analytics/student.php';
    }

    /**
     * Course analytics
     */
    public function courseAnalytics(): void
    {
        $courseId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$courseId) {
            header('Location: /?route=courses');
            exit;
        }

        $courseObj = $this->courseRepo->findById($courseId);
        if (!$courseObj) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Course not found.');
            header('Location: /?route=courses');
            exit;
        }

        $course = $courseObj->toArray();
        $enrollments = $this->enrollmentRepo->getCourseEnrollments($courseId);

        // Grade stats for this course
        $grades = array_filter(array_map(fn($e) => $e['grade'] !== null ? (float) $e['grade'] : null, $enrollments));
        $stats = [
            'total' => count($enrollments),
            'graded' => count($grades),
            'average' => !empty($grades) ? round(array_sum($grades) / count($grades), 1) : null,
            'highest' => !empty($grades) ? max($grades) : null,
            'lowest' => !empty($grades) ? min($grades) : null,
            'median' => !empty($grades) ? $this->calculateMedian($grades) : null,
        ];

        // Grade distribution for this course
        $distribution = $this->calculateDistribution($grades);

        require VIEW_PATH . '/analytics/course.php';
    }

    /**
     * API endpoint for chart data
     */
    public function chartData(): void
    {
        header('Content-Type: application/json');
        
        $type = $_GET['type'] ?? '';
        $db = \App\Database\DatabaseConnection::getInstance()->getConnection();

        $data = match($type) {
            'grade-distribution' => $this->getGradeDistribution($db),
            'top-courses' => $this->getTopCourses($db),
            'at-risk' => $this->getAtRiskStudents($db),
            'attendance-trends' => $this->getAttendanceTrends($db),
            default => ['error' => 'Invalid chart type'],
        };

        echo json_encode($data);
        exit;
    }

    private function getOverallStats(\PDO $db): array
    {
        $studentCount = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'Student'")->fetchColumn();
        $courseCount = (int) $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        $enrollmentCount = (int) $db->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
        $avgGrade = $db->query("SELECT AVG(grade) FROM enrollments WHERE grade IS NOT NULL")->fetchColumn();

        return [
            'students' => $studentCount,
            'courses' => $courseCount,
            'enrollments' => $enrollmentCount,
            'average_grade' => $avgGrade ? round((float) $avgGrade, 1) : null,
        ];
    }

    private function getGradeDistribution(\PDO $db): array
    {
        $stmt = $db->query("
            SELECT 
                SUM(CASE WHEN grade >= 90 THEN 1 ELSE 0 END) as A,
                SUM(CASE WHEN grade >= 80 AND grade < 90 THEN 1 ELSE 0 END) as B,
                SUM(CASE WHEN grade >= 70 AND grade < 80 THEN 1 ELSE 0 END) as C,
                SUM(CASE WHEN grade >= 60 AND grade < 70 THEN 1 ELSE 0 END) as D,
                SUM(CASE WHEN grade < 60 THEN 1 ELSE 0 END) as F
            FROM enrollments WHERE grade IS NOT NULL
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getTopCourses(\PDO $db): array
    {
        $stmt = $db->query("
            SELECT c.course_name, c.course_code, 
                   AVG(e.grade) as avg_grade, 
                   COUNT(e.id) as student_count
            FROM courses c
            INNER JOIN enrollments e ON c.id = e.course_id
            WHERE e.grade IS NOT NULL
            GROUP BY c.id, c.course_name, c.course_code
            ORDER BY avg_grade DESC
            LIMIT 10
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getAtRiskStudents(\PDO $db): array
    {
        $stmt = $db->query("
            SELECT u.id, u.email, AVG(e.grade) as avg_grade, COUNT(e.id) as course_count
            FROM users u
            INNER JOIN enrollments e ON u.id = e.student_id
            WHERE u.role = 'Student' AND e.grade IS NOT NULL
            GROUP BY u.id, u.email
            HAVING avg_grade < 60
            ORDER BY avg_grade ASC
        ");
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decrypt names
        foreach ($students as &$student) {
            if (!empty($student['email'])) {
                try {
                    $stmt2 = $db->prepare("SELECT name FROM users WHERE id = ?");
                    $stmt2->execute([$student['id']]);
                    $encryptedName = $stmt2->fetchColumn();
                    $student['name'] = $this->security->decrypt($encryptedName);
                } catch (\Exception $e) {
                    $student['name'] = $student['email'];
                }
            }
        }
        unset($student);
        
        return $students;
    }

    private function getAttendanceTrends(\PDO $db): array
    {
        $stmt = $db->query("
            SELECT 
                DATE_FORMAT(date, '%Y-%m') as month,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                COUNT(*) as total
            FROM attendance
            WHERE date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(date, '%Y-%m')
            ORDER BY month
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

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

        return [
            'total' => $total,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ];
    }

    private function calculateMedian(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = (int) floor($count / 2);
        
        if ($count % 2 === 0) {
            return ($values[$middle - 1] + $values[$middle]) / 2;
        }
        return $values[$middle];
    }

    private function calculateDistribution(array $grades): array
    {
        $distribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
        
        foreach ($grades as $grade) {
            $letter = match(true) {
                $grade >= 90 => 'A',
                $grade >= 80 => 'B',
                $grade >= 70 => 'C',
                $grade >= 60 => 'D',
                default => 'F',
            };
            $distribution[$letter]++;
        }
        
        return $distribution;
    }
}
