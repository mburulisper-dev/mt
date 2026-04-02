<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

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

if (!isset($data['name']) || !isset($data['content'])) {
    sendResponse('error', 'Missing name or content', null, 400);
}

$name = trim($data['name']);
$content = trim($data['content']);

if (strlen($name) < 3 || strlen($content) < 5) {
    sendResponse('error', 'Name must be 3+ chars, content must be 5+ chars', null, 400);
}

$insertQuery = "INSERT INTO message_templates (landlord_id, name, content) 
                VALUES (?, ?, ?)";

$stmt = $conn->prepare($insertQuery);
$stmt->bind_param('iss', $landlord_id, $name, $content);

if ($stmt->execute()) {
    $id = $stmt->insert_id;
    $stmt->close();
    sendResponse('success', 'Template created', ['template_id' => $id, 'name' => $name]);
} else {
    $stmt->close();
    sendResponse('error', 'Failed to create template', null, 500);
}

$conn->close();
?>