<?php
require_once '../config.php';
requireLogin();

require_once '../includes/admin_header.php';

$pageTitle = 'Residents List';
$pageDescription = 'Browse all residents with quick filters, paging, and profile shortcuts.';

$perPage = 20;
$searchTerm = isset($_GET['search']) ? trim((string) $_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? strtolower((string) $_GET['status']) : 'all';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$residents = [];
$totalRecords = 0;
$totalPages = 0;
$offset = 0;
$residentError = '';
$statusFilterNotice = '';
$hasResidencyStatus = false;
$hasActiveStatus = false;
$hasGender = false;
$hasBirthDate = false;

$statusFilterOptions = [
    'all' => 'All statuses',
    'active' => 'Active only',
    'inactive' => 'Inactive only',
];

try {
    $db = new Database();
    $conn = $db->conn;

    $columnsStmt = $conn->query('SHOW COLUMNS FROM residents');
    $availableColumns = $columnsStmt ? $columnsStmt->fetchAll(PDO::FETCH_COLUMN, 0) : [];

    $hasResidencyStatus = in_array('residency_status', $availableColumns, true);
    $hasActiveStatus = in_array('active_status', $availableColumns, true);
    $hasGender = in_array('gender', $availableColumns, true);
    $hasBirthDate = in_array('birth_date', $availableColumns, true);

    if (!$hasActiveStatus) {
        $statusFilter = 'all';
        $statusFilterNotice = 'Status filtering is unavailable because the "active_status" column was not found.';
    } elseif (!array_key_exists($statusFilter, $statusFilterOptions)) {
        $statusFilter = 'all';
    }

    $selectColumns = [
        'id',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'address',
        'contact_number',
        'created_at',
    ];

    if ($hasResidencyStatus) {
        $selectColumns[] = 'residency_status';
    }
    if ($hasActiveStatus) {
        $selectColumns[] = 'active_status';
    }
    if ($hasGender) {
        $selectColumns[] = 'gender';
    }
    if ($hasBirthDate) {
        $selectColumns[] = 'birth_date';
    }

    $conditions = [];
    $params = [];

    if ($searchTerm !== '') {
        $conditions[] = '(CONCAT_WS(" ", first_name, middle_name, last_name, suffix) LIKE :search_term'
            . ' OR address LIKE :search_term OR contact_number LIKE :search_term)';
        $params['search_term'] = '%' . $searchTerm . '%';
    }

    if ($hasActiveStatus && $statusFilter !== 'all') {
        $statusValue = $statusFilter === 'active' ? 'Active' : 'Inactive';
        $conditions[] = 'active_status = :active_status';
        $params['active_status'] = $statusValue;
    }

    $whereClause = '';
    if (!empty($conditions)) {
        $whereClause = ' WHERE ' . implode(' AND ', $conditions);
    }

    $countSql = 'SELECT COUNT(*) AS total FROM residents' . $whereClause;
    $countStmt = $conn->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue(':' . $key, $value);
    }
    $countStmt->execute();
    $totalRecords = (int) ($countStmt->fetchColumn() ?: 0);

    if ($totalRecords > 0) {
        $totalPages = (int) ceil($totalRecords / $perPage);
        if ($page > $totalPages) {
            $page = $totalPages;
        }
    } else {
        $page = 1;
        $totalPages = 0;
    }

    $offset = ($page - 1) * $perPage;
    if ($offset < 0) {
        $offset = 0;
    }

    $dataSql = 'SELECT ' . implode(', ', $selectColumns)
        . ' FROM residents' . $whereClause
        . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset';
    $dataStmt = $conn->prepare($dataSql);
    foreach ($params as $key => $value) {
        $dataStmt->bindValue(':' . $key, $value);
    }
    $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $residents = $dataStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $exception) {
    $residentError = 'Unable to load residents. Please try again later.';
    error_log('Residents list error: ' . $exception->getMessage());
    $residents = [];
    $totalRecords = 0;
    $totalPages = 0;
    $offset = 0;
    $hasResidencyStatus = false;
    $hasActiveStatus = false;
}

$pageStart = $totalRecords > 0 ? $offset + 1 : 0;
$pageEnd = $totalRecords > 0 ? min($offset + count($residents), $totalRecords) : 0;

