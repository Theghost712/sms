<?php
/**
 * Reset Admin Password
 * Use this if you forget the admin password
 * Usage: php reset_admin.php
 */

declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

use App\Utils\SecurityUtils;
use App\Repositories\UserRepository;

echo "=================================\n";
echo "Admin Password Reset\n";
echo "=================================\n\n";

try {
    $crypto = new SecurityUtils();
    $userRepo = new UserRepository($crypto);
    
    // Find admin user
    $admin = $userRepo->findByEmail('admin@school.com');
    
    if (!$admin) {
        echo "❌ Admin user not found!\n";
        echo "Run: php create_admin.php\n";
        exit(1);
    }
    
    // Get new password
    echo "Enter new admin password (min 8 characters): ";
    $password = trim(fgets(STDIN));
    
    if (strlen($password) < 8) {
        echo "❌ Password must be at least 8 characters!\n";
        exit(1);
    }
    
    // Update password
    $hashedPassword = $crypto->hashPassword($password);
    
    $db = \App\Database\DatabaseConnection::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE users SET password = :password WHERE email = 'admin@school.com'");
    $stmt->execute([':password' => $hashedPassword]);
    
    echo "\n✅ Admin password updated successfully!\n";
    echo "Email: admin@school.com\n";
    echo "New Password: {$password}\n\n";
    echo "⚠️  Keep this password secure!\n\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n\n";
    exit(1);
}
