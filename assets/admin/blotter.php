<?php
require_once '../config.php';
require_once '../includes/admin_header.php';
requireLogin();

$error = '';
$success = '';
$blotterRecords = [];

function getBlotterStatusBadgeClass(string $status): string
{
    if ($status === 'open') {
        return 'danger';
    }

    if ($status === 'closed') {
        return 'success';
    }

    return 'warning';
}

try {
    $conn = Database::getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $incident_type = sanitize($_POST['incident_type'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $date_reported = sanitize($_POST['date_reported'] ?? '');
        $time_reported = sanitize($_POST['time_reported'] ?? '');
        $location = sanitize($_POST['location'] ?? '');
        $reported_by = sanitize($_POST['reported_by'] ?? '');
        $status = sanitize($_POST['status'] ?? 'open');

        if ($incident_type === '' || $description === '' || $date_reported === '') {
            $error = 'Incident type, description, and date reported are required.';
        } else {
            $insertSql = 'INSERT INTO blotter_records (incident_type, description, date_reported, time_reported, location, reported_by, status) VALUES (?, ?, ?, ?, ?, ?, ?)';
            $stmt = $conn->prepare($insertSql);
            $stmt->execute([
                $incident_type,
                $description,
                $date_reported,
                $time_reported,
                $location,
                $reported_by,
                $status,
            ]);

            logActivity(
                $_SESSION['user_id'],
                'Add Blotter Record',
                'Blotter',
                'Added blotter record for incident: ' . $incident_type
            );

            $success = 'Blotter record added successfully!';
        }
    }

    $selectSql = 'SELECT * FROM blotter_records ORDER BY date_reported DESC';
    $stmt = $conn->prepare($selectSql);
    $stmt->execute();
    $blotterRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Blotter page error: ' . $e->getMessage());
    if ($error === '') {
        $error = 'Error loading blotter records.';
    }
}

$pageTitle = 'Blotter Records';
$pageHeaderTitle = 'Blotter Records';
$pageHeaderSubtitle = 'Manage incident reports and blotter entries.';

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageHeaderTitle, $pageHeaderSubtitle);
?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div></div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBlotterModal">
        <i class="fas fa-plus"></i> Add Blotter Record
    </button>
</div>

<div class="d-flex justify-content-center">
    <div class="card" style="width: 95%;">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Incident Type</th>
                        <th>Description</th>
                        <th>Date Reported</th>
                        <th>Location</th>
                        <th>Reported By</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($blotterRecords)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No blotter records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($blotterRecords as $record): ?>
                            <tr>
                                <td><?= htmlspecialchars($record['id']); ?></td>
                                <td><?= htmlspecialchars($record['incident_type']); ?></td>
                                <td><?= htmlspecialchars(substr($record['description'], 0, 50)) . (strlen($record['description']) > 50 ? '...' : ''); ?></td>
                                <td><?= htmlspecialchars($record['date_reported']); ?></td>
                                <td><?= htmlspecialchars($record['location']); ?></td>
                                <td><?= htmlspecialchars($record['reported_by']); ?></td>
                                <td>
                                    <?php $statusClass = getBlotterStatusBadgeClass((string)($record['status'] ?? '')); ?>
                                    <span class="badge bg-<?= htmlspecialchars($statusClass); ?>">
                                        <?= ucfirst(htmlspecialchars($record['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<!-- Add Blotter Modal -->
<div class="modal fade" id="addBlotterModal" tabindex="-1" aria-labelledby="addBlotterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addBlotterModalLabel">Add Blotter Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="incident_type" class="form-label">Incident Type *</label>
                            <input type="text" class="form-control" id="incident_type" name="incident_type" required>
                        </div>
                        <div class="col-md-6">
                            <label for="date_reported" class="form-label">Date Reported *</label>
                            <input type="date" class="form-control" id="date_reported" name="date_reported" required>
                        </div>
                        <div class="col-md-6">
                            <label for="time_reported" class="form-label">Time Reported</label>
                            <input type="time" class="form-control" id="time_reported" name="time_reported">
                        </div>
                        <div class="col-md-6">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location">
                        </div>
                        <div class="col-md-6">
                            <label for="reported_by" class="form-label">Reported By</label>
                            <input type="text" class="form-control" id="reported_by" name="reported_by">
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="open">Open</option>
                                <option value="under_investigation">Under Investigation</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php renderAdminFooter(); ?>
