<?php
/**
 * Login Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: " . BASE_URL . "/dashboard.php");
    exit();
}

// Allow resetting login attempts via query param (for testing)
if (isset($_GET['reset_attempts'])) {
    $_SESSION['login_attempts'] = [];
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$error = '';

// ===== Login Rate Limiting =====
$maxAttempts = 5;
$lockoutTime = 15 * 60; // 15 minutes

// Initialize login attempts tracking in session
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}

// Clean up old attempts
$_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], function($time) use ($lockoutTime) {
    return $time > (time() - $lockoutTime);
});

// Check if locked out
$isLockedOut = count($_SESSION['login_attempts']) >= $maxAttempts;
if ($isLockedOut) {
    $lockoutRemaining = $lockoutTime - (time() - min($_SESSION['login_attempts']));
    $minutes = ceil($lockoutRemaining / 60);
    $error = 'Too many login attempts. Please try again in ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLockedOut) {
    // Check CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $pdo = getDbConnection();
                // Using prepared statement to prevent SQL injection
                $stmt = $pdo->prepare("SELECT user_id, username, password_hash, full_name, role, status FROM users WHERE username = :username LIMIT 1");
                $stmt->execute([':username' => $username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['status'] === 'Inactive') {
                        $error = 'Your account has been deactivated. Please contact an administrator.';
                    } else {
                        // Clear failed attempts on successful login
                        $_SESSION['login_attempts'] = [];

                        // Set session variables
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['logged_in'] = true;
                        $_SESSION['last_activity'] = time();

                        // Regenerate session ID to prevent session fixation
                        session_regenerate_id(true);

                        // Update last login timestamp
                        $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = :user_id");
                        $updateStmt->execute([':user_id' => $user['user_id']]);

                        // Log activity
                        require_once __DIR__ . '/../includes/functions.php';
                        logActivity('Login', 'Auth', $user['user_id'], 'User ' . $username . ' logged into the system');

                        // Redirect to dashboard
                        header("Location: " . BASE_URL . "/dashboard.php");
                        exit();
                    }
                } else {
                    // Record failed attempt
                    $_SESSION['login_attempts'][] = time();
                    $remaining = $maxAttempts - count($_SESSION['login_attempts']);
                    if ($remaining <= 0) {
                        $error = 'Too many login attempts. Please try again in ' . ceil($lockoutTime / 60) . ' minutes.';
                    } else {
                        $error = 'Invalid username or password. ' . $remaining . ' attempt' . ($remaining > 1 ? 's' : '') . ' remaining.';
                    }
                }
            } catch (PDOException $e) {
                $error = 'System error. Please try again later.';
            }
        }
    }
}

$pageTitle = 'Login';
$hideSidebar = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo CSS_URL; ?>/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-shop"></i>
                </div>
                <h3 class="mb-1 fw-bold"><?php echo APP_NAME; ?></h3>
                <p class="text-muted small mb-0"><?php echo MARKET_NAME; ?></p>
            </div>
            <div class="login-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div><?php echo htmlspecialchars($error); ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['timeout']) && $_GET['timeout'] == 1): ?>
                    <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center" role="alert">
                        <i class="bi bi-clock-fill me-2"></i>
                        <div>Your session has expired. Please login again.</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['loggedout']) && $_GET['loggedout'] == 1): ?>
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <div>You have been successfully logged out.</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" autocomplete="off" novalidate>
                    <?php echo csrfField(); ?>
                    <div class="mb-3">
                        <label for="username" class="form-label small fw-semibold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Enter your username" required autofocus
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label small fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Enter your password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                        </button>
                    </div>
                </form>
            </div>
            <div class="login-footer">
                <p class="small text-muted mb-0">
                    &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> | <?php echo MARKET_LOCATION; ?>
                </p>
                <p class="small text-muted mb-0 mt-1">
                    <strong>Demo:</strong> admin / admin123 | officer1 / officer123
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword')?.addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                passwordInput.type = 'password';
                icon.className = 'bi bi-eye';
            }
        });
    </script>
</body>
</html>
