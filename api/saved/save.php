<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

// ===== VERIFY AUTHENTICATION =====
$user = requireAuth();

// ===== VERIFY USER IS STUDENT =====
if ($user['user_type'] !== 'student') {
    sendResponse('error', 'Only students can save apartments', null, 403);
}

$input = getJsonInput();

if (!isset($input['apartment_id'])) {
    sendResponse('error', 'Apartment ID is required', null, 400);
}

$student_id = $user['user_id'];
$apartment_id = intval($input['apartment_id']);

// ===== VERIFY APARTMENT EXISTS =====
$apartmentQuery = "SELECT id FROM apartments WHERE id = ? LIMIT 1";
$apartmentStmt = $conn->prepare($apartmentQuery);
$apartmentStmt->bind_param('i', $apartment_id);
$apartmentStmt->execute();
$apartmentResult = $apartmentStmt->get_result();

if ($apartmentResult->num_rows === 0) {
    $apartmentStmt->close();
    sendResponse('error', 'Apartment not found', null, 404);
}

$apartmentStmt->close();

// ===== PREVENT DUPLICATE SAVES =====
// Student cannot save same apartment twice
$checkQuery = "SELECT id FROM saved_apartments WHERE student_id = ? AND apartment_id = ? LIMIT 1";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('ii', $student_id, $apartment_id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    $checkStmt->close();
    sendResponse('error', 'Apartment already saved', null, 409);
}

$checkStmt->close();

// ===== SAVE APARTMENT =====
$insertQuery = "INSERT INTO saved_apartments (student_id, apartment_id) VALUES (?, ?)";
$insertStmt = $conn->prepare($insertQuery);

if (!$insertStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$insertStmt->bind_param('ii', $student_id, $apartment_id);

if (!$insertStmt->execute()) {
    logError('Save failed: ' . $insertStmt->error);
    $insertStmt->close();
    sendResponse('error', 'Failed to save apartment', null, 500);
}

$saved_id = $insertStmt->insert_id;
$insertStmt->close();

sendResponse('success', 'Apartment saved successfully', ['saved_id' => $saved_id], 201);

$conn->close();
?>