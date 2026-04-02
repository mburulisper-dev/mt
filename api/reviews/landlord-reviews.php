<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

// ===== GET CURRENT LANDLORD FROM TOKEN =====
$token = getAuthToken();
if (!$token) {
    sendResponse('error', 'Unauthorized - No token', null, 401);
}

try {
    $user = decodeToken($token);
    $landlord_id = $user['user_id'];
} catch (Exception $e) {
    sendResponse('error', 'Invalid token', null, 401);
}

// ===== GET ALL REVIEWS FOR LANDLORD'S APARTMENTS =====
$query = "SELECT 
            r.id,
            r.apartment_id,
            r.rating,
            r.review_text,
            r.reviewer_name,
            r.landlord_response,
            r.response_date,
            r.created_at,
            a.title as apartment_title,
            a.location
          FROM reviews r
          JOIN apartments a ON r.apartment_id = a.id
          WHERE a.landlord_id = ?
          ORDER BY r.created_at DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('i', $landlord_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = [];

while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}
$stmt->close();

// ===== CALCULATE AVERAGE RATING =====
$avgQuery = "SELECT AVG(r.rating) as avg_rating, COUNT(r.id) as total_reviews
             FROM reviews r
             JOIN apartments a ON r.apartment_id = a.id
             WHERE a.landlord_id = ?";

$avgStmt = $conn->prepare($avgQuery);
if (!$avgStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$avgStmt->bind_param('i', $landlord_id);
$avgStmt->execute();
$avgResult = $avgStmt->get_result()->fetch_assoc();
$avgStmt->close();

$responseData = [
    'reviews' => $reviews,
    'average_rating' => $avgResult['avg_rating'] ? round($avgResult['avg_rating'], 1) : 0,
    'total_reviews' => $avgResult['total_reviews'] ?? 0,
    'rating_percentage' => $avgResult['avg_rating'] ? round(($avgResult['avg_rating'] / 5) * 100) : 0
];

sendResponse('success', 'Reviews retrieved successfully', $responseData);
$conn->close();
?>