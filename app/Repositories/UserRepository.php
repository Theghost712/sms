<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\DatabaseConnection;
use App\Utils\SecurityUtils;
use App\Models\User;
use PDO;
use PDOException;
use RuntimeException;

class UserRepository
{
    private PDO $db;
    private SecurityUtils $crypto;

    public function __construct(SecurityUtils $crypto)
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
        $this->crypto = $crypto;
    }

    public function create(array $data): int
    {
        try {
            $encryptedName = $this->crypto->encrypt($data['name']);
            $hashedPassword = $this->crypto->hashPassword($data['password']);

            $sql = "INSERT INTO users (name, email, password, role, created_at) 
                    VALUES (:name, :email, :password, :role, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':name' => $encryptedName,
                ':email' => $data['email'],
                ':password' => $hashedPassword,
                ':role' => $data['role']
            ]);

            return (int)$this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('User creation failed: ' . $e->getMessage());
            
            if ($e->getCode() == 23000) {
                throw new RuntimeException('Email already exists.');
            }
            
            throw new RuntimeException('Failed to create user.');
        }
    }

    public function findById(int $id): ?User
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            $user = $stmt->fetch();
            
            if (!$user) {
                return null;
            }

            $user['name'] = $this->crypto->decrypt($user['name']);
            return new User($user);

        } catch (PDOException $e) {
            error_log('User fetch failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch user.');
        }
    }

    public function findByEmail(string $email): ?User
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            
            $user = $stmt->fetch();
            
            if (!$user) {
                return null;
            }

            $user['name'] = $this->crypto->decrypt($user['name']);
            return new User($user);

        } catch (PDOException $e) {
            error_log('User fetch by email failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch user.');
        }
    }

    public function authenticate(string $email, string $password): ?User
    {
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return null;
        }

        if (!$this->crypto->verifyPassword($password, $user->getPassword())) {
            return null;
        }

        if ($this->crypto->needsRehash($user->getPassword())) {
            $newHash = $this->crypto->hashPassword($password);
            $this->updatePassword($user->getId(), $newHash);
        }

        return $user;
    }

    private function updatePassword(int $userId, string $hashedPassword): void
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE users SET password = :password WHERE id = :id"
            );
            $stmt->execute([
                ':password' => $hashedPassword,
                ':id' => $userId
            ]);
        } catch (PDOException $e) {
            error_log('Password update failed: ' . $e->getMessage());
        }
    }

    public function updatePasswordById(int $userId, string $hashedPassword): void
    {
        $this->updatePassword($userId, $hashedPassword);
    }

    public function updatePasswordByEmail(string $email, string $hashedPassword): void
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE users SET password = :password WHERE email = :email"
            );
            $stmt->execute([
                ':password' => $hashedPassword,
                ':email' => $email
            ]);
        } catch (PDOException $e) {
            error_log('Password update by email failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to update password.');
        }
    }

    public function findByRole(string $role, int $page = 1, int $perPage = 20): array
    {
        try {
            $offset = ($page - 1) * $perPage;

            $countStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM users WHERE role = :role"
            );
            $countStmt->execute([':role' => $role]);
            $total = (int)$countStmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT * FROM users WHERE role = :role ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
            );
            $stmt->bindValue(':role', $role, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $users = [];
            while ($row = $stmt->fetch()) {
                $row['name'] = $this->crypto->decrypt($row['name']);
                $users[] = new User($row);
            }

            return [
                'users' => $users,
                'total' => $total,
                'pages' => ceil($total / $perPage),
                'current_page' => $page
            ];

        } catch (PDOException $e) {
            error_log('Users fetch by role failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch users.');
        }
    }

    public function findByRoleAll(string $role): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM users WHERE role = :role ORDER BY created_at DESC"
            );
            $stmt->execute([':role' => $role]);
            
            $users = [];
            while ($row = $stmt->fetch()) {
                $row['name'] = $this->crypto->decrypt($row['name']);
                $users[] = new User($row);
            }

            return $users;

        } catch (PDOException $e) {
            error_log('Users fetch by role failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch users.');
        }
    }

    public function getAll(int $page = 1, int $perPage = 20): array
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $countStmt = $this->db->query("SELECT COUNT(*) FROM users");
            $total = (int)$countStmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT * FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
            );
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $users = [];
            while ($row = $stmt->fetch()) {
                $row['name'] = $this->crypto->decrypt($row['name']);
                $users[] = new User($row);
            }

            return [
                'users' => $users,
                'total' => $total,
                'pages' => ceil($total / $perPage),
                'current_page' => $page
            ];

        } catch (PDOException $e) {
            error_log('Users fetch all failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch users.');
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            $updates = [];
            $params = [':id' => $id];

            if (isset($data['name'])) {
                $updates[] = "name = :name";
                $params[':name'] = $this->crypto->encrypt($data['name']);
            }

            if (isset($data['email'])) {
                $updates[] = "email = :email";
                $params[':email'] = $data['email'];
            }

            if (isset($data['password'])) {
                $updates[] = "password = :password";
                $params[':password'] = is_string($data['password']) && !str_starts_with($data['password'], '$2y$')
                    ? $this->crypto->hashPassword($data['password'])
                    : $data['password'];
            }

            if (isset($data['role'])) {
                $updates[] = "role = :role";
                $params[':role'] = $data['role'];
            }

            if (array_key_exists('profile_photo', $data)) {
                $updates[] = "profile_photo = :profile_photo";
                $params[':profile_photo'] = $data['profile_photo'];
            }

            if (empty($updates)) {
                return false;
            }

            $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($params);

        } catch (PDOException $e) {
            error_log('User update failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to update user.');
        }
    }

    public function delete(int $id): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('User deletion failed: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete user.');
        }
    }

    public function countByRole(string $role): int
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM users WHERE role = :role"
            );
            $stmt->execute([':role' => $role]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Count by role failed: ' . $e->getMessage());
            return 0;
        }
    }
}
