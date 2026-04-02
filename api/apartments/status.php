<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('PUT');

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

// ===== VALIDATE INPUT =====
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['apartment_id']) || !isset($data['status'])) {
    sendResponse('error', 'Missing apartment_id or status', null, 400);
}

$apartment_id = intval($data['apartment_id']);
$status = $data['status'];

$allowed_statuses = ['available', 'rented', 'maintenance', 'coming_soon'];
if (!in_array($status, $allowed_statuses)) {
    sendResponse('error', 'Invalid status. Allowed: available, rented, maintenance, coming_soon', null, 400);
}

// ===== VERIFY APARTMENT BELONGS TO LANDLORD =====
$checkQuery = "SELECT id, status as old_status FROM apartments WHERE id = ? AND landlord_id = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('ii', $apartment_id, $landlord_id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    $checkStmt->close();
    sendResponse('error', 'Apartment not found or unauthorized', null, 404);
}

$oldStatusRow = $checkResult->fetch_assoc();
$checkStmt->close();

// ===== UPDATE STATUS =====
$updateQuery = "UPDATE apartments SET status = ? WHERE id = ?";
$updateStmt = $conn->prepare($updateQuery);

if (!$updateStmt) {
    sendResponse('error', 'Database error', null, 500);
}

$updateStmt->bind_param('si', $status, $apartment_id);

if ($updateStmt->execute()) {
    $updateStmt->close();
    
    sendResponse('success', 'Apartment status updated', [
        'apartment_id' => $apartment_id,
        'old_status' => $oldStatusRow['old_status'],
        'new_status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ]);
} else {
    $updateStmt->close();
    sendResponse('error', 'Failed to update status', null, 500);
}

$conn->close();
?>