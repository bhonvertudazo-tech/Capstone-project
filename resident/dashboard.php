<?php
require_once '../config.php';
requireLogin();

if (getUserRole() !== 'resident') {
    redirect('admin/dashboard.php');
}

$pageTitle = 'Resident Dashboard - ' . APP_NAME;

$logoCandidates = [
    __DIR__ . '/../assets/barangay-logo.png' => BASE_URL . 'assets/barangay-logo.png',
    __DIR__ . '/../assets/img/barangay-logo.png' => BASE_URL . 'assets/img/barangay-logo.png',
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
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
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
        }

        .page-shell {
            max-width: 980px;
            margin: 0 auto;
            padding: 28px 18px 60px;
        }

        .brand-chip {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.75);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 16px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.06);
        }

        .brand-chip img {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: #fff;
        }

        .brand-title {
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }

        .brand-subtitle {
            color: var(--muted);
            margin: 0;
            font-size: 0.95rem;
        }

        .card-clean {
            background: var(--card);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 18px;
            box-shadow: 0 12px 36px rgba(15, 23, 42, 0.10);
        }

        .btn-brand {
            background: var(--brand);
            border: none;
            border-radius: 12px;
            font-weight: 600;
            padding: 10px 14px;
        }

        .btn-brand:hover {
            background: #004956;
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div class="brand-chip">
                <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Barangay Logo">
                <div>
                    <p class="brand-title"><?php echo htmlspecialchars(APP_NAME); ?></p>
                    <p class="brand-subtitle">Resident Portal</p>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="<?php echo htmlspecialchars(BASE_URL); ?>logout.php" class="btn btn-outline-secondary" style="border-radius:12px;">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>

        <?php $alert = getAlert(); if ($alert): ?>
            <div class="alert alert-<?php echo htmlspecialchars($alert['type']); ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($alert['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card-clean">
            <div class="card-body p-4 p-lg-5">
                <h3 class="mb-2">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Resident'); ?>.</h3>
                <p class="text-muted mb-4">Your resident dashboard is ready. This page was added so resident logins no longer redirect to a missing URL.</p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 border rounded-4 h-100">
                            <h6 class="fw-semibold mb-2"><i class="fas fa-id-card me-2"></i>Profile</h6>
                            <p class="text-muted small mb-3">View and manage your resident profile information.</p>
                            <button class="btn btn-brand" type="button" disabled>
                                Coming soon
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 border rounded-4 h-100">
                            <h6 class="fw-semibold mb-2"><i class="fas fa-file-alt me-2"></i>Documents</h6>
                            <p class="text-muted small mb-3">Request and track barangay documents.</p>
                            <button class="btn btn-brand" type="button" disabled>
                                Coming soon
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
