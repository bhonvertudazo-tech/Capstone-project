<?php
require_once '../config.php';
requireLogin();
require_once __DIR__ . '/../includes/DocumentGenerator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showAlert('warning', 'Document generation is only available via the provided form.');
    redirect('admin/residents.php');
}

$residentId = isset($_POST['resident_id']) ? (int) $_POST['resident_id'] : 0;
$documentKey = strtolower(trim((string) ($_POST['document_type'] ?? '')));
$purpose = trim((string) ($_POST['purpose'] ?? ''));

$documentOptions = [
    'clearance' => 'Barangay Clearance',
    'residency' => 'Certificate of Residency',
    'indigency' => 'Certificate of Indigency',
];

if ($residentId <= 0) {
    showAlert('danger', 'Invalid resident selected for document generation.');
    redirect('admin/residents.php');
}

if (!array_key_exists($documentKey, $documentOptions)) {
    showAlert('danger', 'Please choose a valid document type before generating.');
    redirect('admin/residents.php');
}

try {
    $db = new Database();
    $conn = $db->conn;

    $residentStmt = $conn->prepare('SELECT first_name, middle_name, last_name, suffix, gender, birth_date, address, residency_status, created_at FROM residents WHERE id = ? LIMIT 1');
    $residentStmt->execute([$residentId]);
    $resident = $residentStmt->fetch(PDO::FETCH_ASSOC);

    if (!$resident) {
        showAlert('danger', 'Resident record could not be found.');
        redirect('admin/residents.php');
    }

    $issuedTableSql = "CREATE TABLE IF NOT EXISTS issued_documents (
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
    $conn->exec($issuedTableSql);

    $referenceCode = strtoupper(substr($documentKey, 0, 3)) . '-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $insertStmt = $conn->prepare('INSERT INTO issued_documents (resident_id, document_type, purpose, issued_by, reference_code) VALUES (?, ?, ?, ?, ?)');
    $insertStmt->execute([
        $residentId,
        $documentKey,
        $purpose !== '' ? $purpose : null,
        $_SESSION['user_id'],
        $referenceCode,
    ]);

    $issuedDocumentId = (int) $conn->lastInsertId();

    $issuedAt = (new DateTime())->format('Y-m-d H:i:s');
    if ($issuedDocumentId > 0) {
        $issuedAtStmt = $conn->prepare('SELECT issued_at FROM issued_documents WHERE id = ? LIMIT 1');
        $issuedAtStmt->execute([$issuedDocumentId]);
        $issuedAtValue = $issuedAtStmt->fetchColumn();
        if ($issuedAtValue) {
            $issuedAt = (new DateTime($issuedAtValue))->format('Y-m-d H:i:s');
        }
    }

    $issuerName = 'System Administrator';
    try {
        $userStmt = $conn->prepare('SELECT full_name FROM users WHERE id = ? LIMIT 1');
        $userStmt->execute([$_SESSION['user_id']]);
        $issuerRow = $userStmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($issuerRow['full_name'])) {
            $issuerName = $issuerRow['full_name'];
        }
    } catch (PDOException $inner) {
        // Ignore user lookup failure, fall back to default issuer name
    }

    $documentTitle = $documentOptions[$documentKey];

    $fullNameParts = array_filter([
        $resident['first_name'] ?? '',
        $resident['middle_name'] ?? '',
        $resident['last_name'] ?? '',
        $resident['suffix'] ?? '',
    ]);
    $residentFullName = trim(implode(' ', $fullNameParts));
    if ($residentFullName === '') {
        $residentFullName = 'Resident #' . $residentId;
    }

    $formattedIssuedAt = (new DateTime($issuedAt))->format('F d, Y h:i A');

    logActivity(
        $_SESSION['user_id'],
        'Generate Document',
        'Documents',
        sprintf('%s issued to %s (ID #%d) | Reference: %s', $documentTitle, $residentFullName, $residentId, $referenceCode)
    );

    $generator = new DocumentGenerator();
    $formattedIssuedAt = (new DateTime($issuedAt))->format('F d, Y');

    $generator->streamBarangayClearance([
        'resident_name' => $residentFullName,
        'address' => $resident['address'] ?? '',
        'residency_status' => $resident['residency_status'] ?? '',
        'reference_code' => $referenceCode,
        'issued_date' => $formattedIssuedAt,
        'issuer_name' => $issuerName,
    ]);
    exit;
} catch (PDOException $exception) {
    error_log('Document generation error: ' . $exception->getMessage());
    showAlert('danger', 'Unable to generate the requested document. Please try again later.');
    redirect('admin/residents.php');
} catch (Throwable $exception) {
    error_log('Document generation unexpected error: ' . $exception->getMessage() . "\n" . $exception->getTraceAsString());
    showAlert('danger', 'An unexpected error occurred while generating the document: ' . htmlspecialchars($exception->getMessage()));
    redirect('admin/residents.php');
}
