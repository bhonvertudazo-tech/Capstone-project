<?php
require_once 'config.php';

if (isLoggedIn()) {
    if (getUserRole() === 'admin' || getUserRole() === 'staff') {
        redirect('admin/dashboard.php');
    }
    redirect('resident/dashboard.php');
}

$emailDefault = isset($_SESSION['otp_email']) ? $_SESSION['otp_email'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $otp = sanitize($_POST['otp']);

    if (!$email || !$otp) {
        showAlert('danger', 'Please enter your email and OTP.');
    } else {
        try {
            $db = new Database();
            $conn = $db->conn;

            $stmt = $conn->prepare("SELECT id, full_name, email, status FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || $user['status'] !== 'active') {
                showAlert('danger', 'Invalid OTP.');
            } else {
                $otpHash = hash('sha256', $otp);

                $stmt = $conn->prepare("SELECT * FROM password_resets WHERE user_id = ? AND token_hash = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1");
                $stmt->execute([$user['id'], $otpHash]);
                $reset = $stmt->fetch();

                $isValid = false;
                if ($reset) {
                    $isValid = strtotime($reset['expires_at']) !== false && strtotime($reset['expires_at']) > time();
                }

                if (!$isValid) {
                    showAlert('danger', 'Invalid or expired OTP.');
                } else {
                    $_SESSION['otp_user_id'] = $user['id'];
                    $_SESSION['otp_reset_id'] = $reset['id'];
                    $_SESSION['otp_email'] = $user['email'];

                    showAlert('success', 'OTP verified. You can now change your password.');
                    redirect('reset_password.php');
                }
            }
        } catch (PDOException $e) {
            showAlert('danger', 'Verification failed. Please try again.');
        }
    }
}

$page_title = 'Verify OTP - ' . APP_NAME;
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
            --brand: #2563eb;
            --brand-2: #16a34a;
            --bg: #f5f8ff;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
        }

        body {
            background: radial-gradient(1200px circle at 10% 10%, rgba(37, 99, 235, 0.10), transparent 40%),
                        radial-gradient(900px circle at 90% 30%, rgba(22, 163, 74, 0.08), transparent 40%),
                        var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .auth-wrap {
            width: 100%;
            padding: 24px 0;
        }

        .auth-card {
            background: var(--card);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .auth-header {
            text-align: center;
            padding: 28px 28px 10px;
        }

        .auth-logo {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.15), rgba(22, 163, 74, 0.12));
            color: var(--brand);
            margin-bottom: 12px;
            font-size: 22px;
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
            padding: 18px 28px 28px;
        }

        .input-group-text {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #475569;
        }

        .form-control {
            border: 1px solid var(--border);
            border-left: none;
            border-radius: 0 12px 12px 0;
            padding: 12px 12px;
        }

        .form-control:focus {
            border-color: rgba(37, 99, 235, 0.45);
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
        }

        .btn-auth {
            background: linear-gradient(135deg, var(--brand), var(--brand-2));
            border: none;
            border-radius: 12px;
            padding: 12px 14px;
            font-weight: 600;
        }

        .link-muted {
            color: var(--muted);
        }
    </style>
</head>
<body>
    <div class="auth-wrap">
        <div class="container" style="max-width: 520px;">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-logo" aria-hidden="true"><i class="fas fa-shield-alt"></i></div>
                    <h3 class="auth-title">Verify OTP</h3>
                    <p class="auth-subtitle">Enter the OTP sent to your email</p>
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
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($emailDefault); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="otp" class="form-label">OTP Code</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                <input type="text" class="form-control" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" required>
                            </div>
                            <div class="form-text">OTP expires in 10 minutes.</div>
                        </div>

                        <button type="submit" class="btn btn-auth w-100">
                            <i class="fas fa-check"></i> Verify
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <small class="link-muted">
                            <a href="<?php echo BASE_URL; ?>forgot_password.php">Resend OTP</a>
                            &nbsp;|&nbsp;
                            <a href="<?php echo BASE_URL; ?>login.php">Back to login</a>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
