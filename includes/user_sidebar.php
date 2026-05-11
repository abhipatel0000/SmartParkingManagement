<?php
// User Sidebar Include
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$userName = $_SESSION['name'] ?? 'User';
$userInitial = strtoupper(substr($userName, 0, 1));
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="logo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" />
                <path d="M9 18V9h5a3 3 0 010 6H9" />
            </svg>
        </div>
        <div>
            <div class="brand-name">SmartPark</div>
            <div class="brand-sub">User Portal</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Navigation</div>
        <a href="/Smart Parking Management System/user/dashboard.php"
            class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 20 20" fill="currentColor">
                <path
                    d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
            </svg>
            Dashboard
        </a>
        <a href="/Smart Parking Management System/user/book_slot.php"
            class="nav-item <?= $currentPage === 'book_slot' ? 'active' : '' ?>">
            <svg viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z"
                    clip-rule="evenodd" />
            </svg>
            Book a Slot
        </a>
        <a href="/Smart Parking Management System/user/my_bookings.php"
            class="nav-item <?= $currentPage === 'my_bookings' ? 'active' : '' ?>">
            <svg viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                    d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                    clip-rule="evenodd" />
            </svg>
            My Bookings
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= $userInitial ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars(substr($userName, 0, 18)) ?></div>
                <div class="user-role">Vehicle Owner</div>
            </div>
        </div>
        <a href="/Smart Parking Management System/logout.php" class="btn btn-secondary btn-full btn-sm">
            <svg viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px">
                <path fill-rule="evenodd"
                    d="M3 3a1 1 0 00-1 1v12a1 1 0 102 0V4a1 1 0 00-1-1zm10.293 9.293a1 1 0 001.414 1.414l3-3a1 1 0 000-1.414l-3-3a1 1 0 10-1.414 1.414L14.586 9H7a1 1 0 100 2h7.586l-1.293 1.293z"
                    clip-rule="evenodd" />
            </svg>
            Logout
        </a>
    </div>
</aside>