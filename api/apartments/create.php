<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validate.php';

enableCORS();
requireMethod('POST');

$user = requireAuth();

if ($user['user_type'] !== 'landlord') {
    sendResponse('error', 'Only landlords can create apartments', null, 403);
}

$input = getJsonInput();

// Validate input
if (!isset($input['title']) || !validateApartmentTitle($input['title'])) {
    sendResponse('error', 'Invalid title', null, 400);
}

if (!isset($input['location']) || !validateLocation($input['location'])) {
    sendResponse('error', 'Invalid location', null, 400);
}

if (!isset($input['price']) || !validatePrice($input['price'])) {
    sendResponse('error', 'Invalid price', null, 400);
}

if (!isset($input['room_type']) || !validateRoomType($input['room_type'])) {
    sendResponse('error', 'Invalid room type', null, 400);
}

if (!isset($input['image_path'])) {
    sendResponse('error', 'Image path is required', null, 400);
}

$title = escapeString($conn, sanitize($input['title']));
$location = escapeString($conn, sanitize($input['location']));
$price = floatval($input['price']);
$room_type = escapeString($conn, sanitize($input['room_type']));
$image_path = escapeString($conn, sanitize($input['image_path']));
$description = isset($input['description']) ? escapeString($conn, sanitize($input['description'])) : '';
$landlord_id = $user['user_id'];

// Insert apartment
$query = "INSERT INTO apartments (landlord_id, title, location, price, room_type, image_path, description) 
          VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($query);

if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('issdsss', $landlord_id, $title, $location, $price, $room_type, $image_path, $description);

if (!$stmt->execute()) {
    logError('Apartment creation failed: ' . $stmt->error);
    $stmt->close();
    sendResponse('error', 'Failed to create apartment', null, 500);
}

$apartment_id = $stmt->insert_id;
$stmt->close();

// Insert amenities if provided
if (isset($input['amenities']) && is_array($input['amenities'])) {
    $amenQuery = "INSERT INTO amenities (apartment_id, amenity_name) VALUES (?, ?)";
    $amenStmt = $conn->prepare($amenQuery);
    
    if ($amenStmt) {
        foreach ($input['amenities'] as $amenity) {
            $amenityName = escapeString($conn, sanitize($amenity));
            $amenStmt->bind_param('is', $apartment_id, $amenityName);
            $amenStmt->execute();
        }
        $amenStmt->close();
    }
}

sendResponse('success', 'Apartment created successfully', [
    'apartment_id' => $apartment_id,
    'created_at' => date('Y-m-d H:i:s')
], 201);

$conn->close();
?>