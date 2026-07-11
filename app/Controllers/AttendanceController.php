<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AttendanceRepository;
use App\Utils\SessionManager;
use App\Utils\ActivityLogger;

class AttendanceController
{
    private AttendanceRepository $attendanceRepo;
    private SessionManager $session;
    private ActivityLogger $logger;

    public function __construct()
    {
        $this->attendanceRepo = new AttendanceRepository();
        $this->session = new SessionManager();
        $this->logger = new ActivityLogger();
    }

    public function index(): void
    {
        $user = $this->session->getUser();
        $courses = $this->attendanceRepo->getAllCourses();
        $selectedCourse = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT) ?? ($courses[0]['id'] ?? null);
        $selectedDate = filter_input(INPUT_GET, 'date') ?? date('Y-m-d');
        $existingAttendance = [];

        if ($selectedCourse) {
            $existingAttendance = $this->attendanceRepo->getAttendanceForDate((int)$selectedCourse, $selectedDate);
        }

        $enrolledStudents = [];
        if ($selectedCourse) {
            $enrolledStudents = $this->attendanceRepo->getEnrolledStudents((int)$selectedCourse);
        }

        $existingMap = [];
        foreach ($existingAttendance as $record) {
            $existingMap[$record['student_id']] = $record;
        }

        $pageTitle = 'Attendance';
        $flashMessages = $this->session->getFlash();

        require_once VIEW_PATH . '/attendance/mark.php';
    }

    public function store(): void
    {
        try {
            $user = $this->session->getUser();
            $courseId = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);
            $date = $_POST['date'] ?? date('Y-m-d');
            $records = $_POST['attendance'] ?? [];

            if (!$courseId || empty($records)) {
                $this->session->setFlash('error', 'Please select a course and mark at least one student.');
                header('Location: /?route=attendance');
                exit;
            }

            $dateObj = date_create($date);
            if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
                $this->session->setFlash('error', 'Invalid date format.');
                header('Location: /?route=attendance');
                exit;
            }

            $attendanceRecords = [];
            foreach ($records as $studentId => $data) {
                $studentId = filter_var($studentId, FILTER_VALIDATE_INT);
                if (!$studentId) continue;

                $status = $data['status'] ?? 'present';
                if (!in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
                    $status = 'present';
                }

                $attendanceRecords[] = [
                    'student_id' => $studentId,
                    'status' => $status,
                    'remarks' => $data['remarks'] ?? null,
                ];
            }

            $count = $this->attendanceRepo->markAttendance(
                $attendanceRecords,
                $courseId,
                $date,
                (int)$user['id']
            );

            $this->logger->log(
                (int)$user['id'],
                'ATTENDANCE_MARKED',
                "Marked attendance for {$count} students on {$date}"
            );

            $this->session->setFlash('success', "Attendance recorded for {$count} student" . ($count !== 1 ? 's' : '') . ".");
            header("Location: /?route=attendance&course_id={$courseId}&date={$date}");
            exit;

        } catch (\Exception $e) {
            error_log('Attendance store error: ' . $e->getMessage());
            $this->session->setFlash('error', 'Failed to save attendance. Please try again.');
            header('Location: /?route=attendance');
            exit;
        }
    }

    public function report(): void
    {
        $user = $this->session->getUser();
        $courses = $this->attendanceRepo->getAllCourses();
        $selectedCourse = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT) ?? ($courses[0]['id'] ?? null);
        $fromDate = filter_input(INPUT_GET, 'from_date') ?? date('Y-m-d', strtotime('-30 days'));
        $toDate = filter_input(INPUT_GET, 'to_date') ?? date('Y-m-d');

        $report = [];
        if ($selectedCourse) {
            $report = $this->attendanceRepo->getAttendanceReport((int)$selectedCourse, $fromDate, $toDate);
        }

        $pageTitle = 'Attendance Report';
        $flashMessages = $this->session->getFlash();

        require_once VIEW_PATH . '/attendance/report.php';
    }
}
