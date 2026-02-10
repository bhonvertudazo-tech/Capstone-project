<?php
require_once __DIR__ . '/../config.php';

/**
 * @param array<string, string> $candidates
 */
function findExistingAssetUrl(array $candidates): ?string {
    foreach ($candidates as $path => $url) {
        if (file_exists($path)) {
            return $url;
        }
    }

    return null;
}

/**
 * @param array<string, string> $candidates
 */
function getBarangayAssetUrl(array $candidates): string {
    $existingUrl = findExistingAssetUrl($candidates);
    if ($existingUrl !== null) {
        return $existingUrl;
    }

    return BASE_URL . 'assets/img/barangay-logo.png';
}

function getCurrentAdminPage(): string {
    return basename($_SERVER['PHP_SELF'] ?? '') ?: '';
}

function buildAdminNavigation(): array {
    return [
        [
            'label' => 'Dashboard',
            'icon' => 'fas fa-tachometer-alt me-2',
            'href' => 'admin/dashboard.php',
            'matches' => ['dashboard.php'],
        ],
        [
            'label' => 'New Resident',
            'icon' => 'fas fa-user-plus me-2',
            'href' => 'admin/add_resident.php',
            'matches' => ['add_resident.php'],
        ],
        [
            'label' => 'Resident Records',
            'icon' => 'fas fa-users me-2',
            'href' => 'admin/residents.php',
            'matches' => ['residents.php', 'resident_profile.php', 'import_residents.php'],
        ],
        [
            'label' => 'Blotter Records',
            'icon' => 'fas fa-exclamation-triangle me-2',
            'href' => 'admin/blotter.php',
            'matches' => ['blotter.php'],
        ],
        [
            'label' => 'Residents List',
            'icon' => 'fas fa-list me-2',
            'href' => 'admin/residents_list.php',
            'matches' => ['residents_list.php'],
        ],
        [
            'label' => 'Reports',
            'icon' => 'fas fa-chart-bar me-2',
            'href' => 'admin/reports.php',
            'matches' => ['reports.php'],
        ],
        [
            'label' => 'Settings',
            'icon' => 'fas fa-cog me-2',
            'href' => 'admin/settings.php',
            'matches' => ['settings.php'],
        ],
    ];
}

function formatAdminHref(string $path): string {
    if ($path === '#') {
        return $path;
    }

    $hasHttpPrefix = strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0;
    if ($hasHttpPrefix) {
        return $path;
    }

    return BASE_URL . ltrim($path, '/');
}

function isNavItemActive(array $item, string $currentPage): bool {
    if (empty($item['matches'])) {
        return false;
    }

    return in_array($currentPage, $item['matches'], true);
}

function renderAdminHeader(string $pageTitle): void {
    $currentPage = getCurrentAdminPage();
    $logoCandidates = [
        __DIR__ . '/../assets/barangay-logo.png' => BASE_URL . 'assets/barangay-logo.png',
        __DIR__ . '/../assets/img/barangay-logo.png' => BASE_URL . 'assets/img/barangay-logo.png',
    ];
    $logoUrl = getBarangayAssetUrl($logoCandidates);
    $navItems = buildAdminNavigation();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($pageTitle); ?> - <?= htmlspecialchars(APP_NAME); ?></title>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($logoUrl); ?>">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <link href="<?= htmlspecialchars(BASE_URL); ?>assets/css/admin.css" rel="stylesheet">
    </head>
    <body>
        <!-- Top Header -->
        <header class="top-header">
            <div class="header-left">
                <img src="<?= htmlspecialchars($logoUrl); ?>" alt="Barangay Seal" class="header-logo">
                <div class="header-title">BARANGAY INFORMATION SYSTEM</div>
            </div>
        </header>

        <div id="logoPreviewOverlay" class="logo-overlay" role="dialog" aria-modal="true" aria-hidden="true">
            <div class="overlay-content">
                <button type="button" class="overlay-close" aria-label="Close logo preview">
                    <i class="fas fa-times"></i>
                </button>
                <img src="<?= htmlspecialchars($logoUrl); ?>" alt="Barangay Logo Preview">
            </div>
        </div>

        <!-- Sidebar -->
        <div class="sidebar">
            <div class="brand mb-4">
                <img src="<?= htmlspecialchars($logoUrl); ?>" alt="Barangay Logo">
                <div class="brand-text">
                    <p class="app"><?= htmlspecialchars(APP_NAME); ?></p>
                    <p class="sub">Admin Panel</p>
                </div>
            </div>
            <nav class="nav flex-column">
                <?php foreach ($navItems as $item): ?>
                    <?php $isActive = isNavItemActive($item, $currentPage); ?>
                    <a
                        class="nav-link<?= $isActive ? ' active' : ''; ?><?= $item['href'] === '#' ? ' disabled' : ''; ?>"
                        href="<?= htmlspecialchars(formatAdminHref($item['href'])); ?>"
                    >
                        <i class="<?= htmlspecialchars($item['icon']); ?>"></i> <?= htmlspecialchars($item['label']); ?>
                    </a>
                <?php endforeach; ?>
                <hr class="text-white-50">
                <a class="nav-link" href="<?= htmlspecialchars(BASE_URL); ?>logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
    <?php
}

function renderAdminPageHeader(string $pageTitle, string $description = ''): void {
    ?>
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-main">
            <span class="page-breadcrumb">System / <?= htmlspecialchars($pageTitle); ?></span>
            <h2 class="page-title mb-0"><?= htmlspecialchars($pageTitle); ?></h2>
            <?php if ($description !== ''): ?>
                <p class="page-subtitle mb-0"><?= htmlspecialchars($description); ?></p>
            <?php endif; ?>
        </div>
        <div class="page-header-meta">
            <span class="meta-label">Signed in as</span>
            <span class="meta-user"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin User'); ?></span>
            <span class="meta-role"><?php echo ucfirst(htmlspecialchars($_SESSION['user_role'] ?? 'Admin')); ?></span>
        </div>
    </div>

    <?php $alert = getAlert(); if ($alert): ?>
        <div class="alert alert-<?= htmlspecialchars($alert['type']); ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alert['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php
}

function renderAdminFooter(): void {
    ?>
        </div>
        <script>
        (function() {
            const overlay = document.getElementById('logoPreviewOverlay');
            if (!overlay) return;

            const overlayImage = overlay.querySelector('img');
            const closeButton = overlay.querySelector('.overlay-close');
            const logoTriggers = document.querySelectorAll('.header-logo, .sidebar .brand img');

            function openOverlay(src, alt) {
                overlayImage.src = src;
                overlayImage.alt = alt || 'Barangay Logo Preview';
                overlay.setAttribute('aria-hidden', 'false');
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            function closeOverlay() {
                overlay.classList.remove('active');
                overlay.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            logoTriggers.forEach(img => {
                img.style.cursor = 'zoom-in';
                img.addEventListener('click', () => openOverlay(img.src, img.alt));
                img.setAttribute('tabindex', '0');
                img.addEventListener('keypress', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        openOverlay(img.src, img.alt);
                    }
                });
            });

            overlay.addEventListener('click', event => {
                if (event.target === overlay) {
                    closeOverlay();
                }
            });

            if (closeButton) {
                closeButton.addEventListener('click', closeOverlay);
            }

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && overlay.classList.contains('active')) {
                    closeOverlay();
                }
            });
        })();
        </script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
?>
