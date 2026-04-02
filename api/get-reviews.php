<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

require_once '../config/database.php';

try {
    $query = "SELECT r.id, r.apartment_id, r.user_id, r.reviewer_name, r.rating, r.review_text, r.landlord_response, r.created_at, a.title as apartment_title
              FROM reviews r
              LEFT JOIN apartments a ON r.apartment_id = a.id
              ORDER BY r.created_at DESC";
    
    $result = $conn->query($query);
    
    $reviews = [];
    while ($row = $result->fetch_assoc()) {
        $hasResponse = !empty($row['landlord_response']);
        $reviews[] = [
            'id' => $row['id'],
            'apartmentId' => $row['apartment_id'],
            'apartment' => $row['apartment_title'] ?? 'Unknown',
            'reviewer' => $row['reviewer_name'] ?? 'Anonymous',
            'rating' => $row['rating'],
            'comment' => substr($row['review_text'] ?? '', 0, 50) . '...',
            'status' => $hasResponse ? 'replied' : 'pending',
            'createdAt' => date('Y-m-d', strtotime($row['created_at']))
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $reviews
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching reviews: ' . $e->getMessage()
    ]);
}
?>