<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

$user = requireAuth();

if ($user['user_type'] !== 'student') {
    sendResponse('error', 'Only students can view saved apartments', null, 403);
}

$student_id = $user['user_id'];

// Get all saved apartments
$query = "SELECT a.* FROM apartments a
          INNER JOIN saved_apartments sa ON a.id = sa.apartment_id
          WHERE sa.student_id = ?
          ORDER BY sa.created_at DESC";

$stmt = $conn->prepare($query);

if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();
$saved = [];

while ($row = $result->fetch_assoc()) {
    // Get amenities for each apartment
    $amenQuery = "SELECT amenity_name FROM amenities WHERE apartment_id = ?";
    $amenStmt = $conn->prepare($amenQuery);
    $amenStmt->bind_param('i', $row['id']);
    $amenStmt->execute();
    $amenResult = $amenStmt->get_result();
    $amenities = [];
    
    while ($amenity = $amenResult->fetch_assoc()) {
        $amenities[] = $amenity['amenity_name'];
    }
    
    $amenStmt->close();
    $row['amenities'] = $amenities;
    $saved[] = $row;
}

$stmt->close();

sendResponse('success', 'Saved apartments retrieved', $saved);

$conn->close();
?>