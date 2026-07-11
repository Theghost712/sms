<?php
/**
 * Enrollment Model
 */

declare(strict_types=1);

namespace App\Models;

class Enrollment
{
    private int $id;
    private int $studentId;
    private int $courseId;
    private ?float $grade;
    private string $createdAt;

    public function __construct(array $data = [])
    {
        $this->id = (int)($data['id'] ?? 0);
        $this->studentId = (int)($data['student_id'] ?? 0);
        $this->courseId = (int)($data['course_id'] ?? 0);
        $this->grade = isset($data['grade']) ? (float)$data['grade'] : null;
        $this->createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function setStudentId(int $studentId): void
    {
        $this->studentId = $studentId;
    }

    public function getCourseId(): int
    {
        return $this->courseId;
    }

    public function setCourseId(int $courseId): void
    {
        $this->courseId = $courseId;
    }

    public function getGrade(): ?float
    {
        return $this->grade;
    }

    public function setGrade(?float $grade): void
    {
        $this->grade = $grade;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->studentId,
            'course_id' => $this->courseId,
            'grade' => $this->grade,
            'created_at' => $this->createdAt
        ];
    }
}
