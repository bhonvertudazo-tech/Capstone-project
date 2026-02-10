<?php
require_once '../config.php';
requireLogin();

require_once '../includes/admin_header.php';

$pageTitle = 'Settings';
$pageDescription = 'Configure barangay profile, documents, users, and automation rules.';

$logoCandidates = [
    __DIR__ . '/../assets/barangay-logo.png' => BASE_URL . 'assets/barangay-logo.png',
    __DIR__ . '/../assets/img/barangay-logo.png' => BASE_URL . 'assets/img/barangay-logo.png',
];
$sealCandidates = [
    __DIR__ . '/../assets/barangay-seal.png' => BASE_URL . 'assets/barangay-seal.png',
    __DIR__ . '/../assets/img/barangay-seal.png' => BASE_URL . 'assets/img/barangay-seal.png',
];

$existingLogoUrl = findExistingAssetUrl($logoCandidates);
$existingSealUrl = findExistingAssetUrl($sealCandidates);

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageTitle, $pageDescription);
?>

        <div class="settings-layout">
            <aside class="settings-nav">
                <button type="button" class="nav-button active" data-target="barangay-profile">
                    <i class="fas fa-landmark"></i>
                    Barangay Profile
                </button>
                <button type="button" class="nav-button" data-target="officials-signatories">
                    <i class="fas fa-user-shield"></i>
                    Officials &amp; Signatories
                </button>
                <button type="button" class="nav-button" data-target="document-templates">
                    <i class="fas fa-file-alt"></i>
                    Document Templates
                </button>
                <button type="button" class="nav-button" data-target="document-style">
                    <i class="fas fa-palette"></i>
                    Document Style
                </button>
                <button type="button" class="nav-button" data-target="user-management">
                    <i class="fas fa-users-cog"></i>
                    User Management
                </button>
                <button type="button" class="nav-button" data-target="rules-validity">
                    <i class="fas fa-sliders-h"></i>
                    Rules &amp; Validity
                </button>
                <button type="button" class="nav-button" data-target="audit-logs">
                    <i class="fas fa-clipboard-list"></i>
                    Audit Logs
                </button>
                <button type="button" class="nav-button" data-target="backup-data">
                    <i class="fas fa-database"></i>
                    Backup &amp; Data
                </button>
            </aside>

            <div class="settings-panels">
                <section id="barangay-profile" class="settings-panel active">
                    <div class="form-card">
                        <div class="card-header">
                            <h5 class="mb-0">Barangay Profile</h5>
                            <span class="text-muted small">Displayed across certificates, headers, and reports.</span>
                        </div>
                        <div class="card-body">
                            <form class="settings-form" method="post" action="#" enctype="multipart/form-data" novalidate>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Barangay Name *</label>
                                        <input type="text" class="form-control" placeholder="e.g., Barangay San Isidro">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Municipality *</label>
                                        <input type="text" class="form-control" placeholder="e.g., Municipality of San Mateo">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Province *</label>
                                        <input type="text" class="form-control" placeholder="e.g., Province of Rizal">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Contact Number</label>
                                        <input type="text" class="form-control" placeholder="e.g., (02) 1234 567">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" placeholder="e.g., barangay@example.ph">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Barangay Address *</label>
                                        <textarea class="form-control" rows="3" placeholder="Complete barangay hall address"></textarea>
                                    </div>
                                </div>
                                <div class="row g-4 mt-1">
                                    <div class="col-md-6">
                                        <div class="upload-tile">
                                            <div class="upload-preview<?php echo $existingLogoUrl ? '' : ' placeholder'; ?>">
                                                <?php if ($existingLogoUrl): ?>
                                                    <img src="<?php echo htmlspecialchars($existingLogoUrl); ?>" alt="Barangay Logo">
                                                <?php else: ?>
                                                    <i class="fas fa-image"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <label class="form-label mb-1">Barangay Logo</label>
                                                <input type="file" class="form-control" accept="image/png,image/jpeg,image/svg+xml">
                                                <small class="text-muted">PNG/SVG, max 5MB</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="upload-tile">
                                            <div class="upload-preview<?php echo $existingSealUrl ? '' : ' placeholder'; ?>">
                                                <?php if ($existingSealUrl): ?>
                                                    <img src="<?php echo htmlspecialchars($existingSealUrl); ?>" alt="Barangay Seal">
                                                <?php else: ?>
                                                    <i class="fas fa-certificate"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <label class="form-label mb-1">Barangay Seal</label>
                                                <input type="file" class="form-control" accept="image/png,image/jpeg,image/svg+xml">
                                                <small class="text-muted">Transparent background preferred</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 d-flex justify-content-end gap-2">
                                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i> Save Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>

                <section id="officials-signatories" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">Officials &amp; Signatories</h5>
                                <span class="text-muted small">Controls printed signatures and term information.</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary">
                                <i class="fas fa-user-plus me-1"></i> Add Official
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-3">
                                    <thead>
                                        <tr>
                                            <th>Position</th>
                                            <th>Name</th>
                                            <th>Term</th>
                                            <th>Signatory</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Barangay Captain</td>
                                            <td>—</td>
                                            <td><span class="text-muted small">Term not set</span></td>
                                            <td><span class="badge bg-secondary">Inactive</span></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-link btn-sm">Configure</button>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Barangay Secretary</td>
                                            <td>—</td>
                                            <td><span class="text-muted small">Term not set</span></td>
                                            <td><span class="badge bg-secondary">Inactive</span></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-link btn-sm">Configure</button>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Treasurer</td>
                                            <td>—</td>
                                            <td><span class="text-muted small">Term not set</span></td>
                                            <td><span class="badge bg-secondary">Inactive</span></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-link btn-sm">Configure</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p class="text-muted small mb-0">Assign active signatories so their names and signatures appear on generated documents.</p>
                        </div>
                    </div>
                </section>

                <section id="document-templates" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">Document Templates</h5>
                                <span class="text-muted small">Manage wording, placeholders, and validity per template.</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus me-1"></i> New Template
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="template-layout">
                                <div class="template-list">
                                    <div class="template-item active">
                                        <div class="template-title">Barangay Clearance</div>
                                        <span class="badge bg-success">Active</span>
                                        <small class="text-muted d-block">Validity: 90 days</small>
                                    </div>
                                    <div class="template-item">
                                        <div class="template-title">Certificate of Residency</div>
                                        <span class="badge bg-success">Active</span>
                                        <small class="text-muted d-block">Validity: 365 days</small>
                                    </div>
                                    <div class="template-item">
                                        <div class="template-title">Certificate of Indigency</div>
                                        <span class="badge bg-secondary">Inactive</span>
                                        <small class="text-muted d-block">Validity: 180 days</small>
                                    </div>
                                </div>
                                <div class="template-editor">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="mb-0">Template Preview</h6>
                                            <small class="text-muted">Use placeholders like <code>{{resident_name}}</code> or <code>{{address}}</code>.</small>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <select class="form-select form-select-sm" aria-label="Document style">
                                                <option selected>Default Style</option>
                                                <option>Formal Serif</option>
                                                <option>Modern Minimal</option>
                                            </select>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch" id="templateActive" checked>
                                                <label class="form-check-label" for="templateActive">Active</label>
                                            </div>
                                        </div>
                                    </div>
                                    <textarea class="form-control" rows="12" placeholder="Editable template body with merge fields"></textarea>
                                    <div class="row g-3 mt-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Template Name</label>
                                            <input type="text" class="form-control" value="Barangay Clearance">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Template Key</label>
                                            <input type="text" class="form-control" value="clearance" disabled>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Validity (Days)</label>
                                            <input type="number" class="form-control" min="0" value="90">
                                        </div>
                                    </div>
                                    <div class="mt-4 d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-outline-secondary">Discard</button>
                                        <button type="button" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i> Save Template
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="document-style" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header">
                            <h5 class="mb-0">Document Style &amp; Theme</h5>
                            <span class="text-muted small">Unified visual identity across generated certificates.</span>
                        </div>
                        <div class="card-body">
                            <form class="settings-form" method="post" action="#" novalidate>
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Header Color</label>
                                        <input type="color" class="form-control form-control-color" value="#264653" title="Choose header color">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Border Color</label>
                                        <input type="color" class="form-control form-control-color" value="#2a9d8f" title="Choose border color">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Text Color</label>
                                        <input type="color" class="form-control form-control-color" value="#1d1d1d" title="Choose text color">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Font Style</label>
                                        <select class="form-select">
                                            <option value="ibm-plex" selected>IBM Plex Sans (System Default)</option>
                                            <option value="playfair">Playfair Display</option>
                                            <option value="pt-serif">PT Serif</option>
                                            <option value="roboto">Roboto</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Logo Position</label>
                                        <div class="btn-group" role="group">
                                            <input type="radio" class="btn-check" name="logoPosition" id="logoLeft" autocomplete="off" checked>
                                            <label class="btn btn-outline-secondary" for="logoLeft">Left</label>
                                            <input type="radio" class="btn-check" name="logoPosition" id="logoCenter" autocomplete="off">
                                            <label class="btn btn-outline-secondary" for="logoCenter">Center</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="style-preview mt-4">
                                    <div class="preview-header"></div>
                                    <div class="preview-body">
                                        <h6 class="mb-1">Barangay Clearance</h6>
                                        <p class="mb-0 text-muted">Preview how your chosen palette and fonts will appear on generated documents.</p>
                                    </div>
                                </div>
                                <div class="mt-4 d-flex justify-content-end gap-2">
                                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i> Save Style
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>

                <section id="user-management" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">User Management</h5>
                                <span class="text-muted small">Control who can access, edit, and generate documents.</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary">
                                <i class="fas fa-user-plus me-1"></i> Add User
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>Full Name</th>
                                            <th>Username</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Last Active</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>—</td>
                                            <td>—</td>
                                            <td><span class="badge bg-secondary">Unassigned</span></td>
                                            <td><span class="badge bg-secondary">Inactive</span></td>
                                            <td><span class="text-muted small">—</span></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-link btn-sm">Manage</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="row g-3 mt-3">
                                <div class="col-md-4">
                                    <label class="form-label">Default Role for New Users</label>
                                    <select class="form-select">
                                        <option value="staff">Staff</option>
                                        <option value="secretary" selected>Secretary</option>
                                        <option value="admin">Administrator</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Require Two-Step Approval</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="twoStepRequired">
                                        <label class="form-check-label" for="twoStepRequired">Apply to document release</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="rules-validity" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header">
                            <h5 class="mb-0">Clearance &amp; Certificate Rules</h5>
                            <span class="text-muted small">Automate validity periods, reference numbers, and issuance requirements.</span>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <div class="col-lg-4">
                                    <div class="rules-card">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="mb-0">Barangay Clearance</h6>
                                            <span class="badge bg-success">Active</span>
                                        </div>
                                        <label class="form-label">Validity (Months)</label>
                                        <input type="number" class="form-control mb-2" min="0" value="3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="clearancePurpose" checked>
                                            <label class="form-check-label" for="clearancePurpose">Require purpose</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="clearanceReissue" checked>
                                            <label class="form-check-label" for="clearanceReissue">Allow re-issue</label>
                                        </div>
                                        <label class="form-label">Reference Prefix</label>
                                        <input type="text" class="form-control mb-2" placeholder="e.g., BGC-">
                                        <label class="form-label">Next Sequence</label>
                                        <input type="number" class="form-control" min="1" value="1001">
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="rules-card">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="mb-0">Certificate of Residency</h6>
                                            <span class="badge bg-success">Active</span>
                                        </div>
                                        <label class="form-label">Validity (Months)</label>
                                        <input type="number" class="form-control mb-2" min="0" value="6">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="residencyPurpose" checked>
                                            <label class="form-check-label" for="residencyPurpose">Require purpose</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="residencyReissue">
                                            <label class="form-check-label" for="residencyReissue">Allow re-issue</label>
                                        </div>
                                        <label class="form-label">Reference Prefix</label>
                                        <input type="text" class="form-control mb-2" placeholder="e.g., RES-">
                                        <label class="form-label">Next Sequence</label>
                                        <input type="number" class="form-control" min="1" value="501">
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="rules-card">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="mb-0">Certificate of Indigency</h6>
                                            <span class="badge bg-secondary">Inactive</span>
                                        </div>
                                        <label class="form-label">Validity (Months)</label>
                                        <input type="number" class="form-control mb-2" min="0" value="6">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="indigencyPurpose" checked>
                                            <label class="form-check-label" for="indigencyPurpose">Require purpose</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="indigencyReissue" checked>
                                            <label class="form-check-label" for="indigencyReissue">Allow re-issue</label>
                                        </div>
                                        <label class="form-label">Reference Prefix</label>
                                        <input type="text" class="form-control mb-2" placeholder="e.g., IND-">
                                        <label class="form-label">Next Sequence</label>
                                        <input type="number" class="form-control" min="1" value="250">
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-outline-secondary">Discard</button>
                                <button type="button" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Save Rules
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="audit-logs" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header">
                            <h5 class="mb-0">Audit Logs</h5>
                            <span class="text-muted small">Monitor every generated document for accountability.</span>
                        </div>
                        <div class="card-body">
                            <div class="row g-3 mb-3">
                                <div class="col-md-3">
                                    <label class="form-label">User</label>
                                    <select class="form-select">
                                        <option value="all">All Users</option>
                                        <option value="admin">Administrator</option>
                                        <option value="secretary">Secretary</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Document Type</label>
                                    <select class="form-select">
                                        <option value="all" selected>All Types</option>
                                        <option value="clearance">Barangay Clearance</option>
                                        <option value="residency">Certificate of Residency</option>
                                        <option value="indigency">Certificate of Indigency</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control">
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>Date &amp; Time</th>
                                            <th>User</th>
                                            <th>Action</th>
                                            <th>Resident</th>
                                            <th>Document</th>
                                            <th>Reference #</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><span class="text-muted small">No logs recorded yet</span></td>
                                            <td>—</td>
                                            <td>—</td>
                                            <td>—</td>
                                            <td>—</td>
                                            <td>—</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="backup-data" class="settings-panel">
                    <div class="form-card">
                        <div class="card-header">
                            <h5 class="mb-0">Backup &amp; Data Management</h5>
                            <span class="text-muted small">Protect records with backups and exports.</span>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-lg-4">
                                    <div class="data-card">
                                        <div class="icon-wrapper bg-primary-subtle text-primary"><i class="fas fa-database"></i></div>
                                        <h6>Database Backup</h6>
                                        <p class="text-muted small mb-3">Download a full backup of barangay records.</p>
                                        <button type="button" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-download me-1"></i> Backup Now
                                        </button>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="data-card">
                                        <div class="icon-wrapper bg-warning-subtle text-warning"><i class="fas fa-upload"></i></div>
                                        <h6>Restore Data</h6>
                                        <p class="text-muted small mb-3">Upload a previous backup. Requires admin approval.</p>
                                        <button type="button" class="btn btn-outline-warning btn-sm">
                                            <i class="fas fa-undo me-1"></i> Restore Backup
                                        </button>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="data-card">
                                        <div class="icon-wrapper bg-success-subtle text-success"><i class="fas fa-file-export"></i></div>
                                        <h6>Export Reports</h6>
                                        <p class="text-muted small mb-3">Generate PDF or Excel summaries for presentation.</p>
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="button" class="btn btn-outline-success btn-sm">Export PDF</button>
                                            <button type="button" class="btn btn-outline-success btn-sm">Export Excel</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

<?php renderAdminFooter(); ?>

<script>
(function() {
    const navButtons = document.querySelectorAll('.settings-nav .nav-button');
    const panels = document.querySelectorAll('.settings-panel');

    navButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.target;

            navButtons.forEach(btn => btn.classList.remove('active'));
            panels.forEach(panel => panel.classList.remove('active'));

            button.classList.add('active');
            const targetPanel = document.getElementById(targetId);
            if (targetPanel) {
                targetPanel.classList.add('active');
                targetPanel.scrollTop = 0;
            }
        });
    });
})();
</script>
