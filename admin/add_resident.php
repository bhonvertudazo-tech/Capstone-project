<?php
require_once '../config.php';
requireLogin();
require_once '../includes/admin_header.php';

$pageTitle = 'Add Resident';

$error = '';
$success = '';

$db = new Database();
$conn = $db->conn;

$residentColumns = [];
$residentColumnLookup = [];
$schemaAlerts = [];
$schemaReady = true;

try {
    $columnsStmt = $conn->query('SHOW COLUMNS FROM residents');
    if ($columnsStmt) {
        $residentColumns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
        $residentColumnLookup = array_flip($residentColumns);
    } else {
        $schemaReady = false;
        $schemaAlerts[] = 'Unable to inspect residents table. Please verify database permissions.';
    }
} catch (PDOException $e) {
    $residentColumns = [];
    $residentColumnLookup = [];
    $schemaReady = false;
    $schemaAlerts[] = 'Database error while reading residents table: ' . $e->getMessage();
}

$essentialColumns = ['first_name', 'last_name', 'address'];
$missingEssential = array_diff($essentialColumns, $residentColumns);
if (!empty($missingEssential)) {
    $schemaReady = false;
    $schemaAlerts[] = 'Missing required residents columns: ' . implode(', ', $missingEssential) . '. Import the SQL from database_residents_comprehensive.sql or recreate the table.';
}

$residentId = isset($_GET['resident_id']) ? (int) $_GET['resident_id'] : 0;
$isEditMode = $residentId > 0;

$residentData = [];
if ($isEditMode) {
    try {
        $stmt = $conn->prepare("SELECT * FROM residents WHERE id = ? LIMIT 1");
        $stmt->execute([$residentId]);
        $residentData = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (empty($residentData)) {
            $isEditMode = false;
            $residentId = 0;
        }
    } catch (PDOException $e) {
        $isEditMode = false;
        $residentId = 0;
    }
}

