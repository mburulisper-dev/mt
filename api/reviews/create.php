<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

// Get authorization header to extract user_id
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (empty($authHeader)) {
    sendResponse('error', 'No authorization header', null, 401);
}

if (!preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
    sendResponse('error', 'Invalid authorization format', null, 401);
}

$token = $matches[1];

// Try to decode token manually (basic parsing)
$parts = explode('.', $token);
if (count($parts) !== 3) {
    sendResponse('error', 'Invalid token format', null, 401);
}

try {
    $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
    $user_id = $payload['user_id'] ?? null;
    
    if (!$user_id) {
        sendResponse('error', 'Invalid token payload', null, 401);
    }
} catch (Exception $e) {
    sendResponse('error', 'Token decode error', null, 401);
}

// Get user info from database
$userQuery = "SELECT fullname FROM users WHERE id = ? LIMIT 1";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param('i', $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userRow = $userResult->fetch_assoc();
$userStmt->close();

$reviewer_name = $userRow['fullname'] ?? 'Anonymous';

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['apartment_id']) || !isset($data['rating']) || !isset($data['review_text'])) {
    sendResponse('error', 'Missing required fields', null, 400);
}

$apartment_id = intval($data['apartment_id']);
$rating = intval($data['rating']);
$review_text = trim($data['review_text']);

if ($rating < 1 || $rating > 5) {
    sendResponse('error', 'Rating must be between 1 and 5', null, 400);
}

if (strlen($review_text) < 10) {
    sendResponse('error', 'Review must be at least 10 characters', null, 400);
}

// Check apartment exists
$checkQuery = "SELECT id FROM apartments WHERE id = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('i', $apartment_id);
$checkStmt->execute();

if ($checkStmt->get_result()->num_rows === 0) {
    $checkStmt->close();
    sendResponse('error', 'Apartment not found', null, 404);
}
$checkStmt->close();

// Insert review with reviewer name
$insertQuery = "INSERT INTO reviews (apartment_id, user_id, reviewer_name, rating, review_text, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";

$insertStmt = $conn->prepare($insertQuery);
$insertStmt->bind_param('iisss', $apartment_id, $user_id, $reviewer_name, $rating, $review_text);

if ($insertStmt->execute()) {
    $review_id = $insertStmt->insert_id;
    $insertStmt->close();
    sendResponse('success', 'Review submitted successfully', ['review_id' => $review_id]);
} else {
    $insertStmt->close();
    sendResponse('error', 'Failed to submit review', null, 500);
}

$conn->close();
?>