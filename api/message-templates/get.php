<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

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

$query = "SELECT id, name, content, created_at, updated_at 
          FROM message_templates 
          WHERE landlord_id = ? 
          ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $landlord_id);
$stmt->execute();
$result = $stmt->get_result();
$templates = [];

while ($row = $result->fetch_assoc()) {
    $templates[] = $row;
}
$stmt->close();

sendResponse('success', 'Templates retrieved', $templates);
$conn->close();
?>