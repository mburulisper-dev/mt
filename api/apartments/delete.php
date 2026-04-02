<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';

enableCORS();
requireMethod('DELETE');

$user = requireAuth();

if ($user['user_type'] !== 'landlord') {
    sendResponse('error', 'Only landlords can delete apartments', null, 403);
}

$input = getJsonInput();

if (!isset($input['id'])) {
    sendResponse('error', 'Apartment ID is required', null, 400);
}

$apartment_id = intval($input['id']);

$checkQuery = "SELECT id, landlord_id, image_path FROM apartments WHERE id = ? LIMIT 1";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('i', $apartment_id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    $checkStmt->close();
    sendResponse('error', 'Apartment not found', null, 404);
}

$apartment = $checkResult->fetch_assoc();
$checkStmt->close();

if ($apartment['landlord_id'] != $user['user_id']) {
    sendResponse('error', 'Unauthorized', null, 403);
}

if ($apartment['image_path'] && $apartment['image_path'] !== 'default.jpg' && file_exists(UPLOAD_DIR . $apartment['image_path'])) {
    unlink(UPLOAD_DIR . $apartment['image_path']);
}

$deleteQuery = "DELETE FROM apartments WHERE id = ?";
$deleteStmt = $conn->prepare($deleteQuery);
$deleteStmt->bind_param('i', $apartment_id);

if (!$deleteStmt->execute()) {
    logError('Delete failed: ' . $deleteStmt->error);
    $deleteStmt->close();
    sendResponse('error', 'Failed to delete apartment', null, 500);
}

$deleteStmt->close();

sendResponse('success', 'Apartment deleted successfully', ['apartment_id' => $apartment_id]);

$conn->close();
?>