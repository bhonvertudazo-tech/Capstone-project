<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'BISN_db');

// Application Configuration
define('APP_NAME', 'Barangay Information System');
define('APP_VERSION', '1.0.0');

$__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : null;
$__appDir = realpath(__DIR__);
$__basePath = '/';

if ($__docRoot && $__appDir && stripos($__appDir, $__docRoot) === 0) {
    $__relative = substr($__appDir, strlen($__docRoot));
    $__relative = str_replace('\\', '/', $__relative);
    $__basePath = '/' . trim($__relative, '/') . '/';
}

$__isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$__scheme = $__isHttps ? 'https://' : 'http://';
$__host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

define('BASE_URL', $__scheme . $__host . $__basePath);

// Session Configuration
define('SESSION_LIFETIME', 86400); // 24 hours

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');

define('SMTP_USER', 'bisn.management@gmail.com');
define('SMTP_PASS', 'lrvy uarw uxah zixy');
define('MAIL_FROM', 'bisn.management@gmail.com');
define('MAIL_FROM_NAME', 'BISN');
define('ADMIN_EMAIL', 'bisn.management@gmail.com'); // Email for login notifications

// Security Configuration
define('HASH_ALGO', PASSWORD_DEFAULT);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// File Upload Configuration
define('MAX_FILE_SIZE', 5242880); // 5MB
define('UPLOAD_PATH', 'uploads/');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Manila');

// Database Connection
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    
    public $conn;
    
    public function __construct() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->dbname . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->user, $this->pass);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
}

// Helper Functions
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

function hasRole($role) {
    return getUserRole() === $role;
}

function isAdmin() {
    return hasRole('admin');
}

function isStaff() {
    return hasRole('staff');
}

function isResident() {
    return hasRole('resident');
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireRole($required_role) {
    requireLogin();
    if (!hasRole($required_role)) {
        $_SESSION['error'] = "Access denied. Insufficient privileges.";
        redirect('dashboard.php');
    }
}

function logActivity($user_id, $action, $module, $details = '') {
    try {
        $db = new Database();
        $conn = $db->conn;
        
        $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, module, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $module, $details, $_SERVER['REMOTE_ADDR']]);
    } catch(PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

function showAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

function sendEmail($to, $subject, $htmlBody, $textBody = '') {
    if (!SMTP_HOST || !SMTP_USER || !SMTP_PASS) {
        error_log('Email not sent: SMTP is not configured (check SMTP_HOST/SMTP_USER/SMTP_PASS in config.php)');
        return false;
    }

    $smtpPass = preg_replace('/\s+/', '', (string) SMTP_PASS);
    if ($smtpPass === '') {
        error_log('Email not sent: SMTP_PASS is empty after trimming whitespace');
        return false;
    }

    $mailerBase = __DIR__ . '/PHPMailer/PHPMailer/src/';
    if (!is_dir($mailerBase)) {
        error_log('PHPMailer folder not found: ' . $mailerBase);
        return false;
    }

    require_once $mailerBase . 'Exception.php';
    require_once $mailerBase . 'PHPMailer.php';
    require_once $mailerBase . 'SMTP.php';

    $mail = null;

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port = (int) SMTP_PORT;

        $fromEmail = MAIL_FROM ? MAIL_FROM : SMTP_USER;
        $fromName = MAIL_FROM_NAME ? MAIL_FROM_NAME : APP_NAME;

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $textBody ? $textBody : strip_tags($htmlBody);

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $extra = ($mail && isset($mail->ErrorInfo) && $mail->ErrorInfo) ? (' | ' . $mail->ErrorInfo) : '';
        error_log('Email send error: ' . $e->getMessage() . $extra);
        return false;
    } catch (\Exception $e) {
        $extra = ($mail && isset($mail->ErrorInfo) && $mail->ErrorInfo) ? (' | ' . $mail->ErrorInfo) : '';
        error_log('Email send error: ' . $e->getMessage() . $extra);
        return false;
    }
}

function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'M d, Y h:i A') {
    return date($format, strtotime($datetime));
}

function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'processing' => '<span class="badge bg-info">Processing</span>',
        'approved' => '<span class="badge bg-success">Approved</span>',
        'released' => '<span class="badge bg-primary">Released</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        'open' => '<span class="badge bg-warning">Open</span>',
        'investigating' => '<span class="badge bg-info">Investigating</span>',
        'resolved' => '<span class="badge bg-success">Resolved</span>',
        'closed' => '<span class="badge bg-secondary">Closed</span>',
        'active' => '<span class="badge bg-success">Active</span>',
        'inactive' => '<span class="badge bg-secondary">Inactive</span>'
    ];
    
    return isset($badges[$status]) ? $badges[$status] : '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
}

// Start session
session_start();
?>
