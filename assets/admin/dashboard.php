<?php
require_once '../config.php';
requireLogin();
require_once '../includes/admin_header.php';

$pageTitle = 'Dashboard';
$pageDescription = "Welcome back! Here's what's happening today.";

$recentResidents = [];
try {
    $db = new Database();
    $stmt = $db->conn->query(
        'SELECT id, first_name, last_name, created_at FROM residents ORDER BY created_at DESC, id DESC LIMIT 5'
    );
    if ($stmt !== false) {
        $recentResidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $exception) {
    error_log('Failed to load recent residents: ' . $exception->getMessage());
}

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageTitle, $pageDescription);
?>

        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <h5>Total Residents</h5>
                    <h2 id="totalResidents">-</h2>
                    <span class="stat-meta"><i class="fas fa-users me-1"></i>Across all households</span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <h5>Pending Requests</h5>
                    <h2 id="pendingRequests">-</h2>
                    <span class="stat-meta"><i class="fas fa-clock me-1"></i>Awaiting approval</span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <h5>Approved Today</h5>
                    <h2 id="approvedToday">-</h2>
                    <span class="stat-meta"><i class="fas fa-check-circle me-1"></i>Documents processed</span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <h5>New This Month</h5>
                    <h2 id="newThisMonth">-</h2>
                    <span class="stat-meta"><i class="fas fa-chart-line me-1"></i>Recent registrations</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mb-2">
            <div class="section-title">Quick Actions</div>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <a href="<?= htmlspecialchars(BASE_URL); ?>admin/add_resident.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <i class="fas fa-user-plus"></i>
                        <div>
                            <h5>Add Resident</h5>
                            <p>Register a new individual profile</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= htmlspecialchars(BASE_URL); ?>admin/import_residents.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <i class="fas fa-file-import"></i>
                        <div>
                            <h5>Import Residents</h5>
                            <p>Bulk upload via CSV template</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= htmlspecialchars(BASE_URL); ?>admin/documents.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <i class="fas fa-file-alt"></i>
                        <div>
                            <h5>Manage Documents</h5>
                            <p>Approve and release certificates</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="form-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Recent Residents</h5>
                            <a href="<?= htmlspecialchars(BASE_URL); ?>admin/residents.php" class="small text-decoration-none">View all</a>
                        </div>

                        <div class="search-container" style="border-style: dashed;">
                            <div class="input-group" style="max-width: 100%;">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" id="globalSearch" placeholder="Search residents by name or ID">
                            </div>
                        </div>

                        <?php if (!empty($recentResidents)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentResidents as $resident): ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <div class="fw-semibold">
                                                    <?= htmlspecialchars(trim(($resident['first_name'] ?? '') . ' ' . ($resident['last_name'] ?? ''))); ?>
                                                </div>
                                                <div class="text-muted small">Resident ID #<?= isset($resident['id']) ? (int) $resident['id'] : '—'; ?></div>
                                            </div>
                                            <div class="text-muted small text-end">
                                                <?= !empty($resident['created_at']) ? date('M d, Y', strtotime($resident['created_at'])) : '—'; ?>
                                                <div>Registered</div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">No residents yet. Add your first resident to get started.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="form-card">
                    <div class="card-body">
                        <h5 class="mb-3">System Overview</h5>
                        <div class="text-muted small mb-2">Signed in as</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin User'); ?></div>
                        <div class="text-muted small"><?php echo ucfirst(htmlspecialchars($_SESSION['user_role'] ?? 'Admin')); ?></div>
                        <hr>
                        <div class="text-muted small">For system settings and details, go to <a class="text-decoration-none" href="<?= htmlspecialchars(BASE_URL); ?>admin/settings.php">Settings</a>.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const statsEndpoint = <?= json_encode(BASE_URL . 'admin/get_stats.php'); ?>;
        fetch(statsEndpoint)
            .then(response => response.json())
            .then(data => {
                document.getElementById('totalResidents').textContent = data.totalResidents || '0';
                document.getElementById('pendingRequests').textContent = data.pendingRequests || '0';
                document.getElementById('approvedToday').textContent = data.approvedToday || '0';
                document.getElementById('newThisMonth').textContent = data.newThisMonth || '0';
            })
            .catch(error => {
                console.error('Error loading stats:', error);
                document.getElementById('totalResidents').textContent = 'Error';
                document.getElementById('pendingRequests').textContent = 'Error';
                document.getElementById('approvedToday').textContent = 'Error';
                document.getElementById('newThisMonth').textContent = 'Error';
            });
    });
    </script>

<?php renderAdminFooter(); ?>