$baseQueryParams = [];
if ($searchTerm !== '') {
    $baseQueryParams['search'] = $searchTerm;
}
if ($hasActiveStatus && $statusFilter !== 'all') {
    $baseQueryParams['status'] = $statusFilter;
}

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageTitle, $pageDescription);
?>

        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-end mb-4">
            <form action="<?= htmlspecialchars(BASE_URL); ?>admin/residents_list.php" method="get" class="row g-3 align-items-end flex-grow-1">
                <div class="col-md-6 col-lg-4">
                    <label for="search" class="form-label">Search residents</label>
                    <div class="input-group shadow-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="<?= htmlspecialchars($searchTerm); ?>"
                            class="form-control border-start-0"
                            placeholder="Name, address, or contact"
                        >
                    </div>
                </div>
                <?php if ($hasActiveStatus): ?>
                    <div class="col-md-4 col-lg-3">
                        <label for="status" class="form-label">Status filter</label>
                        <select id="status" name="status" class="form-select shadow-sm">
                            <?php foreach ($statusFilterOptions as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value); ?>"<?= $statusFilter === $value ? ' selected' : ''; ?>>
                                    <?= htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-4 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="fas fa-filter me-2"></i>Apply filters
                    </button>
                    <a href="<?= htmlspecialchars(BASE_URL); ?>admin/residents_list.php" class="btn btn-outline-secondary" title="Reset filters">
                        <i class="fas fa-rotate"></i>
                    </a>
                </div>
            </form>
            <div class="text-lg-end text-muted small">
                <?php if ($totalRecords > 0): ?>
                    Showing <?= number_format($pageStart); ?> &ndash; <?= number_format($pageEnd); ?> of <?= number_format($totalRecords); ?> residents
                <?php else: ?>
                    No residents found
                <?php endif; ?>
            </div>
        </div>

        <?php if ($statusFilterNotice !== ''): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-circle-info me-2"></i><?= htmlspecialchars($statusFilterNotice); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <div class="card-body p-0">
                <?php if ($residentError !== ''): ?>
                    <div class="p-4 text-danger">
                        <i class="fas fa-triangle-exclamation me-2"></i><?= htmlspecialchars($residentError); ?>
                    </div>
                <?php elseif (empty($residents)): ?>
                    <div class="p-4 text-muted">
                        <i class="fas fa-users-slash me-2"></i>No residents match the current filters.
                        <div class="mt-2">
                            <a href="<?= htmlspecialchars(BASE_URL); ?>admin/residents_list.php" class="btn btn-outline-primary btn-sm">
                                Clear filters
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Resident</th>
                                    <th scope="col">Contact &amp; Address</th>
                                    <?php if ($hasResidencyStatus): ?>
                                        <th scope="col" class="text-center">Residency</th>
                                    <?php endif; ?>
                                    <?php if ($hasActiveStatus): ?>
                                        <th scope="col" class="text-center">Status</th>
                                    <?php endif; ?>
                                    <th scope="col" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($residents as $resident): ?>
                                    <?php
                                        $residentId = isset($resident['id']) ? (int) $resident['id'] : 0;
                                        $fullNameParts = array_filter([
                                            $resident['first_name'] ?? '',
                                            $resident['middle_name'] ?? '',
                                            $resident['last_name'] ?? '',
                                            $resident['suffix'] ?? '',
                                        ]);
                                        $fullName = trim(implode(' ', $fullNameParts));
                                        $fullNameDisplay = $fullName !== '' ? $fullName : 'Unnamed Resident';
                                        $initial = strtoupper(substr($resident['first_name'] ?? $fullNameDisplay, 0, 1));
                                        $contactNumber = $resident['contact_number'] ?? '';
                                        $address = $resident['address'] ?? '';
                                        $createdAt = $resident['created_at'] ?? '';
                                        $profileUrl = BASE_URL . 'admin/resident_profile.php?id=' . $residentId;
                                        $editUrl = BASE_URL . 'admin/add_resident.php?resident_id=' . $residentId;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="avatar-circle">
                                                    <?= htmlspecialchars($initial ?: '?'); ?>
                                                </div>
                                                <div>
                                                    <div class="resident-name fw-semibold text-uppercase mb-1">
                                                        <?= htmlspecialchars($fullNameDisplay); ?>
                                                    </div>
                                                    <div class="text-muted small">
                                                        <?= $createdAt ? 'Registered ' . date('M d, Y', strtotime($createdAt)) : 'Registration date unavailable'; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-muted small">
                                                <?php if ($contactNumber !== ''): ?>
                                                    <i class="fas fa-phone me-2"></i><?= htmlspecialchars($contactNumber); ?><br>
                                                <?php endif; ?>
                                                <i class="fas fa-map-marker-alt me-2"></i><?= htmlspecialchars($address !== '' ? $address : 'No address recorded'); ?>
                                            </div>
                                        </td>
                                        <?php if ($hasResidencyStatus): ?>
                                            <?php $residencyStatus = $resident['residency_status'] ?? 'Not set'; ?>
                                            <td class="text-center">
                                                <span class="badge bg-info-subtle text-info fw-semibold">
                                                    <?= htmlspecialchars($residencyStatus); ?>
                                                </span>
                                            </td>
                                        <?php endif; ?>
                                        <?php if ($hasActiveStatus): ?>
                                            <?php
                                                $activeStatus = $resident['active_status'] ?? 'Unknown';
                                                $badgeClass = (strcasecmp($activeStatus, 'Active') === 0) ? 'bg-success' : 'bg-secondary';
                                            ?>
                                            <td class="text-center">
                                                <span class="badge <?= htmlspecialchars($badgeClass); ?>">
                                                    <?= htmlspecialchars($activeStatus); ?>
                                                </span>
                                            </td>
                                        <?php endif; ?>
                                        <td class="text-end">
                                            <div class="btn-group" role="group">
                                                <a href="<?= htmlspecialchars($profileUrl); ?>" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-user"></i>
                                                </a>
                                                <a href="<?= htmlspecialchars($editUrl); ?>" class="btn btn-outline-secondary btn-sm">
                                                    <i class="fas fa-pen"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
            <?php
                $paginationRange = 2;
                $startPage = max(1, $page - $paginationRange);
                $endPage = min($totalPages, $page + $paginationRange);
            ?>
            <nav aria-label="Residents pagination" class="mt-4">
                <ul class="pagination justify-content-end">
                    <?php
                        $prevDisabled = $page <= 1;
                        $prevParams = $baseQueryParams;
                        if (!$prevDisabled) {
                            if ($page - 1 > 1) {
                                $prevParams['page'] = $page - 1;
                            } else {
                                unset($prevParams['page']);
                            }
                        }
                        $prevUrl = BASE_URL . 'admin/residents_list.php';
                        if (!$prevDisabled && !empty($prevParams)) {
                            $prevUrl .= '?' . http_build_query($prevParams);
                        } elseif ($prevDisabled && !empty($baseQueryParams)) {
                            $prevUrl .= '?' . http_build_query($baseQueryParams);
                        }
                    ?>
                    <li class="page-item<?= $prevDisabled ? ' disabled' : ''; ?>">
                        <a class="page-link" href="<?= htmlspecialchars($prevUrl); ?>" tabindex="<?= $prevDisabled ? '-1' : '0'; ?>" aria-disabled="<?= $prevDisabled ? 'true' : 'false'; ?>">
                            &laquo;
                        </a>
                    </li>

                    <?php if ($startPage > 1): ?>
                        <?php
                            $firstParams = $baseQueryParams;
                            $firstUrl = BASE_URL . 'admin/residents_list.php';
                            if (!empty($firstParams)) {
                                $firstUrl .= '?' . http_build_query($firstParams);
                            }
                        ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars($firstUrl); ?>">1</a>
                        </li>
                        <?php if ($startPage > 2): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                        <?php
                            $pageParams = $baseQueryParams;
                            if ($p > 1) {
                                $pageParams['page'] = $p;
                            }
                            $pageUrl = BASE_URL . 'admin/residents_list.php';
                            if (!empty($pageParams)) {
                                $pageUrl .= '?' . http_build_query($pageParams);
                            }
                        ?>
                        <li class="page-item<?= $p === $page ? ' active' : ''; ?>">
                            <a class="page-link" href="<?= htmlspecialchars($pageUrl); ?>"><?= $p; ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                        <?php endif; ?>
                        <?php
                            $lastParams = $baseQueryParams;
                            $lastParams['page'] = $totalPages;
                            $lastUrl = BASE_URL . 'admin/residents_list.php?' . http_build_query($lastParams);
                        ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars($lastUrl); ?>"><?= $totalPages; ?></a>
                        </li>
                    <?php endif; ?>

                    <?php
                        $nextDisabled = $page >= $totalPages;
                        $nextParams = $baseQueryParams;
                        if (!$nextDisabled) {
                            $nextParams['page'] = $page + 1;
                        }
                        $nextUrl = BASE_URL . 'admin/residents_list.php';
                        if (!$nextDisabled && !empty($nextParams)) {
                            $nextUrl .= '?' . http_build_query($nextParams);
                        } elseif ($nextDisabled && !empty($baseQueryParams)) {
                            $nextUrl .= '?' . http_build_query($baseQueryParams);
                        }
                    ?>
                    <li class="page-item<?= $nextDisabled ? ' disabled' : ''; ?>">
                        <a class="page-link" href="<?= htmlspecialchars($nextUrl); ?>" tabindex="<?= $nextDisabled ? '-1' : '0'; ?>" aria-disabled="<?= $nextDisabled ? 'true' : 'false'; ?>">
                            &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

<?php renderAdminFooter(); ?>
