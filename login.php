<?php
require_once 'config.php';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    try {
        $db = new Database();
        $conn = $db->conn;
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            $emailTo = $user['email'];
            $subject = 'New Login - ' . APP_NAME;
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
            $time = date('M d, Y h:i A');
            $htmlBody = '<p>Hi ' . htmlspecialchars($user['full_name']) . ',</p>'
                . '<p>Your account was logged in successfully.</p>'
                . '<p><strong>Time:</strong> ' . $time . '<br>'
                . '<strong>IP:</strong> ' . htmlspecialchars($ip) . '<br>'
                . '<strong>Device:</strong> ' . htmlspecialchars($userAgent) . '</p>'
                . '<p>If this wasn\'t you, please change your password immediately.</p>';
            sendEmail($emailTo, $subject, $htmlBody);
            
            // Log activity
            logActivity($user['id'], 'Login', 'Authentication', 'User logged in successfully');
            
            // Send login notification to admin
            $time = date('Y-m-d H:i:s');
            $ip = $_SERVER['REMOTE_ADDR'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            $adminSubject = 'BISN Login Notification: ' . htmlspecialchars($user['full_name']);
            $adminBody = '<h2>Login Notification</h2>'
                . '<p><strong>User:</strong> ' . htmlspecialchars($user['full_name']) . ' (' . htmlspecialchars($user['username']) . ')</p>'
                . '<p><strong>Time:</strong> ' . $time . '</p>'
                . '<p><strong>IP Address:</strong> ' . htmlspecialchars($ip) . '</p>'
                . '<p><strong>Device:</strong> ' . htmlspecialchars($userAgent) . '</p>'
                . '<hr>'
                . '<p><small>This is an automated notification from the Barangay Information System.</small></p>';
            sendEmail(ADMIN_EMAIL, $adminSubject, $adminBody);
            
            // Always redirect to admin dashboard (no role check for now)
            redirect('admin/dashboard.php');
        } else {
            showAlert('danger', 'Invalid username or password');
        }
    } catch(PDOException $e) {
        showAlert('danger', 'Login failed. Please try again.');
    }
}

$page_title = 'Login - ' . APP_NAME;

$logoCandidates = [
    __DIR__ . '/assets/barangay-logo.png' => BASE_URL . 'assets/barangay-logo.png',
    __DIR__ . '/assets/img/barangay-logo.png' => BASE_URL . 'assets/img/barangay-logo.png',
];

$logoUrl = BASE_URL . 'assets/img/barangay-logo.png';
foreach ($logoCandidates as $path => $url) {
    if (file_exists($path)) {
        $logoUrl = $url;
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand: #005F73;
            --accent: #2A9D8F;
            --bg: #F5F8FF;
            --card: #FFFFFF;
            --text: #0F172A;
            --muted: #5B7186;
            --border: #D9E3EC;
        }

        body {
            background: radial-gradient(1200px circle at 12% 12%, rgba(0, 95, 115, 0.18), transparent 45%),
                        radial-gradient(900px circle at 82% 18%, rgba(42, 157, 143, 0.16), transparent 55%),
                        var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-card {
            background: var(--card);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 20px;
            box-shadow: 0 12px 36px rgba(15, 23, 42, 0.12);
            overflow: hidden;
            width: 100%;
            max-width: 420px;
        }

        .auth-header {
            text-align: center;
            padding: 28px 30px 14px;
        }

        .auth-logo {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            margin-bottom: 14px;
            overflow: hidden;
        }

        .auth-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .auth-title {
            font-weight: 700;
            color: var(--text);
            margin-bottom: 4px;
        }

        .auth-subtitle {
            color: var(--muted);
            margin-bottom: 0;
        }

        .auth-body {
            padding: 20px 30px 30px;
        }

        .input-group-text {
            background: rgba(0, 95, 115, 0.08);
            border: 1px solid var(--border);
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: rgba(15, 23, 42, 0.65);
        }

        .form-control {
            border: 1px solid var(--border);
            border-left: none;
            border-radius: 0 12px 12px 0;
            padding: 12px 14px;
        }

        .form-control:focus {
            border-color: rgba(42, 157, 143, 0.45);
            box-shadow: 0 0 0 0.2rem rgba(42, 157, 143, 0.18);
        }

        .btn-auth {
            background: var(--brand);
            border: none;
            border-radius: 12px;
            padding: 12px 14px;
            font-weight: 600;
            width: 100%;
            box-shadow: 0 12px 28px rgba(0, 95, 115, 0.25);
        }
        .btn-auth:hover {
            background: #004956;
        }

        .link-muted {
            color: var(--muted);
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Barangay Logo">
            </div>
            <h3 class="auth-title mb-1"><?php echo htmlspecialchars(APP_NAME); ?></h3>
            <p class="auth-subtitle mb-0">Sign in to continue</p>
        </div>

        <div class="auth-body">
            <?php $alert = getAlert(); if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <button type="button" class="btn btn-outline-secondary" onclick="toggleLoginPassword()">
                            <i class="fas fa-eye" id="loginPasswordToggle"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="<?php echo BASE_URL; ?>forgot_password.php" class="small text-decoration-none">Forgot password?</a>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="text-center mt-3">
                <small class="link-muted">
                    Don't have an account?
                    <a href="<?php echo BASE_URL; ?>register.php">Register</a>
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleLoginPassword() {
        const passwordField = document.getElementById('password');
        const toggleIcon = document.getElementById('loginPasswordToggle');
        if (passwordField.type === 'password') {
            passwordField.type = 'text';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            passwordField.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }
    </script>
</body>
</html>
