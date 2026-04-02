<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validate.php';

enableCORS();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();
$user_id = $user['user_id'];

if (!isset($input['current_password']) || !isset($input['new_password'])) {
    sendResponse('error', 'Missing required fields', null, 400);
}

if (!validatePassword($input['new_password'])) {
    sendResponse('error', 'New password must be 4-20 characters', null, 400);
}

$query = "SELECT password FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    sendResponse('error', 'User not found', null, 404);
}

$userData = $result->fetch_assoc();
$stmt->close();

if (!verifyPassword($input['current_password'], $userData['password'])) {
    sendResponse('error', 'Current password is incorrect', null, 401);
}

$newPassword = hashPassword($input['new_password']);

$updateQuery = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
$updateStmt = $conn->prepare($updateQuery);
$updateStmt->bind_param('si', $newPassword, $user_id);

if (!$updateStmt->execute()) {
    logError('Password change failed: ' . $updateStmt->error);
    $updateStmt->close();
    sendResponse('error', 'Failed to change password', null, 500);
}

$updateStmt->close();

sendResponse('success', 'Password changed successfully');

$conn->close();
?>