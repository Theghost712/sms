<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\DatabaseConnection;
use PDO;

class LoginAttemptRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    public function record(string $email, string $ipAddress): void
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO login_attempts (email, ip_address, attempted_at) 
                 VALUES (:email, :ip_address, NOW())"
            );
            $stmt->execute([
                ':email' => $email,
                ':ip_address' => $ipAddress
            ]);
        } catch (\PDOException $e) {
            error_log('Login attempt record failed: ' . $e->getMessage());
        }
    }

    public function getRecentAttempts(string $email, int $withinSeconds = 900): int
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM login_attempts 
                 WHERE email = :email 
                 AND attempted_at > DATE_SUB(NOW(), INTERVAL :seconds SECOND)"
            );
            $stmt->execute([
                ':email' => $email,
                ':seconds' => $withinSeconds
            ]);
            return (int)$stmt->fetchColumn();
        } catch (\PDOException $e) {
            error_log('Login attempts count failed: ' . $e->getMessage());
            return 0;
        }
    }

    public function clearAttempts(string $email): void
    {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM login_attempts WHERE email = :email"
            );
            $stmt->execute([':email' => $email]);
        } catch (\PDOException $e) {
            error_log('Clear login attempts failed: ' . $e->getMessage());
        }
    }

    public function cleanup(int $olderThanSeconds = 86400): void
    {
        try {
            $this->db->prepare(
                "DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL :seconds SECOND)"
            )->execute([':seconds' => $olderThanSeconds]);
        } catch (\PDOException $e) {
            error_log('Login attempts cleanup failed: ' . $e->getMessage());
        }
    }

    public function getLockoutRemaining(string $email): int
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT MIN(UNIX_TIMESTAMP(attempted_at)) FROM login_attempts 
                 WHERE email = :email 
                 AND attempted_at > DATE_SUB(NOW(), INTERVAL :timeout SECOND)"
            );
            $stmt->execute([
                ':email' => $email,
                ':timeout' => LOGIN_TIMEOUT
            ]);
            $firstAttempt = (int)$stmt->fetchColumn();
            if ($firstAttempt === 0) {
                return 0;
            }
            $expiresAt = $firstAttempt + LOGIN_TIMEOUT;
            return max(0, $expiresAt - time());
        } catch (\PDOException $e) {
            error_log('Lockout remaining calc failed: ' . $e->getMessage());
            return 0;
        }
    }
}
