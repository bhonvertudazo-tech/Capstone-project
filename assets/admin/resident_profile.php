<?php
require_once '../config.php';
requireLogin();
require_once '../includes/admin_header.php';

$page_title = 'Resident Profile';

$residentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$resident = null;
$documents = [];
$error = '';

if ($residentId <= 0) {
    $error = 'Resident not found or invalid identifier provided.';
} else {
    try {
        $db = new Database();
        $conn = $db->conn;

        $stmt = $conn->prepare("SELECT * FROM residents WHERE id = ? LIMIT 1");
        $stmt->execute([$residentId]);
        $resident = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resident) {
            $error = 'Resident record not found.';
        } else {
            $docTableSql = "CREATE TABLE IF NOT EXISTS issued_documents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                resident_id INT NOT NULL,
                document_type VARCHAR(50) NOT NULL,
                purpose TEXT,
                issued_by INT NOT NULL,
                issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                reference_code VARCHAR(50),
                FOREIGN KEY (resident_id) REFERENCES residents(id),
                FOREIGN KEY (issued_by) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($docTableSql);

            $docStmt = $conn->prepare("SELECT id, document_type, purpose, issued_at, reference_code, issued_by FROM issued_documents WHERE resident_id = ? ORDER BY issued_at DESC");
            $docStmt->execute([$residentId]);
            $documents = $docStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $error = 'Error loading resident data: ' . $e->getMessage();
    }
}

