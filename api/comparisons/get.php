<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

error_log('=== COMPARISON GET REQUEST ===');
error_log('GET params: ' . json_encode($_GET));

require_once __DIR__ . '/../../config/database.php';

try {
    if (!isset($_GET['user_id'])) {
        error_log('ERROR: Missing user_id');
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Missing user_id parameter'
        ]);
        exit;
    }
    
    $user_id = intval($_GET['user_id']);
    error_log('user_id: ' . $user_id);
    
    // Check table exists
    $table_check = "SHOW TABLES LIKE 'apartment_comparisons'";
    $table_result = $conn->query($table_check);
    error_log('Table exists: ' . ($table_result->num_rows > 0 ? 'YES' : 'NO'));
    
    // Check if records exist for user
    $count_query = "SELECT COUNT(*) as cnt FROM apartment_comparisons WHERE user_id = ?";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param('i', $user_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $count_row = $count_result->fetch_assoc();
    error_log('Comparisons for user ' . $user_id . ': ' . $count_row['cnt']);
    $count_stmt->close();
    
    // ✅ FIXED: Only select columns that actually exist
    $query = "SELECT a.id, a.title, a.location, a.price, a.room_type, a.image_path, a.created_at
              FROM apartment_comparisons ac
              JOIN apartments a ON ac.apartment_id = a.id
              WHERE ac.user_id = ?
              ORDER BY ac.created_at DESC
              LIMIT 3";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare error: " . $conn->error);
    }
    
    $stmt->bind_param('i', $user_id);
    if (!$stmt->execute()) {
        throw new Exception("Execute error: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    $apartments = [];
    while ($row = $result->fetch_assoc()) {
        // ✅ Amenities removed since column doesn't exist
        $apartments[] = [
            'id' => intval($row['id']),
            'title' => $row['title'],
            'location' => $row['location'],
            'price' => intval($row['price']),
            'room_type' => $row['room_type'],
            'image_path' => $row['image_path'],
            'amenities' => [], // Empty array since column doesn't exist
            'created_at' => $row['created_at']
        ];
    }
    
    error_log('Returned apartments: ' . count($apartments));
    
    $stmt->close();
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => [
            'apartments' => $apartments,
            'count' => count($apartments)
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log('ERROR: ' . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>