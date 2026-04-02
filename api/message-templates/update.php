<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('PUT');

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

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['template_id']) || !isset($data['name']) || !isset($data['content'])) {
    sendResponse('error', 'Missing template_id, name, or content', null, 400);
}

$template_id = intval($data['template_id']);
$name = trim($data['name']);
$content = trim($data['content']);

$checkQuery = "SELECT id FROM message_templates WHERE id = ? AND landlord_id = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('ii', $template_id, $landlord_id);
$checkStmt->execute();

if ($checkStmt->get_result()->num_rows === 0) {
    $checkStmt->close();
    sendResponse('error', 'Template not found', null, 404);
}
$checkStmt->close();

$updateQuery = "UPDATE message_templates SET name = ?, content = ?, updated_at = NOW() 
                WHERE id = ? AND landlord_id = ?";

$stmt = $conn->prepare($updateQuery);
$stmt->bind_param('ssii', $name, $content, $template_id, $landlord_id);

if ($stmt->execute()) {
    $stmt->close();
    sendResponse('success', 'Template updated', ['template_id' => $template_id]);
} else {
    $stmt->close();
    sendResponse('error', 'Failed to update template', null, 500);
}

$conn->close();
?>