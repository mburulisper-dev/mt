<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('DELETE');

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
$template_id = isset($data['template_id']) ? intval($data['template_id']) : null;

if (!$template_id) {
    sendResponse('error', 'Template ID required', null, 400);
}

// Verify template belongs to landlord
$checkQuery = "SELECT id FROM message_templates WHERE id = ? AND landlord_id = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('ii', $template_id, $landlord_id);
$checkStmt->execute();

if ($checkStmt->get_result()->num_rows === 0) {
    $checkStmt->close();
    sendResponse('error', 'Template not found', null, 404);
}
$checkStmt->close();

$deleteQuery = "DELETE FROM message_templates WHERE id = ? AND landlord_id = ?";
$deleteStmt = $conn->prepare($deleteQuery);
$deleteStmt->bind_param('ii', $template_id, $landlord_id);

if ($deleteStmt->execute()) {
    $deleteStmt->close();
    sendResponse('success', 'Template deleted', ['template_id' => $template_id]);
} else {
    $deleteStmt->close();
    sendResponse('error', 'Failed to delete template', null, 500);
}

$conn->close();
?>