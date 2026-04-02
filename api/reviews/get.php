<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

// Optional: Can be called without auth for public reviews
$apartment_id = isset($_GET['apartment_id']) ? intval($_GET['apartment_id']) : null;

if (!$apartment_id) {
    sendResponse('error', 'Apartment ID is required', null, 400);
}

// ===== GET REVIEWS FOR APARTMENT =====
$query = "SELECT * FROM reviews 
          WHERE apartment_id = ?
          ORDER BY created_at DESC";

$stmt = $conn->prepare($query);

if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('i', $apartment_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = [];

while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}

$stmt->close();

sendResponse('success', 'Reviews retrieved', $reviews);

$conn->close();
?>