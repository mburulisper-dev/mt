<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validate.php';

enableCORS();
requireMethod('POST');

// ===== VERIFY AUTHENTICATION =====
$user = requireAuth();

$input = getJsonInput();

// ===== VALIDATE REQUIRED FIELDS =====
if (!isset($input['receiver_id']) || !isset($input['message'])) {
    sendResponse('error', 'Missing required fields', null, 400);
}

if (strlen(trim($input['message'])) < 1) {
    sendResponse('error', 'Message cannot be empty', null, 400);
}

$sender_id = $user['user_id'];
$receiver_id = intval($input['receiver_id']);
$apartment_id = isset($input['apartment_id']) ? intval($input['apartment_id']) : null;
$message = escapeString($conn, sanitize($input['message']));

// ===== VERIFY RECEIVER EXISTS =====
$receiverQuery = "SELECT id FROM users WHERE id = ? LIMIT 1";
$receiverStmt = $conn->prepare($receiverQuery);
$receiverStmt->bind_param('i', $receiver_id);
$receiverStmt->execute();
$receiverResult = $receiverStmt->get_result();

if ($receiverResult->num_rows === 0) {
    $receiverStmt->close();
    sendResponse('error', 'Receiver not found', null, 404);
}

$receiverStmt->close();

// ===== PREVENT SELF-MESSAGING =====
if ($sender_id == $receiver_id) {
    sendResponse('error', 'Cannot message yourself', null, 400);
}

// ===== INSERT MESSAGE INTO DATABASE =====
$insertQuery = "INSERT INTO messages (sender_id, receiver_id, apartment_id, message) 
                VALUES (?, ?, ?, ?)";

$insertStmt = $conn->prepare($insertQuery);

if (!$insertStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$insertStmt->bind_param('iiis', $sender_id, $receiver_id, $apartment_id, $message);

if (!$insertStmt->execute()) {
    logError('Message send failed: ' . $insertStmt->error);
    $insertStmt->close();
    sendResponse('error', 'Failed to send message', null, 500);
}

$message_id = $insertStmt->insert_id;
$insertStmt->close();

sendResponse('success', 'Message sent successfully', [
    'message_id' => $message_id,
    'sent_at' => date('Y-m-d H:i:s')
], 201);

$conn->close();
?>