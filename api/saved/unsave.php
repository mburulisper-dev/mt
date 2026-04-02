<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('DELETE');

// ===== VERIFY AUTHENTICATION =====
$user = requireAuth();

$input = getJsonInput();

if (!isset($input['apartment_id'])) {
    sendResponse('error', 'Apartment ID is required', null, 400);
}

$student_id = $user['user_id'];
$apartment_id = intval($input['apartment_id']);

// ===== DELETE SAVED APARTMENT =====
$deleteQuery = "DELETE FROM saved_apartments WHERE student_id = ? AND apartment_id = ?";
$deleteStmt = $conn->prepare($deleteQuery);

if (!$deleteStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$deleteStmt->bind_param('ii', $student_id, $apartment_id);

if (!$deleteStmt->execute()) {
    logError('Unsave failed: ' . $deleteStmt->error);
    $deleteStmt->close();
    sendResponse('error', 'Failed to unsave apartment', null, 500);
}

$deleteStmt->close();

sendResponse('success', 'Apartment removed from saved');

$conn->close();
?>