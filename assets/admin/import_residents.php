<?php
require_once '../config.php';
requireLogin();

require_once '../includes/admin_header.php';

$pageTitle = 'Import Residents';
$pageDescription = 'Upload a CSV file, preview and validate, then import residents in bulk.';

$error = '';
$success = '';
$preview_data = [];
$headers = [];
$csv_uploaded = false;

// Define expected CSV headers (minimal core structure)
$expected_headers = [
    'first_name' => 'First Name (Required)',
    'last_name' => 'Last Name (Required)',
    'gender' => 'Gender (male/female/other)',
    'birth_date' => 'Birth Date (YYYY-MM-DD)',
    'quick_address' => 'Quick Address / Location (Required)',
    'contact_number' => 'Mobile Number',
    'residency_status' => 'Residency Status (Permanent/Temporary)'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['preview']) && isset($_FILES['csv_file'])) {
        // Handle CSV upload and preview
        $file = $_FILES['csv_file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'File upload error: ' . $file['error'];
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $error = 'File too large. Maximum size is ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB.';
        } elseif (!in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['csv'])) {
            $error = 'Please upload a CSV file.';
        } else {
            $csv_content = file_get_contents($file['tmp_name']);
            $lines = explode("\n", $csv_content);
            $lines = array_filter($lines, 'trim'); // Remove empty lines
            
            if (empty($lines)) {
                $error = 'CSV file is empty.';
            } else {
                // Parse headers
                $headers = str_getcsv(array_shift($lines));
                $headers = array_map('trim', $headers);
                
                // Validate headers
                $required_fields = ['first_name', 'last_name', 'quick_address'];
                $missing_fields = [];
                
                foreach ($required_fields as $field) {
                    if (!in_array($field, $headers)) {
                        $missing_fields[] = $field;
                    }
                }
                
                if (!empty($missing_fields)) {
                    $error = 'Missing required columns: ' . implode(', ', $missing_fields);
                } else {
                    // Parse data rows
                    $preview_data = [];
                    $row_num = 1;
                    
                    foreach ($lines as $line) {
                        if (empty(trim($line))) continue;
                        
                        $row = str_getcsv($line);
                        if (count($row) !== count($headers)) {
                            $error = "Row $row_num: Column count mismatch. Expected " . count($headers) . " columns, got " . count($row) . ".";
                            break;
                        }
                        
                        $resident_data = array_combine($headers, $row);
                        
                        // Basic validation
                        $row_errors = [];
                        
                        if (empty($resident_data['first_name'])) $row_errors[] = 'First name is required';
                        if (empty($resident_data['last_name'])) $row_errors[] = 'Last name is required';
                        if (empty($resident_data['quick_address'])) $row_errors[] = 'Quick address is required';
                        
                        if (!empty($resident_data['email']) && !filter_var($resident_data['email'], FILTER_VALIDATE_EMAIL)) {
                            $row_errors[] = 'Invalid email format';
                        }
                        
                        if (!empty($resident_data['birth_date'])) {
                            $date = DateTime::createFromFormat('Y-m-d', $resident_data['birth_date']);
                            if (!$date) {
                                $row_errors[] = 'Invalid birth date format (use YYYY-MM-DD)';
                            }
                        }
                        
                        if (!empty($resident_data['gender']) && !in_array($resident_data['gender'], ['male', 'female', 'other'])) {
                            $row_errors[] = 'Invalid gender (use male/female/other)';
                        }
                        
                        if (!empty($resident_data['civil_status']) && !in_array($resident_data['civil_status'], ['single', 'married', 'widowed', 'separated'])) {
                            $row_errors[] = 'Invalid civil status (use single/married/widowed/separated)';
                        }
                        
                        if (!empty($resident_data['active_status']) && !in_array($resident_data['active_status'], ['Active', 'Inactive'])) {
                            $row_errors[] = 'Invalid active status (use Active/Inactive)';
                        }
                        
                        $preview_data[] = [
                            'row_num' => $row_num,
                            'data' => $resident_data,
                            'errors' => $row_errors
                        ];
                        
                        $row_num++;
                        
                        // Limit preview to 50 rows
                        if (count($preview_data) >= 50) break;
                    }
                    
                    $csv_uploaded = true;
                }
            }
        }
    } elseif (isset($_POST['import'])) {
        // Process actual import
        try {
            $db = new Database();
            $conn = $db->conn;
            
            $imported_count = 0;
            $skipped_count = 0;
            $errors = [];
            
            // Get CSV data from hidden field
            $csv_data = json_decode($_POST['csv_data'], true);
            
            foreach ($csv_data as $row) {
                $data = $row['data'];
                
                if (!empty($row['errors'])) {
                    $skipped_count++;
                    continue;
                }
                
                // Calculate age if birth_date provided
                $age = null;
                if (!empty($data['birth_date'])) {
                    $birthDateObj = new DateTime($data['birth_date']);
                    $today = new DateTime();
                    $age = $today->diff($birthDateObj)->y;
                }
                
                // Normalize boolean fields
                $household_head = (!empty($data['household_head']) && in_array(strtolower($data['household_head']), ['true', '1', 'yes'])) ? 1 : 0;
                $senior_citizen = (!empty($data['senior_citizen']) && in_array(strtolower($data['senior_citizen']), ['true', '1', 'yes'])) ? 1 : 0;
                $pwd = (!empty($data['pwd']) && in_array(strtolower($data['pwd']), ['true', '1', 'yes'])) ? 1 : 0;
                $pregnant = (!empty($data['pregnant']) && in_array(strtolower($data['pregnant']), ['true', '1', 'yes'])) ? 1 : 0;
                
                // Calculate length of stay if date_moved_in provided
                $length_of_stay = '';
                if (!empty($data['date_moved_in'])) {
                    $movedInDateObj = new DateTime($data['date_moved_in']);
                    $today = new DateTime();
                    $interval = $today->diff($movedInDateObj);
                    $years = $interval->y;
                    $months = $interval->m;
                    if ($years > 0) {
                        $length_of_stay = "$years year" . ($years > 1 ? 's' : '');
                        if ($months > 0) {
                            $length_of_stay .= " $months month" . ($months > 1 ? 's' : '');
                        }
                    } elseif ($months > 0) {
                        $length_of_stay = "$months month" . ($months > 1 ? 's' : '');
                    } else {
                        $length_of_stay = 'Less than 1 month';
                    }
                }

                $stmt = $conn->prepare("
                    INSERT INTO residents (
                        first_name, middle_name, last_name, suffix, birth_date, age, gender, civil_status, nationality,
                        house_no, street_name, purok_zone, barangay, city_municipality, province, zip_code, address,
                        contact_number, telephone_number, email,
                        household_head, relationship_to_head, household_members_count,
                        occupation, employment_status, monthly_income_range, educational_attainment, voter_status, voter_precinct_number,
                        senior_citizen, pwd, disability_type, pregnant, blood_type,
                        residency_status, date_moved_in, length_of_stay, active_status, reason_inactive,
                        emergency_contact_name, emergency_relationship, emergency_contact_number, emergency_address,
                        registered_by, remarks
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $result = $stmt->execute([
                    sanitize($data['first_name']),
                    sanitize($data['middle_name'] ?? ''),
                    sanitize($data['last_name']),
                    sanitize($data['suffix'] ?? ''),
                    sanitize($data['birth_date'] ?? ''),
                    $age,
                    sanitize($data['gender'] ?? ''),
                    sanitize($data['civil_status'] ?? ''),
                    sanitize($data['nationality'] ?? 'Filipino'),
                    sanitize($data['house_no'] ?? ''),
                    sanitize($data['street_name'] ?? ''),
                    sanitize($data['purok_zone'] ?? ''),
                    sanitize($data['barangay'] ?? 'Not Specified'),
                    sanitize($data['city_municipality'] ?? 'Not Specified'),
                    sanitize($data['province'] ?? 'Not Specified'),
                    sanitize($data['zip_code'] ?? ''),
                    sanitize($data['quick_address']),
                    sanitize($data['contact_number'] ?? ''),
                    sanitize($data['telephone_number'] ?? ''),
                    sanitize($data['email'] ?? ''),
                    $household_head,
                    sanitize($data['relationship_to_head'] ?? ''),
                    (int)($data['household_members_count'] ?? 1),
                    sanitize($data['occupation'] ?? ''),
                    sanitize($data['employment_status'] ?? ''),
                    sanitize($data['monthly_income_range'] ?? ''),
                    sanitize($data['educational_attainment'] ?? ''),
                    sanitize($data['voter_status'] ?? 'unregistered'),
                    sanitize($data['voter_precinct_number'] ?? ''),
                    $senior_citizen,
                    $pwd,
                    sanitize($data['disability_type'] ?? ''),
                    $pregnant,
                    sanitize($data['blood_type'] ?? ''),
                    sanitize($data['residency_status'] ?? 'Permanent'),
                    sanitize($data['date_moved_in'] ?? ''),
                    $length_of_stay,
                    sanitize($data['active_status'] ?? 'Active'),
                    sanitize($data['reason_inactive'] ?? ''),
                    sanitize($data['emergency_contact_name'] ?? ''),
                    sanitize($data['emergency_relationship'] ?? ''),
                    sanitize($data['emergency_contact_number'] ?? ''),
                    sanitize($data['emergency_address'] ?? ''),
                    $_SESSION['user_id'],
                    sanitize($data['remarks'] ?? '')
                ]);
                
                if ($result) {
                    $imported_count++;
                } else {
                    $skipped_count++;
                    $errors[] = "Failed to import: " . $data['first_name'] . " " . $data['last_name'];
                }
            }
            
            // Log activity
            logActivity($_SESSION['user_id'], 'Import Residents', 'Residents', "Imported $imported_count residents from CSV");
            
            $success = "Import completed! Successfully imported: $imported_count residents";
            if ($skipped_count > 0) {
                $success .= ", Skipped: $skipped_count";
            }
            
            if (!empty($errors)) {
                $success .= ". Errors: " . implode('; ', array_slice($errors, 0, 3));
                if (count($errors) > 3) {
                    $success .= " ... and " . (count($errors) - 3) . " more errors";
                }
            }
            
            // Clear preview data
            $preview_data = [];
            $csv_uploaded = false;
            
        } catch(PDOException $e) {
            $error = 'Import error: ' . $e->getMessage();
        }
    }
}
?>
<?php
renderAdminHeader($pageTitle);
renderAdminPageHeader($pageTitle, $pageDescription);
?>

        <style>
            .preview-table { max-height: 400px; overflow-y: auto; }
            .preview-table th { position: sticky; top: 0; background: #f8fafc; }
        </style>

        <div class="d-flex justify-content-end align-items-center mb-4">
            <a href="<?= htmlspecialchars(BASE_URL); ?>admin/residents.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Residents
            </a>
        </div>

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

        <?php if (!$csv_uploaded): ?>
            <div class="form-card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-file-import me-2"></i>Upload CSV File</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="csv_file" class="form-label">Select CSV File</label>
                            <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                            <div class="form-text">Maximum file size: <?= (int) (MAX_FILE_SIZE / 1024 / 1024); ?>MB</div>
                        </div>
                        <button type="submit" name="preview" class="btn btn-primary">
                            <i class="fas fa-eye"></i> Preview & Validate
                        </button>
                    </form>
                </div>
            </div>

            <div class="form-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>CSV Format Requirements</h5>
                </div>
                <div class="card-body">
                    <p class="mb-3">Your CSV file should include the following columns (case-sensitive). You may add more columns if needed &mdash; missing ones will fall back to defaults.</p>
                    <div class="row">
                        <?php foreach ($expected_headers as $key => $label): ?>
                            <div class="col-md-6 mb-2">
                                <strong><?= htmlspecialchars($key); ?></strong> - <?= htmlspecialchars($label); ?>
                                <?php if (in_array($key, ['first_name', 'last_name', 'quick_address'])): ?>
                                    <span class="text-danger">*</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                    <h6>Example CSV (Minimal set):</h6>
                    <pre class="bg-light p-2 rounded">first_name,last_name,gender,birth_date,quick_address,contact_number,residency_status
Juan,Cruz,male,1990-05-15,"123 Main St, Purok 1, Barangay Sample",09123456789,Permanent
Maria,Reyes,female,1988-02-20,"456 Oak Ave, Purok 2, Barangay Sample",,Temporary</pre>

                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Notes:</strong>
                        <ul class="mb-0 mt-2">
                            <li><strong>first_name</strong>, <strong>last_name</strong>, and <strong>quick_address</strong> are required</li>
                            <li>Date fields use YYYY-MM-DD format</li>
                            <li>Additional columns beyond the list are optional and will be saved when present</li>
                        </ul>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="form-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview & Validate</h5>
                    <span class="badge bg-info"><?= count($preview_data); ?> rows</span>
                </div>
                <div class="card-body">
                    <div class="preview-table">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Row</th>
                                    <?php foreach ($headers as $header): ?>
                                        <th><?= htmlspecialchars($header); ?></th>
                                    <?php endforeach; ?>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preview_data as $row): ?>
                                    <tr class="<?php echo !empty($row['errors']) ? 'table-danger' : ''; ?>">
                                        <td><?= (int) $row['row_num']; ?></td>
                                        <?php foreach ($headers as $header): ?>
                                            <td><?= htmlspecialchars($row['data'][$header] ?? ''); ?></td>
                                        <?php endforeach; ?>
                                        <td>
                                            <?php if (!empty($row['errors'])): ?>
                                                <span class="badge bg-danger">Error</span>
                                                <small class="d-block text-danger"><?= htmlspecialchars(implode(', ', $row['errors'])); ?></small>
                                            <?php else: ?>
                                                <span class="badge bg-success">Valid</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (count($preview_data) >= 50): ?>
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            Preview limited to first 50 rows. Your file may contain more data.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST">
                <input type="hidden" name="csv_data" value="<?= htmlspecialchars(json_encode($preview_data)); ?>">
                <div class="d-flex gap-2">
                    <button type="submit" name="import" class="btn btn-success">
                        <i class="fas fa-file-import"></i> Import Valid Records
                    </button>
                    <a href="<?= htmlspecialchars(BASE_URL); ?>admin/import_residents.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        <?php endif; ?>
<?php renderAdminFooter(); ?>
