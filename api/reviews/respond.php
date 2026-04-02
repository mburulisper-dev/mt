<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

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

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['review_id']) || !isset($data['response'])) {
    sendResponse('error', 'Missing review_id or response', null, 400);
}

$review_id = intval($data['review_id']);
$response_text = trim($data['response']);

if (strlen($response_text) < 5) {
    sendResponse('error', 'Response must be at least 5 characters', null, 400);
}

$checkQuery = "SELECT r.id FROM reviews r
               JOIN apartments a ON r.apartment_id = a.id
               WHERE r.id = ? AND a.landlord_id = ?";

$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param('ii', $review_id, $landlord_id);
$checkStmt->execute();

if ($checkStmt->get_result()->num_rows === 0) {
    $checkStmt->close();
    sendResponse('error', 'Review not found', null, 404);
}
$checkStmt->close();

$updateQuery = "UPDATE reviews SET landlord_response = ?, response_date = NOW() WHERE id = ?";
$updateStmt = $conn->prepare($updateQuery);
$updateStmt->bind_param('si', $response_text, $review_id);

if ($updateStmt->execute()) {
    $updateStmt->close();
    sendResponse('success', 'Response added', ['review_id' => $review_id]);
} else {
    $updateStmt->close();
    sendResponse('error', 'Failed', null, 500);
}

$conn->close();
?>