renderAdminHeader($page_title);
renderAdminPageHeader('Resident Profile', 'Review resident details and document history.');
?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?php echo BASE_URL; ?>admin/residents.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Residents
            </a>
            <?php if (!$error && $resident): ?>
                <div class="d-flex gap-2">
                    <a href="<?php echo BASE_URL; ?>admin/add_resident.php?resident_id=<?php echo (int)$residentId; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-pen me-1"></i> Edit Resident
                    </a>
                    <button type="button" class="btn btn-primary" id="profileGenerateDocBtn">
                        <i class="fas fa-file-alt me-1"></i> Generate Document
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-circle-exclamation me-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php elseif ($resident): ?>
            <?php
                $fullNameParts = array_filter([
                    $resident['first_name'] ?? '',
                    $resident['middle_name'] ?? '',
                    $resident['last_name'] ?? '',
                    $resident['suffix'] ?? ''
                ]);
                $fullName = trim(implode(' ', $fullNameParts));
                $birthDate = $resident['birth_date'] ?? null;
                $age = null;
                if ($birthDate) {
                    try {
                        $birthObj = new DateTime($birthDate);
                        $age = $birthObj->diff(new DateTime())->y;
                    } catch (Exception $e) {
                        $age = null;
                    }
                }
                $contact = $resident['contact_number'] ?? '';
                $address = $resident['address'] ?? 'No address on file';
                $residencyStatus = $resident['residency_status'] ?? 'Permanent';
                $activeStatus = $resident['active_status'] ?? 'Active';
                $createdAt = $resident['created_at'] ?? null;
            ?>

            <div class="form-card resident-profile-card">
                <div class="card-body">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-8 d-flex align-items-center gap-3">
                            <?php if (!empty($resident['photo_path'])): ?>
                                <div class="resident-photo-avatar">
                                    <img src="<?php echo BASE_URL . htmlspecialchars($resident['photo_path']); ?>" alt="Resident Photo" class="img-fluid rounded">
                                </div>
                            <?php else: ?>
                                <div class="avatar-circle avatar-lg">
                                    <?php echo strtoupper(substr($resident['first_name'] ?? '?', 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h3 class="resident-profile-name mb-1"><?php echo htmlspecialchars($fullName); ?></h3>
                                <div class="d-flex flex-wrap gap-3">
                                    <span class="badge <?php echo ($activeStatus === 'Inactive') ? 'bg-secondary' : 'bg-success'; ?>"><?php echo htmlspecialchars($activeStatus); ?></span>
                                    <span class="badge bg-info text-dark"><?php echo htmlspecialchars($residencyStatus); ?></span>
                                    <?php if ($createdAt): ?>
                                        <span class="text-muted small">Added <?php echo date('M d, Y', strtotime($createdAt)); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="profile-meta">
                                <div>
                                    <span class="meta-label">Contact</span>
                                    <span class="meta-value"><?php echo $contact ? htmlspecialchars($contact) : 'Not provided'; ?></span>
                                </div>
                                <div>
                                    <span class="meta-label">Birth Date</span>
                                    <span class="meta-value"><?php echo $birthDate ? date('F d, Y', strtotime($birthDate)) : 'Not provided'; ?></span>
                                </div>
                                <div>
                                    <span class="meta-label">Age</span>
                                    <span class="meta-value"><?php echo $age !== null ? $age . ' yrs' : 'Unknown'; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-address-card me-2"></i>Resident Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <dl class="profile-field">
                                <dt>Gender</dt>
                                <dd><?php echo htmlspecialchars($resident['gender'] ?? 'Not specified'); ?></dd>
                            </dl>
                            <dl class="profile-field">
                                <dt>Civil Status</dt>
                                <dd><?php echo htmlspecialchars($resident['civil_status'] ?? 'Not specified'); ?></dd>
                            </dl>
                            <dl class="profile-field">
                                <dt>Nationality</dt>
                                <dd><?php echo htmlspecialchars($resident['nationality'] ?? 'Filipino'); ?></dd>
                            </dl>
                            <dl class="profile-field">
                                <dt>Contact Number</dt>
                                <dd><?php echo $contact ? htmlspecialchars($contact) : 'Not provided'; ?></dd>
                            </dl>
                        </div>
                        <div class="col-lg-6">
                            <dl class="profile-field">
                                <dt>Quick Address</dt>
                                <dd><?php echo htmlspecialchars($address); ?></dd>
                            </dl>
                            <dl class="profile-field">
                                <dt>Household Members</dt>
                                <dd><?php echo htmlspecialchars($resident['household_members_count'] ?? 'Not specified'); ?></dd>
                            </dl>
                            <dl class="profile-field">
                                <dt>Occupation</dt>
                                <dd><?php echo htmlspecialchars($resident['occupation'] ?? 'Not specified'); ?></dd>
                            </dl>
                            <dl class="profile-field">
                                <dt>Voter Status</dt>
                                <dd><?php echo htmlspecialchars($resident['voter_status'] ?? 'unregistered'); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-clock-rotate-left me-2"></i>Document History</h5>
                    <span class="badge bg-primary-subtle text-primary"><?php echo count($documents); ?> issued</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($documents)): ?>
                        <div class="p-4 text-muted text-center">
                            <i class="fas fa-file-circle-question me-2"></i>No documents have been generated for this resident yet.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Document</th>
                                        <th scope="col">Purpose</th>
                                        <th scope="col">Issued</th>
                                        <th scope="col">Reference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documents as $doc): ?>
                                        <tr>
                                            <td class="text-capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $doc['document_type'])); ?></td>
                                            <td><?php echo isset($doc['purpose']) && $doc['purpose'] !== '' ? htmlspecialchars($doc['purpose']) : '—'; ?></td>
                                            <td><?php echo date('M d, Y h:i A', strtotime($doc['issued_at'])); ?></td>
                                            <td><?php echo $doc['reference_code'] ? htmlspecialchars($doc['reference_code']) : '—'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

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
                            <input type="hidden" name="resident_id" id="docResidentId" value="<?php echo (int)$residentId; ?>">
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
                            <div class="invalid-feedback" id="docTypeFeedback" style="display: none;">Select a document type to continue.</div>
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

<?php if (!$error && $resident): ?>
<script>
(function() {
    const docModalEl = document.getElementById('documentModal');
    const docModal = docModalEl ? new bootstrap.Modal(docModalEl) : null;
    const generateBtn = document.getElementById('profileGenerateDocBtn');

    const docResidentName = document.getElementById('docResidentName');
    const docResidentAddress = document.getElementById('docResidentAddress');
    const docTypeButtons = document.querySelectorAll('.doc-type-button');
    const docTypeInput = document.getElementById('docType');
    const docTypeFeedback = document.getElementById('docTypeFeedback');
    const docTypeSelection = document.getElementById('docTypeSelection');

    if (docResidentName) docResidentName.textContent = <?php echo json_encode($fullName); ?>;
    if (docResidentAddress) docResidentAddress.textContent = <?php echo json_encode($address); ?>;

    if (generateBtn && docModal) {
        generateBtn.addEventListener('click', function() {
            docTypeInput.value = '';
            docTypeSelection.textContent = '';
            docTypeFeedback.style.display = 'none';
            docTypeButtons.forEach(btn => btn.classList.remove('active'));
            docModal.show();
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
})();
</script>
<?php endif; ?>
