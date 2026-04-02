<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validate.php';

enableCORS();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = requireAuth();
    $user_id = $user['user_id'];
    
    $query = "SELECT id, fullname, email, phone, title, user_type, created_at FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        logError('Prepare failed: ' . $conn->error);
        sendResponse('error', 'Database error', null, 500);
    }
    
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        sendResponse('error', 'User not found', null, 404);
    }
    
    $userData = $result->fetch_assoc();
    $stmt->close();
    
    sendResponse('success', 'Profile retrieved', $userData);

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $user = requireAuth();
    $user_id = $user['user_id'];
    
    $input = getJsonInput();
    $updateFields = [];
    $types = '';
    $params = [];
    
    if (isset($input['fullname']) && validateFullName($input['fullname'])) {
        $fullname = escapeString($conn, sanitize($input['fullname']));
        $updateFields[] = "fullname = ?";
        $types .= 's';
        $params[] = $fullname;
    }
    
    if (isset($input['phone']) && validatePhone($input['phone'])) {
        $phone = escapeString($conn, sanitize($input['phone']));
        $updateFields[] = "phone = ?";
        $types .= 's';
        $params[] = $phone;
    }
    
    if (empty($updateFields)) {
        sendResponse('error', 'No valid fields to update', null, 400);
    }
    
    $updateFields[] = "updated_at = NOW()";
    $updateQuery = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
    
    $updateStmt = $conn->prepare($updateQuery);
    
    if (!$updateStmt) {
        logError('Prepare failed: ' . $conn->error);
        sendResponse('error', 'Database error', null, 500);
    }
    
    $types .= 'i';
    $params[] = $user_id;
    
    $updateStmt->bind_param($types, ...$params);
    
    if (!$updateStmt->execute()) {
        logError('Profile update failed: ' . $updateStmt->error);
        $updateStmt->close();
        sendResponse('error', 'Failed to update profile', null, 500);
    }
    
    $updateStmt->close();
    sendResponse('success', 'Profile updated successfully');

} else {
    sendResponse('error', 'Method not allowed', null, 405);
}

$conn->close();
?>