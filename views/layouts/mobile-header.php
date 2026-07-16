<header class="top-navbar">
    <div class="header-content">
        <?php if (!empty($backUrl)): ?>
        <a href="<?php echo htmlspecialchars($backUrl); ?>" class="header-back" aria-label="Go back">
            <svg width="24" height="24" viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z" fill="currentColor"/></svg>
        </a>
        <?php else: ?>
        <button class="hamburger-menu" onclick="toggleSidebar()" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
        <?php endif; ?>
        <h1 class="app-title"><?php echo htmlspecialchars($pageTitle ?? 'School Manager'); ?></h1>
        <div class="header-actions" style="display:flex;align-items:center;gap:6px;">
            <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme">☀️</button>
            <div class="user-avatar" onclick="toggleUserMenu()">
                <?php echo htmlspecialchars(substr($_SESSION['user']['name'] ?? 'G', 0, 1)); ?>
            </div>
        </div>
    </div>
    <div class="user-dropdown" id="userMenu" style="display:none;">
        <div class="dropdown-item"><?php echo htmlspecialchars($_SESSION['user']['name'] ?? 'Guest'); ?></div>
        <div class="dropdown-item"><a href="/?route=profile">Profile</a></div>
        <div class="dropdown-item"><a href="/?route=logout">Logout</a></div>
    </div>
</header>
