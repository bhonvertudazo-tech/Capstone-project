<?php
require_once 'config.php';

if (isLoggedIn()) {
    if (getUserRole() === 'admin' || getUserRole() === 'staff') {
        redirect('admin/dashboard.php');
    }
    redirect('resident/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);

    try {
        $db = new Database();
        $conn = $db->conn;

        $stmt = $conn->prepare("SELECT id, full_name, email, status FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $genericMessage = 'If an account with that email exists, an OTP has been sent.';

        if (!$user || $user['status'] !== 'active') {
            showAlert('success', $genericMessage);
        } else {
            $otp = (string) random_int(100000, 999999);
            $tokenHash = hash('sha256', $otp);
            $expiresAt = date('Y-m-d H:i:s', time() + 300);
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
            $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null;

            $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at, request_ip, user_agent) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user['id'], $tokenHash, $expiresAt, $ip, $ua]);

            $subject = 'Email Verification OTP - ' . APP_NAME;
            $htmlBody = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email Verification OTP</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:Arial,Helvetica,sans-serif;">
    <div style="max-width:600px;margin:40px auto;background:#ffffff;border-radius:12px;box-shadow:0 6px 24px rgba(15,23,42,0.12);overflow:hidden;">
        <header style="background:#0d6efd;padding:28px 24px;text-align:center;">
            <h1 style="margin:0;color:#ffffff;font-size:28px;">' . htmlspecialchars(APP_NAME) . '</h1>
            <p style="margin:10px 0 0;color:#e0e9ff;font-size:16px;">Barangay Management System</p>
        </header>
        <main style="padding:32px 24px 36px;">
            <p style="font-size:18px;color:#1f2937;margin:0 0 20px;">Hello,</p>
            <p style="font-size:16px;color:#4b5563;margin:0 0 24px;">We received a request to verify your email address. Please use the one-time password (OTP) below to continue.</p>
            <div style="background:#f8fbff;border:2px dashed #0d6efd;border-radius:10px;padding:26px;text-align:center;margin:24px 0;">
                <p style="margin:0 0 12px;color:#64748b;font-size:13px;text-transform:uppercase;letter-spacing:1.5px;">Your One-Time Password</p>
                <div style="font-size:38px;font-weight:700;letter-spacing:6px;color:#0d6efd;background:#ffffff;padding:18px 24px;border-radius:6px;display:inline-flex;align-items:center;gap:12px;">
                    <span style="font-size:30px;">🔐</span>' . htmlspecialchars($otp) . '
                </div>
            </div>
            <p style="font-size:15px;color:#4b5563;margin:0 0 16px;">This OTP is valid for <strong>5 minutes</strong>. Enter the code in the system to continue.</p>
            <p style="font-size:15px;color:#dc2626;margin:0 0 12px;">⚠️ Do not share this code with anyone.</p>
            <p style="font-size:15px;color:#4b5563;margin:0 0 16px;">If you did not request this verification, please ignore this email.</p>
            <p style="font-size:16px;color:#1f2937;margin:28px 0 4px;">Thank you,</p>
            <p style="font-size:16px;color:#111827;font-weight:600;margin:0;">Barangay Management System</p>
            <p style="font-size:13px;color:#6b7280;margin:6px 0 0;">Official System Notification</p>
        </main>
        <footer style="background:#f9fafb;padding:18px 24px;text-align:center;border-top:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:13px;">&copy; ' . date('Y') . ' ' . htmlspecialchars(APP_NAME) . '. All rights reserved.</p>
            <p style="margin:8px 0 0;color:#9ca3af;font-size:12px;">This is an automated message. Please do not reply.</p>
        </footer>
    </div>
</body>
</html>';

            $sent = sendEmail($user['email'], $subject, $htmlBody);
            if ($sent) {
                $_SESSION['otp_email'] = $user['email'];
                showAlert('success', 'OTP sent. Please check your email.');
                redirect('verify_otp.php');
            }

            showAlert('danger', 'OTP could not be sent. Please check SMTP settings in config.php and view c:/xampp/apache/logs/error.log for the Email send error.');
            redirect('forgot_password.php');
        }

        redirect('login.php');
    } catch (PDOException $e) {
        showAlert('danger', 'Request failed. Please try again.');
    }
}

$page_title = 'Forgot Password - ' . APP_NAME;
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
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            padding: 12px 15px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container" style="max-width: 520px;">
        <div class="card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h3>Forgot Password</h3>
                    <p class="text-muted mb-0">Enter your email to receive an OTP code.</p>
                </div>

                <?php $alert = getAlert(); if ($alert): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $alert['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label"><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-paper-plane"></i> Send OTP
                    </button>
                </form>

                <div class="text-center mt-3">
                    <small class="text-muted"><a href="<?php echo BASE_URL; ?>login.php">Back to login</a></small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
