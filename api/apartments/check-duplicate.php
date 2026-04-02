<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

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

if (!isset($data['title']) || !isset($data['location'])) {
    sendResponse('error', 'Missing title or location', null, 400);
}

$title = trim($data['title']);
$location = trim($data['location']);
$exclude_id = isset($data['exclude_apartment_id']) ? intval($data['exclude_apartment_id']) : null;

if (strlen($title) < 3 || strlen($location) < 3) {
    sendResponse('error', 'Title and location must be at least 3 characters', null, 400);
}

// ===== CHECK FOR DUPLICATES =====
// Look for exact or similar matches
$query = "SELECT id, title, location FROM apartments 
          WHERE landlord_id = ? 
          AND (LOWER(title) = LOWER(?) 
               OR (LOWER(title) LIKE LOWER(?) AND LOWER(location) = LOWER(?)))";

if ($exclude_id) {
    $query .= " AND id != ?";
}

$query .= " LIMIT 10";

$stmt = $conn->prepare($query);

if (!$stmt) {
    sendResponse('error', 'Database error', null, 500);
}

if ($exclude_id) {
    $searchTerm = '%' . $title . '%';
    $stmt->bind_param('issi', $landlord_id, $title, $searchTerm, $location, $exclude_id);
} else {
    $searchTerm = '%' . $title . '%';
    $stmt->bind_param('isss', $landlord_id, $title, $searchTerm, $location);
}

$stmt->execute();
$result = $stmt->get_result();
$duplicates = [];

while ($row = $result->fetch_assoc()) {
    $duplicates[] = $row;
}
$stmt->close();

$has_duplicates = count($duplicates) > 0;

sendResponse('success', 'Duplicate check complete', [
    'has_duplicates' => $has_duplicates,
    'duplicate_count' => count($duplicates),
    'duplicates' => $duplicates,
    'warning' => $has_duplicates ? 'Similar apartments found. Please verify before uploading.' : null
]);

$conn->close();
?>