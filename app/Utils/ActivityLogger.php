<?php

declare(strict_types=1);

namespace App\Utils;

use App\Database\DatabaseConnection;
use PDO;

class ActivityLogger
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    public function log(?int $userId, string $action, string $description = ''): void
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO activity_log (user_id, action, description, ip_address, created_at) 
                 VALUES (:user_id, :action, :description, :ip_address, NOW())"
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':description' => $description,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
            ]);
        } catch (\PDOException $e) {
            error_log('Activity log failed: ' . $e->getMessage());
        }
    }

    public function getRecent(int $limit = 50): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT al.*, u.name as user_name 
                 FROM activity_log al 
                 LEFT JOIN users u ON al.user_id = u.id 
                 ORDER BY al.created_at DESC 
                 LIMIT :limit"
            );
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log('Activity log fetch failed: ' . $e->getMessage());
            return [];
        }
    }

    public function getUserActivity(int $userId, int $limit = 20): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM activity_log 
                 WHERE user_id = :user_id 
                 ORDER BY created_at DESC 
                 LIMIT :limit"
            );
            $stmt->execute([':user_id' => $userId]);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log('User activity fetch failed: ' . $e->getMessage());
            return [];
        }
    }
}
