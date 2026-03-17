<?php
/**
 * Shared Layout Component
 * Includes sidebar and header for all pages
 */

if (!isset($current_user)) {
    require_once __DIR__ . '/auth.php';
    requireLogin();
    $current_user = getCurrentUser();
}

$current_page = $_SERVER['PHP_SELF'];
$page_title = $page_title ?? 'Kabahagi Inventory System';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php
    // Determine base path for assets
    $is_in_pages = strpos($_SERVER['PHP_SELF'], '/pages/') !== false;
    $base_path = $is_in_pages ? '../' : '';
    $assets_path = $is_in_pages ? '../assets' : 'assets';
    ?>
    <link href="<?php echo $assets_path; ?>/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-primary: #1a1a1a;
            --bg-secondary: #2a2a2a;
            --bg-tertiary: #3a3a3a;
            --card-bg: #2a2a2a;
            --text-primary: #ffffff;
            --text-secondary: #cccccc;
            --text-tertiary: #999999;
            --border-color: #3a3a3a;
            --header-bg: #28a745;
            --table-hover-bg: rgba(40, 167, 69, 0.1);
        }
        
        [data-theme="light"] {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f5;
            --bg-tertiary: #e9e9e9;
            --card-bg: #ffffff;
            --text-primary: #000000;
            --text-secondary: #333333;
            --text-tertiary: #666666;
            --border-color: #e0e0e0;
            --header-bg: #28a745;
            --table-hover-bg: rgba(40, 167, 69, 0.05);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html {
            font-size: 16px;
            -webkit-text-size-adjust: 100%;
            -moz-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s, color 0.3s;
            width: 100%;
            overflow-x: hidden;
            min-width: 0;
        }
        
        /* Ensure all containers scale with zoom */
        img, video, iframe, table {
            max-width: 100%;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 16.25rem; /* 260px */
            min-width: 16.25rem;
            height: 100vh;
            max-height: 100vh;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            z-index: 1000;
            overflow-y: auto;
            overflow-x: hidden;
            transition: background-color 0.3s, border-color 0.3s, transform 0.3s ease;
        }
        
        .brand-section {
            padding: 1.25rem; /* 20px */
            display: flex;
            align-items: center;
            gap: 0.625rem; /* 10px */
            border-bottom: 1px solid var(--border-color);
            flex-shrink: 0;
        }
        
        .brand-icon {
            width: 2.5rem; /* 40px */
            height: 2.5rem;
            min-width: 2.5rem;
            min-height: 2.5rem;
            background: #28a745;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.25rem; /* 20px */
            flex-shrink: 0;
        }
        
        .brand-text {
            color: var(--text-primary);
            font-weight: 600;
            font-size: 1.125rem; /* 18px */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .nav-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .nav-item {
            margin: 5px 0;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.25rem; /* 12px 20px */
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.3s;
            white-space: nowrap;
            min-height: 2.75rem; /* 44px for touch targets */
        }
        
        .nav-link:hover {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .nav-link.active {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border-left: 3px solid #28a745;
        }
        
        .nav-icon {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .nav-submenu {
            list-style: none;
            padding-left: 40px;
            margin: 4px 0 0;
        }
        
        .nav-sublink {
            display: block;
            padding: 8px 20px 8px 16px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .nav-sublink:hover {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .nav-sublink.active {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border-left: 3px solid #28a745;
        }
        
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 20px;
            border-top: 1px solid var(--border-color);
            background: var(--card-bg);
        }
        
        .sidebar-user-info {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .sidebar-date-time {
            color: var(--text-tertiary);
            font-size: 12px;
        }
        
        /* Header */
        .header {
            position: fixed;
            top: 0;
            left: 16.25rem; /* 260px */
            right: 0;
            background: var(--header-bg);
            z-index: 999;
            border-bottom: 1px solid var(--border-color);
            width: calc(100% - 16.25rem);
        }
        
        .header-top {
            height: 4.375rem; /* 70px */
            min-height: 4.375rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.875rem; /* 30px */
            flex-wrap: nowrap;
        }
        
        .header-title {
            font-size: 1.5rem; /* 24px */
            font-weight: 600;
            color: #ffffff;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            flex: 1;
            min-width: 0;
        }
        
        .header-icons {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-dropdown {
            position: relative;
        }
        
        .header-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            background: transparent;
            transition: all 0.3s;
            font-size: 18px;
        }
        
        .header-icon:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
        }
        
        .header-profile {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
        }

        .profile-menu {
            position: absolute;
            right: 0;
            top: 44px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            min-width: 160px;
            padding: 8px 0;
            display: none;
            z-index: 2000;
        }

        .profile-menu.visible {
            display: block;
        }

        .profile-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            color: #111827;
            text-decoration: none;
            font-size: 14px;
        }

        .profile-menu a:hover {
            background: #f3f4f6;
        }

        .profile-menu a .icon {
            width: 16px;
            text-align: center;
        }
        
        .header-update-banner {
            background: rgba(0, 0, 0, 0.2);
            padding: 8px 30px;
            font-size: 13px;
            color: #ffffff;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 16.25rem; /* 260px */
            margin-top: 6.875rem; /* 110px */
            padding: 1.875rem; /* 30px */
            width: calc(100% - 16.25rem);
            max-width: 100%;
            overflow-x: hidden;
        }
        
        .theme-icon {
            display: none;
        }
        
        [data-theme="dark"] .theme-icon.moon {
            display: block;
        }
        
        [data-theme="light"] .theme-icon.sun {
            display: block;
        }
        
        .notifications-icon-wrapper {
            position: relative;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: #ffffff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: bold;
            border: 2px solid var(--header-bg);
        }
        
        .notification-badge.hidden {
            display: none;
        }
        
        /* Hamburger Menu */
        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            padding: 8px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .hamburger:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .hamburger span {
            width: 24px;
            height: 3px;
            background: #ffffff;
            border-radius: 2px;
            transition: all 0.3s;
        }
        
        /* Sidebar Overlay for Mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }
        
        /* Responsive Breakpoints */
        
        /* Large Desktop (1400px and above) */
        @media (min-width: 87.5rem) { /* 1400px */
            .main-content {
                max-width: 87.5rem;
                margin-left: auto;
                margin-right: auto;
            }
        }
        
        /* Medium Desktop / Small Laptop (992px - 1199px) */
        @media (max-width: 74.9375rem) { /* 1199px */
            .main-content {
                padding: 1.5625rem; /* 25px */
            }
            
            .header-top {
                padding: 0 1.25rem; /* 20px */
            }
            
            .header-title {
                font-size: 1.375rem; /* 22px */
            }
        }
        
        /* Tablet (768px - 991px) */
        @media (max-width: 61.9375rem) { /* 991px */
            .sidebar {
                width: 15rem; /* 240px */
                min-width: 15rem;
            }
            
            .header {
                left: 15rem;
                width: calc(100% - 15rem);
            }
            
            .main-content {
                margin-left: 15rem;
                width: calc(100% - 15rem);
                padding: 1.25rem; /* 20px */
            }
            
            .header-top {
                padding: 0 1.25rem;
            }
            
            .header-title {
                font-size: 1.25rem; /* 20px */
            }
            
            .brand-text {
                font-size: 1rem; /* 16px */
            }
            
            .nav-link {
                padding: 0.625rem 1.125rem; /* 10px 18px */
                font-size: 0.875rem; /* 14px */
            }
        }
        
        /* Mobile / Small Tablet (max-width: 767px) */
        @media (max-width: 47.9375rem) { /* 767px */
            .sidebar {
                width: 17.5rem; /* 280px */
                min-width: 17.5rem;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .sidebar-overlay.active {
                display: block;
            }
            
            .header {
                left: 0;
                right: 0;
                width: 100%;
            }
            
            .header-top {
                height: 3.75rem; /* 60px */
                min-height: 3.75rem;
                padding: 0 0.9375rem; /* 15px */
            }
            
            .header-title {
                font-size: 1.125rem; /* 18px */
                flex: 1;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                min-width: 0;
            }
            
            .hamburger {
                display: flex;
                margin-right: 0.625rem; /* 10px */
                min-width: 2.75rem; /* 44px touch target */
                min-height: 2.75rem;
                padding: 0.5rem;
            }
            
            .header-icons {
                gap: 0.5rem; /* 8px */
                flex-shrink: 0;
            }
            
            .header-icon,
            .header-profile {
                width: 2rem; /* 32px */
                height: 2rem;
                min-width: 2rem;
                min-height: 2rem;
                font-size: 1rem; /* 16px */
            }
            
            .main-content {
                margin-left: 0;
                margin-top: 6.25rem; /* 100px */
                padding: 0.9375rem; /* 15px */
                width: 100%;
            }
            
            .header-update-banner {
                padding: 0.375rem 0.9375rem; /* 6px 15px */
                font-size: 0.75rem; /* 12px */
            }
            
            .brand-section {
                padding: 0.9375rem;
            }
            
            .brand-icon {
                width: 2.25rem; /* 36px */
                height: 2.25rem;
                min-width: 2.25rem;
                min-height: 2.25rem;
                font-size: 1.125rem; /* 18px */
            }
            
            .brand-text {
                font-size: 1rem; /* 16px */
            }
            
            .nav-link {
                padding: 0.75rem 0.9375rem; /* 12px 15px */
                font-size: 0.875rem; /* 14px */
            }
            
            .nav-icon {
                font-size: 1rem; /* 16px */
                margin-right: 0.5rem; /* 8px */
            }
            
            .sidebar-footer {
                padding: 0.9375rem;
            }
            
            .sidebar-user-info {
                font-size: 0.875rem; /* 14px */
            }
            
            .sidebar-date-time {
                font-size: 0.6875rem; /* 11px */
            }
            
            .profile-menu {
                right: 0;
                left: auto;
                min-width: 8.75rem; /* 140px */
            }
        }
        
        /* Small Mobile (max-width: 575px) */
        @media (max-width: 35.9375rem) { /* 575px */
            .main-content {
                padding: 0.75rem; /* 12px */
            }
            
            .header-top {
                padding: 0 0.75rem;
            }
            
            .header-title {
                font-size: 1rem; /* 16px */
            }
            
            .header-icon,
            .header-profile {
                width: 1.875rem; /* 30px */
                height: 1.875rem;
                min-width: 1.875rem;
                min-height: 1.875rem;
                font-size: 0.875rem; /* 14px */
            }
            
            .hamburger {
                padding: 0.375rem; /* 6px */
                min-width: 2.5rem;
                min-height: 2.5rem;
            }
            
            .hamburger span {
                width: 1.25rem; /* 20px */
                height: 0.125rem; /* 2px */
            }
            
            .sidebar {
                width: 16.25rem; /* 260px */
                min-width: 16.25rem;
            }
            
            .brand-section {
                padding: 0.75rem;
            }
            
            .nav-link {
                padding: 0.625rem 0.75rem; /* 10px 12px */
            }
            
            .nav-sublink {
                padding: 0.375rem 0.75rem 0.375rem 0.625rem; /* 6px 12px 6px 10px */
                font-size: 0.8125rem; /* 13px */
            }
        }
        
        /* Extra Small Mobile (max-width: 375px) */
        @media (max-width: 23.4375rem) { /* 375px */
            .header-title {
                font-size: 0.875rem; /* 14px */
            }
            
            .header-icons {
                gap: 0.3125rem; /* 5px */
            }
            
            .header-icon,
            .header-profile {
                width: 1.75rem; /* 28px */
                height: 1.75rem;
                min-width: 1.75rem;
                min-height: 1.75rem;
                font-size: 0.75rem; /* 12px */
            }
        }
        
        /* Logout Confirmation Modal */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
        }
        
        .modal-backdrop.visible {
            display: flex;
        }
        
        .logout-modal {
            background: #ffffff;
            border-radius: 0.75rem; /* 12px */
            box-shadow: 0 1.5625rem 3.125rem rgba(0, 0, 0, 0.25); /* 25px 50px */
            width: 22.5rem; /* 360px */
            max-width: calc(100% - 2.5rem); /* 40px */
            padding: 1.25rem 1.5rem 1.125rem; /* 20px 24px 18px */
            color: #111827;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            margin: 1rem;
        }
        
        @media (max-width: 35.9375rem) { /* 575px */
            .logout-modal {
                width: calc(100% - 1.875rem); /* 30px */
                padding: 1.125rem 1.25rem 1rem; /* 18px 20px 16px */
                margin: 0.5rem;
            }
            
            .logout-modal-title {
                font-size: 1rem; /* 16px */
            }
            
            .logout-modal-body {
                font-size: 0.75rem; /* 12px */
            }
        }
        
        .logout-modal-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }
        
        .logout-modal-icon {
            width: 32px;
            height: 32px;
            border-radius: 9999px;
            background: #fee2e2;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #b91c1c;
            font-size: 18px;
        }
        
        .logout-modal-title {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
        }
        
        .logout-modal-body {
            font-size: 13px;
            color: #4b5563;
            margin-bottom: 18px;
        }
        
        .logout-modal-note {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 12px;
            color: #6b7280;
            margin-top: 6px;
        }
        
        .logout-modal-note-icon {
            color: #facc15;
            margin-top: 1px;
        }
        
        .logout-modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .logout-btn-secondary,
        .logout-btn-primary {
            border-radius: 9999px;
            padding: 6px 16px;
            font-size: 13px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .logout-btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }
        
        .logout-btn-secondary:hover {
            background: #e5e7eb;
        }
        
        .logout-btn-primary {
            background: #ef4444;
            color: #ffffff;
        }
        
        .logout-btn-primary:hover {
            background: #dc2626;
        }
        
        .logout-btn-primary-icon {
            margin-right: 6px;
        }
        
        /* Global Alert Styles */
        .alert {
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            color: #000000;
            border-left: 3px solid #28a745;
        }
        
        .alert-danger {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
            border-left: 3px solid #dc3545;
        }
        
        /* Dark theme support for alerts */
        [data-theme="dark"] .alert-danger {
            background: rgba(220, 53, 69, 0.25);
            color: #ff6b7a;
            border-left-color: #dc3545;
        }
        
        [data-theme="dark"] .alert-success {
            background: rgba(40, 167, 69, 0.25);
            color: #000000;
            border-left-color: #28a745;
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="brand-section">
            <div class="brand-icon">K</div>
            <div class="brand-text">Kabahagi Inventory System</div>
        </div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>index.php" class="nav-link <?php echo (strpos($current_page, 'index.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>pages/inventory.php" class="nav-link <?php echo (strpos($current_page, 'inventory.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">📦</span>
                    <span>Inventory</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>pages/transactions.php" class="nav-link <?php echo (strpos($current_page, 'transactions.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">📋</span>
                    <span>Transactions</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>pages/beneficiaries.php" class="nav-link <?php echo (strpos($current_page, 'beneficiaries.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    <span>Beneficiaries</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>pages/staff_supervisors.php" class="nav-link <?php echo (strpos($current_page, 'staff_supervisors.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">🧑‍💼</span>
                    <span>Staff & Supervisors</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>pages/reports.php" class="nav-link <?php echo (strpos($current_page, 'reports.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">📈</span>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>pages/notifications.php" class="nav-link <?php echo (strpos($current_page, 'notifications.php') !== false) ? 'active' : ''; ?>">
                    <span class="nav-icon">🔔</span>
                    <span>Notifications</span>
                </a>
            </li>
            <li class="nav-item">
                <div class="nav-link" style="cursor: default;">
                    <span class="nav-icon">➕</span>
                    <span>Manage Accounts</span>
                </div>
                <ul class="nav-submenu">
                    <li>
                        <a href="<?php echo $base_path; ?>pages/accounts.php" class="nav-sublink <?php echo (strpos($current_page, 'accounts.php') !== false) ? 'active' : ''; ?>">
                            Accounts
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_path; ?>pages/add_account.php" class="nav-sublink <?php echo (strpos($current_page, 'add_account.php') !== false) ? 'active' : ''; ?>">
                            Add Account
                        </a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a href="<?php echo $base_path; ?>logout.php" class="nav-link logout-link">
                    <span class="nav-icon">🚪</span>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <div class="sidebar-user-info"><?php echo htmlspecialchars($current_user['full_name']); ?></div>
            <div class="sidebar-date-time" id="sidebarDateTime"></div>
        </div>
    </div>
    
    <!-- Header -->
    <div class="header">
        <div class="header-top">
            <div class="hamburger" onclick="toggleSidebar()" style="display: none;">
                <span></span>
                <span></span>
                <span></span>
            </div>
            
            <div class="header-title" id="headerPageTitle"><?php echo htmlspecialchars($page_title); ?></div>
            
            <div class="header-icons">
                <div class="header-icon" id="themeToggle" title="Toggle Theme">
                    <span class="theme-icon sun">☀️</span>
                    <span class="theme-icon moon">🌙</span>
                </div>
                <div class="notifications-icon-wrapper">
                    <div class="header-icon" id="notificationsToggle" title="Notifications">🔔</div>
                    <span class="notification-badge hidden" id="notificationBadge">0</span>
                </div>
                <div class="profile-dropdown">
                    <div class="header-profile" id="profileToggle" title="<?php echo htmlspecialchars($current_user['full_name']); ?>">
                        <?php echo strtoupper(substr($current_user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="profile-menu" id="profileMenu">
                        <a href="<?php echo $base_path; ?>pages/profile.php">
                            <span class="icon">👤</span>
                            <span>Profile</span>
                        </a>
                        <a href="<?php echo $base_path; ?>logout.php" class="logout-link">
                            <span class="icon">↩</span>
                            <span>Log out</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="header-update-banner">
            Last updated: <span id="lastUpdatedTime"></span>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
    
    <!-- Logout Confirmation Modal -->
    <div class="modal-backdrop" id="logoutModalBackdrop" aria-hidden="true">
        <div class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
            <div class="logout-modal-header">
                <div class="logout-modal-icon">
                    ↩
                </div>
                <div>
                    <div class="logout-modal-title" id="logoutModalTitle">Confirm Logout</div>
                    <div style="font-size: 12px; color: #6b7280;">Are you sure you want to log out?</div>
                </div>
            </div>
            <div class="logout-modal-body">
                <div>You will be redirected to the login page and will need to sign in again to access your account.</div>
                <div class="logout-modal-note">
                    <span class="logout-modal-note-icon">⚠️</span>
                    <span>This action will end your current session.</span>
                </div>
            </div>
            <div class="logout-modal-footer">
                <button type="button" class="logout-btn-secondary" id="logoutCancelBtn">Cancel</button>
                <button type="button" class="logout-btn-primary" id="logoutConfirmBtn">
                    <span class="logout-btn-primary-icon">↩</span>
                    <span>Log out</span>
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Theme Toggle
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
        }
        
        // Load saved theme
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
        
        // Theme toggle event
        document.getElementById('themeToggle').addEventListener('click', toggleTheme);
        
        // Sidebar Toggle (Mobile)
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        // Close sidebar when clicking overlay
        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            toggleSidebar();
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const hamburger = document.querySelector('.hamburger');
            const isMobile = window.innerWidth <= 767;
            
            if (isMobile && sidebar.classList.contains('active')) {
                if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
                    toggleSidebar();
                }
            }
        });
        
        // Update Date/Time
        function updateDateTime() {
            const now = new Date();
            const options = { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            const dateTimeStr = now.toLocaleDateString('en-US', options) + ' at ' + 
                               now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            
            const sidebarDateTime = document.getElementById('sidebarDateTime');
            if (sidebarDateTime) {
                sidebarDateTime.textContent = dateTimeStr;
            }
            
            const lastUpdated = document.getElementById('lastUpdatedTime');
            if (lastUpdated) {
                lastUpdated.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            }
        }
        
        // Update date/time every second
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // Load Notifications
        function loadNotifications() {
            const badge = document.getElementById('notificationBadge');
            if (!badge) return;
            
            const isInPages = window.location.pathname.includes('/pages/');
            const apiPath = isInPages ? '../api/notifications.php' : 'api/notifications.php';
            
            fetch(apiPath)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.unread_count > 0) {
                        badge.textContent = data.unread_count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                });
        }
        
        // Load notifications on page load
        loadNotifications();
        
        // Toggle Notifications Dropdown
        function toggleNotificationsDropdown() {
            // Implementation for notifications dropdown if needed
        }
        
        document.getElementById('notificationsToggle').addEventListener('click', function() {
            window.location.href = '<?php echo $base_path; ?>pages/notifications.php';
        });

        // Profile dropdown
        const profileToggle = document.getElementById('profileToggle');
        const profileMenu = document.getElementById('profileMenu');
        if (profileToggle && profileMenu) {
            profileToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                profileMenu.classList.toggle('visible');
            });
            document.addEventListener('click', function () {
                profileMenu.classList.remove('visible');
            });
        }
        
        // Logout Confirmation Modal
        (function () {
            const logoutLinks = document.querySelectorAll('.logout-link');
            const backdrop = document.getElementById('logoutModalBackdrop');
            const cancelBtn = document.getElementById('logoutCancelBtn');
            const confirmBtn = document.getElementById('logoutConfirmBtn');
            let targetUrl = null;
            
            if (!logoutLinks.length || !backdrop || !cancelBtn || !confirmBtn) {
                return;
            }
            
            function openModal(url) {
                targetUrl = url;
                backdrop.classList.add('visible');
                backdrop.setAttribute('aria-hidden', 'false');
            }
            
            function closeModal() {
                backdrop.classList.remove('visible');
                backdrop.setAttribute('aria-hidden', 'true');
                targetUrl = null;
            }
            
            logoutLinks.forEach(function (link) {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    const url = link.getAttribute('href');
                    openModal(url);
                });
            });
            
            cancelBtn.addEventListener('click', function () {
                closeModal();
            });
            
            confirmBtn.addEventListener('click', function () {
                if (targetUrl) {
                    window.location.href = targetUrl;
                }
            });
            
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) {
                    closeModal();
                }
            });
            
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && backdrop.classList.contains('visible')) {
                    closeModal();
                }
            });
        })();
    </script>
