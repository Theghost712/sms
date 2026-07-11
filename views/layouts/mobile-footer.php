    <nav class="mobile-nav">
        <div class="nav-items">
            <a href="/?route=dashboard" class="nav-item <?php echo ($_GET['route'] ?? '') === 'dashboard' ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                <span class="nav-label">Home</span>
            </a>
            <a href="/?route=courses" class="nav-item <?php echo ($_GET['route'] ?? '') === 'courses' ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                <span class="nav-label">Courses</span>
            </a>
            <a href="/?route=students" class="nav-item <?php echo ($_GET['route'] ?? '') === 'students' ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3z"/></svg>
                <span class="nav-label">Students</span>
            </a>
            <a href="/?route=enrollments" class="nav-item <?php echo ($_GET['route'] ?? '') === 'enrollments' ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
                <span class="nav-label">Enroll</span>
            </a>
        </div>
    </nav>

    <script src="/assets/js/mobile-gestures.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
