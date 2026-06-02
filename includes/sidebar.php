<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="sidebar-brand">
            <i class="bi bi-shop"></i>
            <span class="sidebar-text">MVMS</span>
        </a>
        <button class="btn btn-link sidebar-toggle d-lg-none" id="sidebarClose" type="button">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <hr class="sidebar-divider">
    <div class="sidebar-user">
        <div class="d-flex align-items-center px-3 mb-3">
            <div class="avatar-sm bg-accent text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:38px;height:38px;font-weight:600;font-size:16px;">
                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="sidebar-text">
                <div class="fw-semibold small"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></div>
                <div class="text-muted" style="font-size:11px;">
                    <span class="badge <?php echo ($_SESSION['user_role'] === 'Admin') ? 'bg-accent' : 'bg-secondary'; ?> rounded-pill" style="font-size:10px;">
                        <?php echo $_SESSION['user_role'] ?? 'Officer'; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <hr class="sidebar-divider">
    <ul class="nav flex-column" id="sidebarNav">
        <li class="nav-item">
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/dashboard.php">
                <i class="bi bi-speedometer2"></i> <span class="sidebar-text">Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/vendors/') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/vendors/index.php">
                <i class="bi bi-people"></i> <span class="sidebar-text">Vendors</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/stalls/') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/stalls/index.php">
                <i class="bi bi-building"></i> <span class="sidebar-text">Stalls</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/allocations/') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/allocations/index.php">
                <i class="bi bi-diagram-3"></i> <span class="sidebar-text">Allocations</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/payments/') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/payments/index.php">
                <i class="bi bi-cash-coin"></i> <span class="sidebar-text">Payments</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/reports/') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/reports/index.php">
                <i class="bi bi-file-earmark-bar-graph"></i> <span class="sidebar-text">Reports</span>
            </a>
        </li>
        <?php if (isAdmin()): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/users/') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/users/index.php">
                <i class="bi bi-shield-lock"></i> <span class="sidebar-text">Users</span>
            </a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/settings.php') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/settings.php">
                <i class="bi bi-gear"></i> <span class="sidebar-text">Settings</span>
            </a>
        </li>
    </ul>
    <hr class="sidebar-divider mt-auto">
    <div class="px-3 py-2 sidebar-text">
        <div class="small text-muted"><?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?></div>
    </div>
</div>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div id="page-content-wrapper">
    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg top-navbar">
        <div class="container-fluid">
            <button class="btn btn-link navbar-toggler-custom" id="sidebarToggle" type="button">
                <i class="bi bi-list"></i>
            </button>
            <div class="d-flex align-items-center ms-auto gap-3">
                <!-- Global Search -->
                <form class="search-form d-none d-md-block" action="<?php echo BASE_URL; ?>/search.php" method="GET">
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control search-input" name="q" placeholder="Search vendors, stalls..." aria-label="Search">
                        <button class="btn btn-primary search-btn" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
                <!-- Notifications -->
                <div class="dropdown">
                    <button class="btn btn-link position-relative notification-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell"></i>
                        <?php $notifCount = getUnreadNotificationCount(); ?>
                        <?php if ($notifCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadge">
                            <?php echo $notifCount; ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-dropdown" style="width:320px;">
                        <div class="dropdown-header d-flex justify-content-between align-items-center">
                            <strong>Notifications</strong>
                            <?php if ($notifCount > 0): ?>
                            <a href="#" class="text-decoration-none small" id="markAllRead">Mark all read</a>
                            <?php endif; ?>
                        </div>
                        <div class="dropdown-divider"></div>
                        <div id="notificationList">
                            <?php
                            try {
                                $pdo = getDbConnection();
                                $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5");
                                while ($notif = $stmt->fetch()) {
                                    $iconMap = [
                                        'payment_overdue' => 'bi-exclamation-triangle text-danger',
                                        'allocation_expiring' => 'bi-clock text-warning',
                                        'new_vendor' => 'bi-person-plus text-success',
                                        'system' => 'bi-gear text-info',
                                    ];
                                    $icon = $iconMap[$notif['type']] ?? 'bi-bell text-secondary';
                                    $bgClass = $notif['is_read'] ? '' : 'bg-light';
                                    echo '<a class="dropdown-item ' . $bgClass . '" href="#">
                                        <div class="d-flex align-items-start">
                                            <i class="bi ' . $icon . ' me-2 mt-1"></i>
                                            <div>
                                                <div class="fw-semibold small">' . htmlspecialchars($notif['title']) . '</div>
                                                <div class="text-muted small">' . htmlspecialchars($notif['message']) . '</div>
                                                <div class="text-muted" style="font-size:10px;">' . timeElapsed($notif['created_at']) . '</div>
                                            </div>
                                        </div>
                                    </a>';
                                    echo '<div class="dropdown-divider"></div>';
                                }
                            } catch (PDOException $e) {
                                echo '<div class="dropdown-item text-muted">No notifications</div>';
                            }
                            ?>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-center small" href="#">View all notifications</a>
                    </div>
                </div>
                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle user-dropdown" type="button" data-bs-toggle="dropdown">
                        <div class="avatar-sm bg-accent text-white rounded-circle d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-weight:600;font-size:14px;">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></h6></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
