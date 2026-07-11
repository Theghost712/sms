<?php
/**
 * Course Model
 */

declare(strict_types=1);

namespace App\Models;

class Course
{
    private int $id;
    private string $courseName;
    private string $courseCode;
    private string $createdAt;

    public function __construct(array $data = [])
    {
        $this->id = (int)($data['id'] ?? 0);
        $this->courseName = $data['course_name'] ?? '';
        $this->courseCode = $data['course_code'] ?? '';
        $this->createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCourseName(): string
    {
        return $this->courseName;
    }

    public function setCourseName(string $courseName): void
    {
        $this->courseName = $courseName;
    }

    public function getCourseCode(): string
    {
        return $this->courseCode;
    }

    public function setCourseCode(string $courseCode): void
    {
        $this->courseCode = $courseCode;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'course_name' => $this->courseName,
            'course_code' => $this->courseCode,
            'created_at' => $this->createdAt
        ];
    }
}
