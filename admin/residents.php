<?php
require_once '../config.php';
requireLogin();

require_once '../includes/admin_header.php';

$page_title = 'Residents';

$residents = [];
$residentError = '';

try {
    $db = new Database();
    $conn = $db->conn;

    $residents = [];
    $fallbackQueryUsed = false;

    $primarySql = "SELECT id, first_name, middle_name, last_name, suffix, gender, birth_date, address, residency_status, active_status, contact_number, created_at FROM residents ORDER BY last_name ASC, first_name ASC";

    try {
        $stmt = $conn->query($primarySql);
    } catch (PDOException $inner) {
        $fallbackQueryUsed = true;
        $fallbackSql = "SELECT id, first_name, middle_name, last_name, suffix, address, contact_number, created_at FROM residents ORDER BY last_name ASC, first_name ASC";
        $stmt = $conn->query($fallbackSql);
    }

    if (isset($stmt)) {
        $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($fallbackQueryUsed && !empty($residents)) {
            foreach ($residents as &$resident) {
                if (!isset($resident['active_status'])) {
                    $resident['active_status'] = 'Active';
                }
                if (!isset($resident['residency_status'])) {
                    $resident['residency_status'] = 'Permanent';
                }
            }
            unset($resident);
        }
    }
} catch (PDOException $e) {
    $residentError = 'Unable to load residents at the moment. Please try again later.';
}
?>
<?php
renderAdminHeader($page_title);
renderAdminPageHeader('Residents', 'Browse residents, view profiles, and generate documents.');
?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div class="flex-grow-1">
                <div class="input-group shadow-sm resident-search-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="residentSearch" class="form-control border-start-0" placeholder="Search name, address, or status...">
                </div>
            </div>
            <div class="text-nowrap">
                <a href="<?php echo BASE_URL; ?>admin/add_resident.php" class="btn btn-primary me-2">
                    <i class="fas fa-user-plus"></i> Add Resident
                </a>
                <a href="<?php echo BASE_URL; ?>admin/import_residents.php" class="btn btn-success">
                    <i class="fas fa-file-import"></i> Import CSV
                </a>
            </div>
        </div>

        <div class="form-card">
            <div class="card-body p-0">
                <?php if ($residentError): ?>
                    <div class="p-4 text-danger">
                        <i class="fas fa-triangle-exclamation me-2"></i><?php echo htmlspecialchars($residentError); ?>
                    </div>
                <?php elseif (empty($residents)): ?>
                    <div class="p-4 text-muted">
                        <i class="fas fa-users-slash me-2"></i>No residents found. Add a new resident or import from CSV.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover resident-table align-middle mb-0" id="residentTable">
                            <thead>
                                <tr>
                                    <th scope="col">Resident</th>
                                    <th scope="col">Address</th>
                                    <th scope="col" class="text-center">Status</th>
                                    <th scope="col" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($residents as $resident):
                                    $fullNameParts = array_filter([
                                        $resident['first_name'] ?? '',
                                        $resident['middle_name'] ?? '',
                                        $resident['last_name'] ?? '',
                                        $resident['suffix'] ?? ''
                                    ]);
                                    $fullName = trim(implode(' ', $fullNameParts));
                                    $displayAddress = $resident['address'] ?? 'No address on file';
                                    $residencyStatus = $resident['residency_status'] ?? 'Permanent';
                                    $activeStatus = $resident['active_status'] ?? 'Active';
                                    $statusBadgeClass = ($activeStatus === 'Inactive') ? 'bg-secondary' : 'bg-success';
                                ?>
                                <tr class="resident-row" data-resident-id="<?php echo (int)$resident['id']; ?>"
                                    data-resident-name="<?php echo htmlspecialchars($fullName); ?>"
                                    data-resident-address="<?php echo htmlspecialchars($displayAddress); ?>"
                                    data-resident-status="<?php echo htmlspecialchars($residencyStatus); ?>"
                                    data-resident-mobile="<?php echo htmlspecialchars($resident['contact_number'] ?? ''); ?>">
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-circle">
                                                <?php echo strtoupper(substr($resident['first_name'] ?? '?', 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="resident-name fw-semibold text-uppercase"><?php echo htmlspecialchars($fullName); ?></div>
                                                <div class="text-muted small">Registered <?php echo isset($resident['created_at']) ? date('M d, Y', strtotime($resident['created_at'])) : 'N/A'; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="text-muted small"><?php echo htmlspecialchars($displayAddress); ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?php echo $statusBadgeClass; ?>"><?php echo htmlspecialchars($activeStatus); ?></span>
                                        <div class="small text-muted mt-1"><?php echo htmlspecialchars($residencyStatus); ?></div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-primary btn-sm resident-actions" data-resident-id="<?php echo (int)$resident['id']; ?>">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Resident Actions Modal -->
        <div class="modal fade" id="residentActionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Resident Options</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="resident-summary mb-3">
                            <h6 class="mb-1" id="modalResidentName"></h6>
                            <p class="text-muted small mb-0" id="modalResidentAddress"></p>
                        </div>
                        <div class="list-group resident-action-list">
                            <button type="button" class="list-group-item list-group-item-action" id="actionViewInfo">
                                <i class="fas fa-user me-2"></i> View Information
                            </button>
                            <button type="button" class="list-group-item list-group-item-action" id="actionGenerateDoc">
                                <i class="fas fa-file-alt me-2"></i> Generate Document
                            </button>
                            <a href="#" class="list-group-item list-group-item-action" id="actionEditRecord">
                                <i class="fas fa-pen me-2"></i> Edit Record
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Generation Modal -->
        <div class="modal fade" id="documentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Generate Document</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <h6 class="mb-1" id="docResidentName"></h6>
                            <p class="text-muted small mb-0" id="docResidentAddress"></p>
                        </div>
                        <form method="POST" action="<?php echo BASE_URL; ?>admin/generate_document.php" target="_blank" id="generateDocumentForm">
                            <input type="hidden" name="resident_id" id="docResidentId">
                            <input type="hidden" name="document_type" id="docType">
                            <div class="document-type-grid mb-3">
                                <button type="button" class="doc-type-button" data-type="clearance">
                                    <i class="fas fa-file-signature"></i>
                                    <span>Barangay Clearance</span>
                                </button>
                        
                                <button type="button" class="doc-type-button" data-type="residency">
                                    <i class="fas fa-house-user"></i>
                                    <span>Certificate of Residency</span>
                                </button>

                                <button type="button" class="doc-type-button" data-type="indigency">
                                    <i class="fas fa-hands-helping"></i>
                                    <span>Certificate of Indigency</span>
                                </button>
                            </div>
                            <div class="invalid-feedback d-block" id="docTypeFeedback" style="display: none;">Select a document type to continue.</div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="small text-muted" id="docTypeSelection"></div>
                                <div>
                                    <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-print me-1"></i> Generate & Print
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

<?php renderAdminFooter(); ?>

<script>
(function() {
    const residents = <?php echo json_encode(array_map(function($resident) {
        $fullNameParts = array_filter([
            $resident['first_name'] ?? '',
            $resident['middle_name'] ?? '',
            $resident['last_name'] ?? '',
            $resident['suffix'] ?? ''
        ]);
        return [
            'id' => (int)$resident['id'],
            'name' => trim(implode(' ', $fullNameParts)),
            'address' => $resident['address'] ?? '',
            'status' => $resident['residency_status'] ?? 'Permanent',
            'active' => $resident['active_status'] ?? 'Active',
            'mobile' => $resident['contact_number'] ?? ''
        ];
    }, $residents)); ?>;

    let selectedResidentId = null;
    const actionModalEl = document.getElementById('residentActionModal');
    const actionModal = actionModalEl ? new bootstrap.Modal(actionModalEl) : null;
    const docModalEl = document.getElementById('documentModal');
    const docModal = docModalEl ? new bootstrap.Modal(docModalEl) : null;

    const residentNameEl = document.getElementById('modalResidentName');
    const residentAddressEl = document.getElementById('modalResidentAddress');
    const actionViewInfoBtn = document.getElementById('actionViewInfo');
    const actionGenerateDocBtn = document.getElementById('actionGenerateDoc');
    const actionEditRecordLink = document.getElementById('actionEditRecord');

    const docResidentName = document.getElementById('docResidentName');
    const docResidentAddress = document.getElementById('docResidentAddress');
    const docResidentIdInput = document.getElementById('docResidentId');
    const docTypeInput = document.getElementById('docType');
    const docTypeButtons = document.querySelectorAll('.doc-type-button');
    const docTypeFeedback = document.getElementById('docTypeFeedback');
    const docTypeSelection = document.getElementById('docTypeSelection');

    const table = document.getElementById('residentTable');
    const searchInput = document.getElementById('residentSearch');

    function populateActionModal(residentId, name, address) {
        selectedResidentId = residentId;
        if (residentNameEl) residentNameEl.textContent = name;
        if (residentAddressEl) residentAddressEl.textContent = address || 'No address on file';
        if (actionEditRecordLink) {
            actionEditRecordLink.href = '<?php echo BASE_URL; ?>admin/add_resident.php?resident_id=' + residentId;
        }
    }

    function populateDocumentModal(residentId, name, address) {
        if (docResidentName) docResidentName.textContent = name;
        if (docResidentAddress) docResidentAddress.textContent = address || 'No address on file';
        if (docResidentIdInput) docResidentIdInput.value = residentId;
        docTypeInput.value = '';
        docTypeSelection.textContent = '';
        docTypeButtons.forEach(btn => btn.classList.remove('active'));
        docTypeFeedback.style.display = 'none';
    }

    function getResidentById(id) {
        return residents.find(resident => resident.id === id) || null;
    }

    if (table) {
        table.querySelectorAll('.resident-row').forEach(row => {
            row.addEventListener('click', function(event) {
                if (event.target.closest('.resident-actions')) {
                    return;
                }
                const residentId = parseInt(this.dataset.residentId, 10);
                const name = this.dataset.residentName;
                const address = this.dataset.residentAddress;
                populateActionModal(residentId, name, address);
                if (actionModal) actionModal.show();
            });
        });
    }

    document.querySelectorAll('.resident-actions').forEach(button => {
        button.addEventListener('click', function(event) {
            event.stopPropagation();
            const row = this.closest('tr');
            if (!row) return;
            const residentId = parseInt(row.dataset.residentId, 10);
            populateActionModal(residentId, row.dataset.residentName, row.dataset.residentAddress);
            if (actionModal) actionModal.show();
        });
    });

    if (actionViewInfoBtn) {
        actionViewInfoBtn.addEventListener('click', function() {
            if (!selectedResidentId) return;
            window.location.href = '<?php echo BASE_URL; ?>admin/resident_profile.php?id=' + selectedResidentId;
        });
    }

    if (actionGenerateDocBtn) {
        actionGenerateDocBtn.addEventListener('click', function() {
            if (!selectedResidentId) return;
            const resident = getResidentById(selectedResidentId);
            if (resident) {
                populateDocumentModal(resident.id, resident.name, resident.address);
                if (actionModal) actionModal.hide();
                if (docModal) docModal.show();
            }
        });
    }

    docTypeButtons.forEach(button => {
        button.addEventListener('click', function() {
            docTypeButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            docTypeInput.value = this.dataset.type;
            docTypeFeedback.style.display = 'none';
            const labelMap = {
                'clearance': 'Barangay Clearance',
                'residency': 'Certificate of Residency',
                'indigency': 'Certificate of Indigency'
            };
            docTypeSelection.textContent = labelMap[this.dataset.type] || '';
        });
    });

    const generateForm = document.getElementById('generateDocumentForm');
    if (generateForm) {
        generateForm.addEventListener('submit', function(event) {
            if (!docTypeInput.value) {
                event.preventDefault();
                docTypeFeedback.style.display = 'block';
                return;
            }
        });
    }

    if (searchInput && table) {
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }
})();
</script>
