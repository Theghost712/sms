<?php
$userName = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#4A90E2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Dashboard - School Management System</title>
    <link rel="stylesheet" href="/assets/css/mobile-first.css">
    <link rel="stylesheet" href="/assets/css/responsive-components.css">
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <!-- Header -->
        <header class="app-header">
            <div class="header-content">
                <button class="hamburger-menu" onclick="toggleSidebar()" aria-label="Menu">
                    <span></span><span></span><span></span>
                </button>
                <h1 class="app-title">Dashboard</h1>
                <div class="user-avatar" onclick="toggleUserMenu()">
                    <?php echo substr($userName, 0, 1); ?>
                </div>
            </div>
            <div class="user-dropdown" id="userMenu" style="display:none;">
                <div class="dropdown-item"><?php echo $userName; ?></div>
                <div class="dropdown-item"><a href="/?route=logout">Logout</a></div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="app-main">
            <div class="content-wrapper">
                <!-- Welcome Card -->
                <div class="mobile-card">
                    <h2>Welcome back, <?php echo $userName; ?>!</h2>
                    <p style="color: var(--text-secondary);">Today is <?php echo date('F j, Y'); ?></p>
                </div>

                <!-- Statistics Grid -->
                <div class="dashboard-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                        <div class="stat-label">Students</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_teachers']; ?></div>
                        <div class="stat-label">Teachers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_courses']; ?></div>
                        <div class="stat-label">Courses</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['enrollment_stats']['average_grade'] ?? 'N/A'; ?>%</div>
                        <div class="stat-label">Avg Grade</div>
                    </div>
                </div>

                <?php if ($user['role'] === 'Admin'): ?>
                <!-- Admin Quick Actions -->
                <div class="mobile-card">
                    <h3>Quick Actions</h3>
                    <div style="display: flex; gap: var(--spacing-sm); margin-top: var(--spacing-sm);">
                        <button class="btn btn-primary" onclick="location.href='/?route=students'">
                            Manage Students
                        </button>
                        <button class="btn btn-secondary" onclick="location.href='/?route=courses'">
                            Manage Courses
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user['role'] === 'Teacher'): ?>
                <!-- Teacher Quick Actions -->
                <div class="mobile-card">
                    <h3>Quick Actions</h3>
                    <div style="display: flex; gap: var(--spacing-sm); margin-top: var(--spacing-sm);">
                        <button class="btn btn-primary" onclick="location.href='/?route=grades'">
                            Enter Grades
                        </button>
                        <button class="btn btn-secondary" onclick="location.href='/?route=courses'">
                            View Courses
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Recent Enrollments -->
                <?php if (!empty($recentEnrollments)): ?>
                <div class="mobile-card">
                    <h3>My Courses</h3>
                    <div class="list-container">
                        <?php foreach ($recentEnrollments as $enrollment): ?>
                        <div class="list-item">
                            <div class="list-item-content">
                                <div class="list-item-title">
                                    <?php echo htmlspecialchars($enrollment['course_name']); ?>
                                </div>
                                <div class="list-item-subtitle">
                                    Code: <?php echo htmlspecialchars($enrollment['course_code']); ?>
                                    <?php if (isset($enrollment['grade'])): ?>
                                        | Grade: <?php echo $enrollment['grade']; ?>%
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Bottom Navigation -->
        <nav class="mobile-nav">
            <div class="nav-items">
                <a href="/?route=dashboard" class="nav-item active">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                    </svg>
                    <span class="nav-label">Home</span>
                </a>
                <a href="/?route=courses" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                    </svg>
                    <span class="nav-label">Courses</span>
                </a>
                <a href="/?route=students" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3z"/>
                    </svg>
                    <span class="nav-label">Students</span>
                </a>
                <a href="/?route=profile" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                    <span class="nav-label">Profile</span>
                </a>
            </div>
        </nav>
    </div>

    <script src="/assets/js/mobile-gestures.js"></script>
    <script>
        function toggleUserMenu() {
            const menu = document.getElementById('userMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        function toggleSidebar() {
            // Implement sidebar toggle
            showToast('Menu opened');
        }
    </script>
</body>
</html>
