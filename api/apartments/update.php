<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/validate.php';
require_once __DIR__ . '/../../includes/auth.php';

enableCORS();
requireMethod('PUT');

// ===== VERIFY AUTHENTICATION =====
$user = requireAuth();

// ===== VERIFY USER IS LANDLORD =====
if ($user['user_type'] !== 'landlord') {
    sendResponse('error', 'Only landlords can update apartments', null, 403);
}

$input = getJsonInput();

// ===== VERIFY APARTMENT ID PROVIDED =====
if (!isset($input['id'])) {
    sendResponse('error', 'Apartment ID is required', null, 400);
}

$apartment_id = intval($input['id']);

// ===== CHECK IF APARTMENT EXISTS AND BELONGS TO THIS LANDLORD =====
$checkQuery = "SELECT id, landlord_id FROM apartments WHERE id = ? LIMIT 1";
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

// ===== AUTHORIZATION: CHECK IF USER OWNS THIS APARTMENT =====
if ($apartment['landlord_id'] != $user['user_id']) {
    sendResponse('error', 'Unauthorized', null, 403);
}

// ===== PREPARE UPDATE FIELDS =====
// Only update fields that were sent by frontend
$updateFields = [];
$types = '';
$params = [];

if (isset($input['title']) && validateApartmentTitle($input['title'])) {
    $title = escapeString($conn, sanitize($input['title']));
    $updateFields[] = "title = ?";
    $types .= 's';
    $params[] = $title;
}

if (isset($input['location']) && validateLocation($input['location'])) {
    $location = escapeString($conn, sanitize($input['location']));
    $updateFields[] = "location = ?";
    $types .= 's';
    $params[] = $location;
}

if (isset($input['price']) && validatePrice($input['price'])) {
    $price = floatval($input['price']);
    $updateFields[] = "price = ?";
    $types .= 'd';
    $params[] = $price;
}

if (isset($input['room_type'])) {
    $room_type = escapeString($conn, sanitize($input['room_type']));
    $updateFields[] = "room_type = ?";
    $types .= 's';
    $params[] = $room_type;
}

if (isset($input['description'])) {
    $description = escapeString($conn, sanitize($input['description']));
    $updateFields[] = "description = ?";
    $types .= 's';
    $params[] = $description;
}

// ===== VERIFY THERE ARE FIELDS TO UPDATE =====
if (empty($updateFields)) {
    sendResponse('error', 'No valid fields to update', null, 400);
}

// ===== UPDATE APARTMENT =====
$updateFields[] = "updated_at = NOW()";
$updateQuery = "UPDATE apartments SET " . implode(', ', $updateFields) . " WHERE id = ?";

$updateStmt = $conn->prepare($updateQuery);

if (!$updateStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

// Add apartment ID to parameters
$types .= 'i';
$params[] = $apartment_id;

$updateStmt->bind_param($types, ...$params);

if (!$updateStmt->execute()) {
    logError('Update failed: ' . $updateStmt->error);
    $updateStmt->close();
    sendResponse('error', 'Failed to update apartment', null, 500);
}

$updateStmt->close();

// ===== UPDATE AMENITIES IF PROVIDED =====
if (isset($input['amenities']) && is_array($input['amenities'])) {
    // Delete old amenities
    $deleteQuery = "DELETE FROM amenities WHERE apartment_id = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bind_param('i', $apartment_id);
    $deleteStmt->execute();
    $deleteStmt->close();
    
    // Insert new amenities
    foreach ($input['amenities'] as $amenity) {
        $amenity = escapeString($conn, sanitize($amenity));
        $amenityQuery = "INSERT INTO amenities (apartment_id, amenity_name) VALUES (?, ?)";
        $amenityStmt = $conn->prepare($amenityQuery);
        $amenityStmt->bind_param('is', $apartment_id, $amenity);
        $amenityStmt->execute();
        $amenityStmt->close();
    }
}

sendResponse('success', 'Apartment updated successfully', ['apartment_id' => $apartment_id]);

$conn->close();
?>