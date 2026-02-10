<?php
require_once 'config.php';

if (isLoggedIn()) {
    if (getUserRole() === 'admin' || getUserRole() === 'staff') {
        redirect('admin/dashboard.php');
    }
    redirect('resident/dashboard.php');
}

$token = isset($_GET['token']) ? $_GET['token'] : '';
$token = is_string($token) ? $token : '';
$otpResetId = isset($_SESSION['otp_reset_id']) ? (int) $_SESSION['otp_reset_id'] : 0;
$otpUserId = isset($_SESSION['otp_user_id']) ? (int) $_SESSION['otp_user_id'] : 0;

if (!$token && (!$otpResetId || !$otpUserId)) {
    showAlert('danger', 'Invalid reset request.');
    redirect('login.php');
}

$tokenHash = $token ? hash('sha256', $token) : '';

try {
    $db = new Database();
    $conn = $db->conn;

    if ($token) {
        $stmt = $conn->prepare("SELECT pr.*, u.email, u.full_name, u.status FROM password_resets pr INNER JOIN users u ON u.id = pr.user_id WHERE pr.token_hash = ? LIMIT 1");
        $stmt->execute([$tokenHash]);
    } else {
        $stmt = $conn->prepare("SELECT pr.*, u.email, u.full_name, u.status FROM password_resets pr INNER JOIN users u ON u.id = pr.user_id WHERE pr.id = ? AND pr.user_id = ? LIMIT 1");
        $stmt->execute([$otpResetId, $otpUserId]);
    }
    $reset = $stmt->fetch();

    $isValid = false;
    if ($reset && $reset['status'] === 'active' && empty($reset['used_at'])) {
        $isValid = strtotime($reset['expires_at']) !== false && strtotime($reset['expires_at']) > time();
    }

    if (!$isValid) {
        showAlert('danger', 'This reset request is invalid or expired.');
        redirect('login.php');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if ($password !== $confirm_password) {
            showAlert('danger', 'Passwords do not match');
        } elseif (strlen($password) < 6) {
            showAlert('danger', 'Password must be at least 6 characters');
        } else {
            $hashed_password = password_hash($password, HASH_ALGO);

            $conn->beginTransaction();

            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $reset['user_id']]);

            $stmt = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
            $stmt->execute([$reset['id']]);

            $conn->commit();

            showAlert('success', 'Password updated successfully. Please log in.');
            unset($_SESSION['otp_reset_id'], $_SESSION['otp_user_id'], $_SESSION['otp_email']);
            redirect('login.php');
        }
    }
} catch (PDOException $e) {
    showAlert('danger', 'Reset failed. Please try again.');
    redirect('login.php');
}

$page_title = 'Reset Password - ' . APP_NAME;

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
            padding: 24px;
        }

        .auth-card {
            background: var(--card);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 20px;
            box-shadow: 0 12px 36px rgba(15, 23, 42, 0.12);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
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

        .toggle-btn {
            border-radius: 0 12px 12px 0;
            border-left: none;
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
            <h3 class="auth-title mb-1">Reset Password</h3>
            <p class="auth-subtitle mb-0">Set a new password for your account.</p>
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
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <button type="button" class="btn btn-outline-secondary toggle-btn" onclick="toggleFieldVisibility('password', 'passwordToggleIcon')">
                            <i class="fas fa-eye" id="passwordToggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <button type="button" class="btn btn-outline-secondary toggle-btn" onclick="toggleFieldVisibility('confirm_password', 'confirmPasswordToggleIcon')">
                            <i class="fas fa-eye" id="confirmPasswordToggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-save me-1"></i> Update Password
                </button>
            </form>

            <div class="text-center mt-3">
                <small class="link-muted">
                    Remembered your password?
                    <a href="<?php echo BASE_URL; ?>login.php">Sign in</a>
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleFieldVisibility(fieldId, iconId) {
        const field = document.getElementById(fieldId);
        const icon = document.getElementById(iconId);
        const isPassword = field.type === 'password';
        field.type = isPassword ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !isPassword);
        icon.classList.toggle('fa-eye-slash', isPassword);
    }
    </script>
</body>
</html>
