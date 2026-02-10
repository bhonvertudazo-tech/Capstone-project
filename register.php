<?php
require_once 'config.php';

if (isLoggedIn()) {
    if (getUserRole() === 'admin' || getUserRole() === 'staff') {
        redirect('admin/dashboard.php');
    }
    redirect('resident/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $full_name = sanitize($_POST['full_name']);
    $address = sanitize($_POST['address']);
    $contact_number = sanitize($_POST['contact_number']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        showAlert('danger', 'Passwords do not match');
    } elseif (strlen($password) < 6) {
        showAlert('danger', 'Password must be at least 6 characters');
    } elseif (!$address || !$contact_number) {
        showAlert('danger', 'Please fill in all required fields');
    } else {
        try {
            $db = new Database();
            $conn = $db->conn;

            $stmt = $conn->prepare("SHOW COLUMNS FROM users LIKE ?");
            $stmt->execute(['address']);
            $hasAddress = (bool) $stmt->fetch();

            $stmt = $conn->prepare("SHOW COLUMNS FROM users LIKE ?");
            $stmt->execute(['contact_number']);
            $hasContact = (bool) $stmt->fetch();

            $stmt = $conn->prepare("SHOW COLUMNS FROM users LIKE ?");
            $stmt->execute(['resident_id']);
            $hasResidentId = (bool) $stmt->fetch();

            if (!$hasAddress || !$hasContact) {
                showAlert('danger', "Registration failed: your database is missing required columns. Run in phpMyAdmin: ALTER TABLE users ADD address TEXT NOT NULL, ADD contact_number VARCHAR(20) NOT NULL;");
                redirect('register.php');
            }

            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $email]);
            $existing = $stmt->fetch();

            if ($existing) {
                showAlert('danger', 'Username or email already exists');
            } else {
                $hashed_password = password_hash($password, HASH_ALGO);

                $residentId = null;
                if ($hasResidentId) {
                    $parts = preg_split('/\s+/', trim($full_name));
                    $firstName = $parts[0] ?? '';
                    $lastName = '';
                    if (count($parts) > 1) {
                        $lastName = trim(implode(' ', array_slice($parts, 1)));
                    }

                    $stmt = $conn->prepare("SELECT id FROM residents WHERE email = ? LIMIT 1");
                    $stmt->execute([$email]);
                    $found = $stmt->fetch();
                    if ($found) {
                        $residentId = (int) $found['id'];
                    } else {
                        $stmt = $conn->prepare("INSERT INTO residents (first_name, last_name, gender, contact_number, email, address) VALUES (?, ?, 'other', ?, ?, ?)");
                        $stmt->execute([$firstName ?: $full_name, $lastName ?: $full_name, $contact_number, $email, $address]);
                        $residentId = (int) $conn->lastInsertId();
                    }
                }

                if ($hasResidentId) {
                    $stmt = $conn->prepare("INSERT INTO users (resident_id, username, password, email, full_name, address, contact_number, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'resident', 'active')");
                    $stmt->execute([$residentId, $username, $hashed_password, $email, $full_name, $address, $contact_number]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, address, contact_number, role, status) VALUES (?, ?, ?, ?, ?, ?, 'resident', 'active')");
                    $stmt->execute([$username, $hashed_password, $email, $full_name, $address, $contact_number]);
                }

                showAlert('success', 'Registration successful. Please log in.');
                redirect('login.php');
            }
        } catch (PDOException $e) {
            error_log('Registration error: ' . $e->getMessage());
            showAlert('danger', 'Registration failed. Please try again.');
        }
    }
}

$page_title = 'Register - ' . APP_NAME;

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

        textarea.form-control {
            border-left: 1px solid var(--border);
            border-radius: 12px;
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
            <p class="auth-subtitle mb-0">Create your account</p>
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
                    <label for="full_name" class="form-label">Full Name</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                        <input type="text" class="form-control" id="full_name" name="full_name" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2" required></textarea>
                </div>

                <div class="mb-3">
                    <label for="contact_number" class="form-label">Contact Number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                        <input type="tel" class="form-control" id="contact_number" name="contact_number" required>
                    </div>
                </div>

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
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Show password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword" aria-label="Show confirm password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </form>

            <div class="text-center mt-3">
                <small class="link-muted">
                    Already have an account?
                    <a href="<?php echo BASE_URL; ?>login.php">Sign in</a>
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePasswordVisibility(inputId, buttonId) {
            const input = document.getElementById(inputId);
            const btn = document.getElementById(buttonId);
            if (!input || !btn) return;

            const icon = btn.querySelector('i');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            if (icon) {
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
            }
        }

        document.getElementById('togglePassword')?.addEventListener('click', function() {
            togglePasswordVisibility('password', 'togglePassword');
        });
        document.getElementById('toggleConfirmPassword')?.addEventListener('click', function() {
            togglePasswordVisibility('confirm_password', 'toggleConfirmPassword');
        });
    </script>
</body>
</html>

