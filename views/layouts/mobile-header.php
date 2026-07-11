<header class="app-header">
    <div class="header-content">
        <button class="hamburger-menu" onclick="toggleSidebar()" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
        <h1 class="app-title"><?php echo htmlspecialchars($pageTitle ?? 'School Manager'); ?></h1>
        <div class="user-avatar" onclick="toggleUserMenu()">
            <?php echo htmlspecialchars(substr($_SESSION['user']['name'] ?? 'G', 0, 1)); ?>
        </div>
    </div>
    <div class="user-dropdown" id="userMenu" style="display:none;">
        <div class="dropdown-item"><?php echo htmlspecialchars($_SESSION['user']['name'] ?? 'Guest'); ?></div>
        <div class="dropdown-item"><a href="/?route=logout">Logout</a></div>
    </div>
</header>
