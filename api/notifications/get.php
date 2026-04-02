<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

// ===== VERIFY AUTHENTICATION =====
$token = getAuthToken();
if (!$token) {
    sendResponse('error', 'Unauthorized', null, 401);
}

try {
    $user = decodeToken($token);
    $landlord_id = $user['user_id'];
} catch (Exception $e) {
    sendResponse('error', 'Invalid token', null, 401);
}

// ===== GET NOTIFICATIONS =====
$unread_only = isset($_GET['unread']) ? ($_GET['unread'] === 'true') : false;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;

$query = "SELECT 
            n.id,
            n.type,
            n.title,
            n.message,
            n.is_read,
            n.created_at,
            n.apartment_id,
            n.student_id,
            a.title as apartment_title,
            u.fullname as student_name
          FROM notifications n
          LEFT JOIN apartments a ON n.apartment_id = a.id
          LEFT JOIN users u ON n.student_id = u.id
          WHERE n.landlord_id = ?";

if ($unread_only) {
    $query .= " AND n.is_read = FALSE";
}

$query .= " ORDER BY n.created_at DESC LIMIT ?";

$stmt = $conn->prepare($query);
if (!$stmt) {
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('ii', $landlord_id, $limit);
$stmt->execute();
$result = $stmt->get_result();
$notifications = [];

while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();

// ===== GET UNREAD COUNT =====
$countQuery = "SELECT COUNT(*) as unread_count FROM notifications 
               WHERE landlord_id = ? AND is_read = FALSE";
$countStmt = $conn->prepare($countQuery);
$countStmt->bind_param('i', $landlord_id);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$countStmt->close();

sendResponse('success', 'Notifications retrieved', [
    'notifications' => $notifications,
    'unread_count' => $countResult['unread_count'] ?? 0,
    'total_count' => count($notifications)
]);

$conn->close();
?>