$photoPath = $residentData['photo_path'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$schemaReady) {
        $error = 'Residents table is missing required columns. Please update your database before adding records.';
    } else {
        // A. Basic Personal Information
        $first_name = sanitize($_POST['first_name'] ?? '');
        $middle_name = sanitize($_POST['middle_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $suffix = sanitize($_POST['suffix'] ?? '');
        $gender = sanitize($_POST['gender'] ?? '');
        $birth_date = sanitize($_POST['birth_date'] ?? '');
        $civil_status = sanitize($_POST['civil_status'] ?? '');
        $nationality = sanitize($_POST['nationality'] ?? 'Filipino');

        // B. Address Information
        $quick_address = sanitize($_POST['quick_address'] ?? '');
        $house_no = sanitize($_POST['house_no'] ?? '');
        $street_name = sanitize($_POST['street_name'] ?? '');
        $purok_zone = sanitize($_POST['purok_zone'] ?? '');
        $barangay = sanitize($_POST['barangay'] ?? 'Not Specified');
        $city_municipality = sanitize($_POST['city_municipality'] ?? 'Not Specified');
        $province = sanitize($_POST['province'] ?? 'Not Specified');
        $zip_code = sanitize($_POST['zip_code'] ?? '');

        // Use quick_address if detailed fields are empty
        $full_address = $quick_address;
        if (empty($quick_address) && (!empty($house_no) || !empty($street_name) || !empty($purok_zone))) {
            $full_address = trim("$house_no $street_name, $purok_zone, $barangay, $city_municipality, $province $zip_code");
            $full_address = preg_replace('/\s+,/', ',', $full_address);
        }

        // C. Contact Details
        $contact_number = sanitize($_POST['contact_number'] ?? '');
        $telephone_number = sanitize($_POST['telephone_number'] ?? '');
        $email = sanitize($_POST['email'] ?? '');

        // D. Family & Household Information
        $household_head = isset($_POST['household_head']) ? 1 : 0;
        $relationship_to_head = sanitize($_POST['relationship_to_head'] ?? '');
        $household_members_count = (int)($_POST['household_members_count'] ?? 1);

        // E. Demographic & Social Information
        $occupation = sanitize($_POST['occupation'] ?? '');
        $employment_status = sanitize($_POST['employment_status'] ?? '');
        $monthly_income_range = sanitize($_POST['monthly_income_range'] ?? '');
        $educational_attainment = sanitize($_POST['educational_attainment'] ?? '');
        $voter_status = sanitize($_POST['voter_status'] ?? 'unregistered');
        $voter_precinct_number = sanitize($_POST['voter_precinct_number'] ?? '');

        // F. Health & Special Status
        $senior_citizen = isset($_POST['senior_citizen']) ? 1 : 0;
        $pwd = isset($_POST['pwd']) ? 1 : 0;
        $disability_type = sanitize($_POST['disability_type'] ?? '');
        $pregnant = isset($_POST['pregnant']) ? 1 : 0;
        $blood_type = sanitize($_POST['blood_type'] ?? '');

        // G. Residency & Barangay Status
        $residency_status = sanitize($_POST['residency_status'] ?? 'Permanent');
        $date_moved_in = sanitize($_POST['date_moved_in'] ?? '');
        $active_status = sanitize($_POST['active_status'] ?? 'Active');
        $reason_inactive = sanitize($_POST['reason_inactive'] ?? '');

        // H. Emergency Contact Information
        $emergency_contact_name = sanitize($_POST['emergency_contact_name'] ?? '');
        $emergency_relationship = sanitize($_POST['emergency_relationship'] ?? '');
        $emergency_contact_number = sanitize($_POST['emergency_contact_number'] ?? '');
        $emergency_address = sanitize($_POST['emergency_address'] ?? '');

        // I. System & Administrative Fields
        $remarks = sanitize($_POST['remarks'] ?? '');

        // J. Photo Upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Error uploading photo. Please try again.';
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                $fileType = mime_content_type($_FILES['photo']['tmp_name']);
                if (!in_array($fileType, $allowedTypes, true)) {
                    $error = 'Invalid photo format. Please upload JPG, PNG, or GIF images.';
                } elseif ($_FILES['photo']['size'] > MAX_FILE_SIZE) {
                    $error = 'Photo exceeds the maximum file size of 5MB.';
                } else {
                    $photoDir = __DIR__ . '/../' . UPLOAD_PATH . 'residents/';
                    if (!is_dir($photoDir)) {
                        mkdir($photoDir, 0775, true);
                    }
                    $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $fileName = 'resident_' . ($isEditMode ? $residentId : uniqid()) . '_' . time() . '.' . strtolower($extension);
                    $targetPath = $photoDir . $fileName;
                    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                        $error = 'Failed to save uploaded photo.';
                    } else {
                        if (!empty($photoPath) && file_exists(__DIR__ . '/../' . $photoPath)) {
                            @unlink(__DIR__ . '/../' . $photoPath);
                        }
                        $photoPath = UPLOAD_PATH . 'residents/' . $fileName;
                    }
                }
            }
        }

        if (empty($error)) {
            // Validation
            if (empty($first_name) || empty($last_name)) {
                $error = 'First name and last name are required.';
            } elseif (empty($quick_address)) {
                $error = 'Quick address is required.';
            } elseif (!empty($birth_date)) {
                $birthDateObj = new DateTime($birth_date);
                $today = new DateTime();
                $age = $today->diff($birthDateObj)->y;
                if ($age < 0 || $age > 150) {
                    $error = 'Please enter a valid birth date.';
                }
            }
        }

        if (empty($error) && !empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        }

        if (empty($error)) {
            try {
                // Calculate age if birth_date provided
                $age = null;
                if (!empty($birth_date)) {
                    $birthDateObj = new DateTime($birth_date);
                    $today = new DateTime();
                    $age = $today->diff($birthDateObj)->y;
                }

                // Calculate length of stay if date_moved_in provided
                $length_of_stay = '';
                if (!empty($date_moved_in)) {
                    $movedInDateObj = new DateTime($date_moved_in);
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

                $nullIfEmpty = function ($value) {
                    return $value === '' ? null : $value;
                };

                $columnValueMap = [
                    'first_name' => $first_name,
                    'middle_name' => $nullIfEmpty($middle_name),
                    'last_name' => $last_name,
                    'suffix' => $nullIfEmpty($suffix),
                    'birth_date' => $nullIfEmpty($birth_date),
                    'age' => $age,
                    'gender' => $nullIfEmpty($gender),
                    'civil_status' => $nullIfEmpty($civil_status),
                    'nationality' => $nullIfEmpty($nationality),
                    'house_no' => $nullIfEmpty($house_no),
                    'street_name' => $nullIfEmpty($street_name),
                    'purok_zone' => $nullIfEmpty($purok_zone),
                    'barangay' => $nullIfEmpty($barangay),
                    'city_municipality' => $nullIfEmpty($city_municipality),
                    'province' => $nullIfEmpty($province),
                    'zip_code' => $nullIfEmpty($zip_code),
                    'address' => $full_address,
                    'contact_number' => $nullIfEmpty($contact_number),
                    'telephone_number' => $nullIfEmpty($telephone_number),
                    'email' => $nullIfEmpty($email),
                    'household_head' => $household_head,
                    'relationship_to_head' => $nullIfEmpty($relationship_to_head),
                    'household_members_count' => $household_members_count,
                    'occupation' => $nullIfEmpty($occupation),
                    'employment_status' => $nullIfEmpty($employment_status),
                    'monthly_income_range' => $nullIfEmpty($monthly_income_range),
                    'educational_attainment' => $nullIfEmpty($educational_attainment),
                    'voter_status' => $nullIfEmpty($voter_status),
                    'voter_precinct_number' => $nullIfEmpty($voter_precinct_number),
                    'senior_citizen' => $senior_citizen,
                    'pwd' => $pwd,
                    'disability_type' => $nullIfEmpty($disability_type),
                    'pregnant' => $pregnant,
                    'blood_type' => $nullIfEmpty($blood_type),
                    'residency_status' => $nullIfEmpty($residency_status),
                    'date_moved_in' => $nullIfEmpty($date_moved_in),
                    'length_of_stay' => $nullIfEmpty($length_of_stay),
                    'active_status' => $nullIfEmpty($active_status),
                    'reason_inactive' => $nullIfEmpty($reason_inactive),
                    'emergency_contact_name' => $nullIfEmpty($emergency_contact_name),
                    'emergency_relationship' => $nullIfEmpty($emergency_relationship),
                    'emergency_contact_number' => $nullIfEmpty($emergency_contact_number),
                    'emergency_address' => $nullIfEmpty($emergency_address),
                    'remarks' => $nullIfEmpty($remarks),
                    'photo_path' => $nullIfEmpty($photoPath),
                    'registered_by' => $_SESSION['user_id'] ?? null,
                ];

                if ($isEditMode) {
                    $updateColumns = [];
                    $updateValues = [];

                    foreach ($columnValueMap as $column => $value) {
                        if (isset($residentColumnLookup[$column]) && $column !== 'registered_by') {
                            $updateColumns[] = $column . ' = ?';
                            $updateValues[] = $value;
                        }
                    }

                    if (empty($updateColumns)) {
                        throw new RuntimeException('No compatible columns found for updating resident record.');
                    }

                    $updateSql = 'UPDATE residents SET ' . implode(', ', $updateColumns) . ' WHERE id = ?';
                    $updateValues[] = $residentId;

                    $stmt = $conn->prepare($updateSql);
                    $stmt->execute($updateValues);

                    logActivity($_SESSION['user_id'], 'Update Resident', 'Residents', "Updated resident: $first_name $last_name (#$residentId)");
                    showAlert('success', 'Resident updated successfully!');
                    redirect('admin/residents_list.php');
                } else {
                    $insertColumns = [];
                    $insertValues = [];

                    foreach ($columnValueMap as $column => $value) {
                        if (isset($residentColumnLookup[$column])) {
                            $insertColumns[] = $column;
                            $insertValues[] = $value;
                        }
                    }

                    if (empty($insertColumns)) {
                        throw new RuntimeException('No compatible columns found for residents table.');
                    }

                    $placeholders = implode(', ', array_fill(0, count($insertColumns), '?'));
                    $insertSql = 'INSERT INTO residents (' . implode(', ', $insertColumns) . ') VALUES (' . $placeholders . ')';

                    $stmt = $conn->prepare($insertSql);
                    $stmt->execute($insertValues);

                    $resident_id = $conn->lastInsertId();

                    logActivity($_SESSION['user_id'], 'Add Resident', 'Residents', "Added resident: $first_name $last_name (#$resident_id)");

                    showAlert('success', 'Resident added successfully!');
                    redirect('admin/residents_list.php');
                }
            } catch (Throwable $e) {
                error_log('Add resident error: ' . $e->getMessage());
                $errorMessage = $e instanceof PDOException ? $e->getMessage() : 'Unexpected error occurred. ' . $e->getMessage();
                $error = 'Error adding resident: ' . $errorMessage;
            }
        }
    }
}

