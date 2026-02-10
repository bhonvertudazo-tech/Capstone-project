<?php
require_once '../config.php';
require_once '../includes/admin_header.php';
requireLogin();

$totalResidents = null;
$totalBlotter = null;
$totalDocuments = null;
$error = '';

try {
    $conn = Database::getConnection();

    // Total residents
    $stmt = $conn->query('SELECT COUNT(*) AS total FROM residents');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalResidents = (int)($row['total'] ?? 0);

    // Total blotter records (if table exists)
    try {
        $stmt = $conn->query('SELECT COUNT(*) AS total FROM blotter_records');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalBlotter = (int)($row['total'] ?? 0);
    } catch (Throwable $e) {
        $totalBlotter = null;
    }

    // Total issued documents (if table exists)
    try {
        $stmt = $conn->query('SELECT COUNT(*) AS total FROM issued_documents');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalDocuments = (int)($row['total'] ?? 0);
    } catch (Throwable $e) {
        $totalDocuments = null;
    }
} catch (Throwable $e) {
    error_log('Reports page error: ' . $e->getMessage());
    $error = 'Unable to load reports data.';
}

$pageTitle = 'Reports';
$pageHeaderTitle = 'Reports Overview';
$pageHeaderSubtitle = 'Quick summary of key barangay records.';

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageHeaderTitle, $pageHeaderSubtitle);
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Total Residents</h5>
                <p class="display-6 mb-0">
                    <?= $totalResidents !== null ? number_format($totalResidents) : '—'; ?>
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Blotter Records</h5>
                <p class="display-6 mb-0">
                    <?= $totalBlotter !== null ? number_format($totalBlotter) : '—'; ?>
                </p>
                <?php if ($totalBlotter === null): ?>
                    <p class="text-muted small mb-0">Table not available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Issued Documents</h5>
                <p class="display-6 mb-0">
                    <?= $totalDocuments !== null ? number_format($totalDocuments) : '—'; ?>
                </p>
                <?php if ($totalDocuments === null): ?>
                    <p class="text-muted small mb-0">Table not available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php renderAdminFooter(); ?>
