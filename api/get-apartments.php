<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $query = "SELECT a.id, a.title, a.location, a.price, a.room_type, a.status, a.created_at, u.fullname as landlord_name 
              FROM apartments a 
              LEFT JOIN users u ON a.landlord_id = u.id 
              ORDER BY a.created_at DESC";
    
    $result = $conn->query($query);
    
    $apartments = [];
    while ($row = $result->fetch_assoc()) {
        $apartments[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'landlord' => $row['landlord_name'] ?? 'Unknown',
            'location' => $row['location'],
            'price' => 'KES ' . number_format($row['price']),
            'roomType' => $row['room_type'],
            'status' => $row['status'],
            'createdAt' => date('Y-m-d', strtotime($row['created_at']))
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $apartments
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching apartments: ' . $e->getMessage()
    ]);
}
?>