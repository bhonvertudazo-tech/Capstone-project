<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

try {
    $db = new Database();
    $conn = $db->conn;

    // Get total residents
    $stmt = $conn->query("SELECT COUNT(*) as count FROM residents");
    $totalResidents = $stmt->fetch()['count'];

    // Get pending document requests (will be 0 for now since documents table doesn't exist yet)
    $pendingRequests = 0;

    // Get approved today (will be 0 for now)
    $approvedToday = 0;

    // Get new residents this month
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM residents WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stmt->execute();
    $newThisMonth = $stmt->fetch()['count'];

    echo json_encode([
        'totalResidents' => (int)$totalResidents,
        'pendingRequests' => (int)$pendingRequests,
        'approvedToday' => (int)$approvedToday,
        'newThisMonth' => (int)$newThisMonth
    ]);

} catch(PDOException $e) {
    echo json_encode([
        'totalResidents' => 0,
        'pendingRequests' => 0,
        'approvedToday' => 0,
        'newThisMonth' => 0,
        'error' => $e->getMessage()
    ]);
}
?>
