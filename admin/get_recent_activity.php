<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

try {
    $db = new Database();
    $conn = $db->conn;

    // Get recent activity from activity_logs
    $stmt = $conn->prepare("
        SELECT 
            al.action,
            al.details,
            al.created_at,
            COALESCE(u.full_name, 'Unknown User') as full_name
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formattedActivities = [];
    foreach ($activities as $activity) {
        $formattedActivities[] = [
            'action' => htmlspecialchars($activity['action']),
            'details' => htmlspecialchars($activity['details'] ?? ''),
            'time' => date('M j, Y H:i', strtotime($activity['created_at'])),
            'user' => htmlspecialchars($activity['full_name'] ?? 'Unknown')
        ];
    }

    echo json_encode($formattedActivities);

} catch(PDOException $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>
