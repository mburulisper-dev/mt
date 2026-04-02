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
if (!isset($input['student_id']) || !isset($input['apartment_id'])) {
    sendResponse('error', 'Missing student_id or apartment_id', null, 400);
}

$student_id = intval($input['student_id']);
$apartment_id = intval($input['apartment_id']);
$landlord_id = $user['user_id'];

// ===== VERIFY APARTMENT BELONGS TO LANDLORD =====
$apartmentQuery = "SELECT id FROM apartments WHERE id = ? AND landlord_id = ? LIMIT 1";
$apartmentStmt = $conn->prepare($apartmentQuery);

if (!$apartmentStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$apartmentStmt->bind_param('ii', $apartment_id, $landlord_id);
$apartmentStmt->execute();
$apartmentResult = $apartmentStmt->get_result();

if ($apartmentResult->num_rows === 0) {
    $apartmentStmt->close();
    sendResponse('error', 'Apartment not found or unauthorized', null, 403);
}

$apartmentStmt->close();

// ===== DELETE ALL MESSAGES FOR THIS CONVERSATION =====
$deleteQuery = "DELETE FROM messages 
                WHERE sender_id = ? 
                AND apartment_id = ? 
                AND receiver_id = ?";

$deleteStmt = $conn->prepare($deleteQuery);

if (!$deleteStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$deleteStmt->bind_param('iii', $student_id, $apartment_id, $landlord_id);

if (!$deleteStmt->execute()) {
    logError('Delete failed: ' . $deleteStmt->error);
    $deleteStmt->close();
    sendResponse('error', 'Failed to delete conversation', null, 500);
}

$deleted_count = $deleteStmt->affected_rows;
$deleteStmt->close();

sendResponse('success', 'Conversation deleted successfully', [
    'deleted_count' => $deleted_count
], 200);

$conn->close();
?>