$pageHeaderTitle = $isEditMode ? 'Edit Resident' : 'Add Resident';
$pageHeaderSubtitle = $isEditMode ? 'Update resident information and documents.' : 'Register a new resident in the system.';

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageHeaderTitle, $pageHeaderSubtitle);
?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($schemaAlerts)): ?>
            <?php foreach ($schemaAlerts as $schemaAlert): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($schemaAlert); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-card">
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ($residentData['first_name'] ?? '')); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ($residentData['last_name'] ?? '')); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender">
                                <option value="">Select Gender</option>
                                <?php $genderValue = $_POST['gender'] ?? ($residentData['gender'] ?? ''); ?>
                                <option value="male" <?php echo ($genderValue === 'male') ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($genderValue === 'female') ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo ($genderValue === 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="birth_date" class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" id="birth_date" name="birth_date" value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ($residentData['birth_date'] ?? '')); ?>">
                        </div>
                        <div class="col-12">
                            <label for="quick_address" class="form-label">Quick Address *</label>
                            <textarea class="form-control" id="quick_address" name="quick_address" rows="3" placeholder="Blk 5 Lot 12, Purok Mabini, Barangay Malinis" required><?php echo htmlspecialchars($_POST['quick_address'] ?? ($residentData['address'] ?? '')); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label">Mobile Number</label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number" value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ($residentData['contact_number'] ?? '')); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="residency_status" class="form-label">Residency Status</label>
                            <?php $residencyValue = $_POST['residency_status'] ?? ($residentData['residency_status'] ?? 'Permanent'); ?>
                            <select class="form-select" id="residency_status" name="residency_status">
                                <option value="Permanent" <?php echo ($residencyValue === 'Permanent') ? 'selected' : ''; ?>>Permanent</option>
                                <option value="Temporary" <?php echo ($residencyValue === 'Temporary') ? 'selected' : ''; ?>>Temporary</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Resident Photo (optional)</label>
                            <button type="button" id="takePhotoBtn" class="btn btn-outline-primary">Take Photo</button>
                            <input type="file" id="photo" name="photo" accept="image/*" style="display: none;">
                            <div id="cameraContainer" style="display: none; margin-top: 10px;">
                                <video id="video" width="320" height="240" autoplay style="border: 1px solid #ccc;"></video>
                                <br>
                                <button type="button" id="captureBtn" class="btn btn-success mt-2">Capture Photo</button>
                                <button type="button" id="retakeBtn" class="btn btn-secondary mt-2" style="display: none;">Retake</button>
                                <canvas id="canvas" style="display: none;"></canvas>
                            </div>
                            <div class="form-text">JPG, PNG, or GIF up to 5MB. Or take a photo using your camera.</div>
                        </div>
                        <div class="col-md-6 d-flex align-items-center">
                            <div id="photoPreview" style="display: none;">
                                <img id="previewImg" src="" alt="Captured Photo" class="img-fluid rounded" style="max-width: 200px;">
                                <div class="small text-muted mt-2">Captured photo</div>
                            </div>
                            <?php $existingPhoto = $photoPath ?? ($residentData['photo_path'] ?? ''); ?>
                            <?php if (!empty($existingPhoto)): ?>
                            <div class="resident-photo-preview">
                                <img src="<?php echo BASE_URL . htmlspecialchars($existingPhoto); ?>" alt="Resident Photo" class="img-fluid rounded">
                                <div class="small text-muted mt-2">Current photo</div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($isEditMode): ?>
                        <div class="col-12 text-muted small">
                            <i class="fas fa-info-circle me-1"></i>Leave fields blank to retain existing values. Uploading a new photo will replace the current one.
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="text-end mt-4">
                        <a href="<?php echo BASE_URL; ?>admin/residents.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $isEditMode ? 'Update Resident' : 'Save Resident'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <script>
            const takePhotoBtn = document.getElementById('takePhotoBtn');
            const cameraContainer = document.getElementById('cameraContainer');
            const video = document.getElementById('video');
            const captureBtn = document.getElementById('captureBtn');
            const retakeBtn = document.getElementById('retakeBtn');
            const canvas = document.getElementById('canvas');
            const photoInput = document.getElementById('photo');
            const photoPreview = document.getElementById('photoPreview');
            const previewImg = document.getElementById('previewImg');

            let stream;

            takePhotoBtn.addEventListener('click', () => {
                cameraContainer.style.display = 'block';
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(s => {
                        stream = s;
                        video.srcObject = stream;
                    })
                    .catch(err => {
                        alert('Camera access denied or not available.');
                    });
            });

            captureBtn.addEventListener('click', () => {
                const context = canvas.getContext('2d');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                const dataUrl = canvas.toDataURL('image/jpeg');
                previewImg.src = dataUrl;
                photoPreview.style.display = 'block';
                cameraContainer.style.display = 'none';
                // Stop stream
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                // Convert dataUrl to blob and set to input
                fetch(dataUrl)
                    .then(res => res.blob())
                    .then(blob => {
                        const file = new File([blob], 'captured_photo.jpg', { type: 'image/jpeg' });
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        photoInput.files = dt.files;
                    });
                captureBtn.style.display = 'none';
                retakeBtn.style.display = 'inline-block';
            });

            retakeBtn.addEventListener('click', () => {
                photoPreview.style.display = 'none';
                photoInput.value = '';
                photoInput.files = new DataTransfer().files; // Clear files
                captureBtn.style.display = 'inline-block';
                retakeBtn.style.display = 'none';
                // Restart camera
                cameraContainer.style.display = 'block';
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(s => {
                        stream = s;
                        video.srcObject = stream;
                    });
            });
        </script>

<?php renderAdminFooter(); ?>
