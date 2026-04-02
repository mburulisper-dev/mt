<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

require_once '../config/database.php';

try {
    $query = "SELECT id, fullname, email, phone, user_type, verified, created_at FROM users ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = [
            'id' => $row['id'],
            'fullname' => $row['fullname'],
            'email' => $row['email'],
            'phone' => $row['phone'] ?? 'N/A',
            'userType' => $row['user_type'],
            'verified' => $row['verified'] ? 'verified' : 'unverified',
            'createdAt' => date('Y-m-d', strtotime($row['created_at']))
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $users
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching users: ' . $e->getMessage()
    ]);
}
?>