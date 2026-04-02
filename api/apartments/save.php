<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');

error_reporting(E_ALL);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

try {
    // ===== GET SAVED APARTMENTS =====
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        error_log('=== GET SAVED APARTMENTS ===');
        
        $student_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
        error_log('student_id: ' . ($student_id ?? 'NULL'));
        
        if (!$student_id) {
            echo json_encode(['status' => 'success', 'data' => []]);
            exit;
        }
        
        $query = "SELECT a.id, a.title, a.location, a.price, a.room_type, a.image_path, a.created_at
                  FROM saved_apartments sa
                  JOIN apartments a ON sa.apartment_id = a.id
                  WHERE sa.student_id = ?
                  ORDER BY sa.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $apartments = [];
        while ($row = $result->fetch_assoc()) {
            $apartments[] = [
                'id' => intval($row['id']),
                'title' => $row['title'],
                'location' => $row['location'],
                'price' => intval($row['price']),
                'room_type' => $row['room_type'],
                'image_path' => $row['image_path'],
                'amenities' => [],
                'created_at' => $row['created_at']
            ];
        }
        
        $stmt->close();
        echo json_encode(['status' => 'success', 'data' => $apartments]);
        exit;
    }
    
    // ===== POST SAVE APARTMENT =====
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        error_log('=== SAVE APARTMENT ===');
        $input = json_decode(file_get_contents('php://input'), true);
        error_log('Input: ' . json_encode($input));

        if (!isset($input['user_id']) || !isset($input['apartment_id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing user_id or apartment_id']);
            exit;
        }
        
        $student_id = intval($input['user_id']);
        $apartment_id = intval($input['apartment_id']);
        
        error_log("Saving - student: $student_id, apt: $apartment_id");
        
        // Check if already saved
        $check_query = "SELECT id FROM saved_apartments WHERE student_id = ? AND apartment_id = ?";
        $check_stmt = $conn->prepare($check_query);
        
        if (!$check_stmt) {
            error_log('Prepare error: ' . $conn->error);
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
            exit;
        }
        
        $check_stmt->bind_param('ii', $student_id, $apartment_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $check_stmt->close();
            echo json_encode(['status' => 'success', 'message' => 'Already saved']);
            exit;
        }
        $check_stmt->close();
        
        // Insert
        $insert_query = "INSERT INTO saved_apartments (student_id, apartment_id, created_at) VALUES (?, ?, NOW())";
        $insert_stmt = $conn->prepare($insert_query);
        
        if (!$insert_stmt) {
            error_log('Prepare error: ' . $conn->error);
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
            exit;
        }
        
        $insert_stmt->bind_param('ii', $student_id, $apartment_id);
        
        if (!$insert_stmt->execute()) {
            error_log('Execute error: ' . $insert_stmt->error);
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to save: ' . $insert_stmt->error]);
            $insert_stmt->close();
            exit;
        }
        
        $insert_stmt->close();
        error_log('Saved successfully');
        echo json_encode(['status' => 'success', 'message' => 'Saved']);
        exit;
    }
    
    // ===== DELETE UNSAVE =====
    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        error_log('=== UNSAVE APARTMENT ===');
        $input = json_decode(file_get_contents('php://input'), true);
        error_log('Input: ' . json_encode($input));

        if (!isset($input['user_id']) || !isset($input['apartment_id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing user_id or apartment_id']);
            exit;
        }
        
        $student_id = intval($input['user_id']);
        $apartment_id = intval($input['apartment_id']);
        
        error_log("Unsaving - student: $student_id, apt: $apartment_id");
        
        $delete_query = "DELETE FROM saved_apartments WHERE student_id = ? AND apartment_id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        
        if (!$delete_stmt) {
            error_log('Prepare error: ' . $conn->error);
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
            exit;
        }
        
        $delete_stmt->bind_param('ii', $student_id, $apartment_id);
        
        if (!$delete_stmt->execute()) {
            error_log('Execute error: ' . $delete_stmt->error);
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to unsave']);
            $delete_stmt->close();
            exit;
        }
        
        $delete_stmt->close();
        error_log('Unsaved successfully');
        echo json_encode(['status' => 'success', 'message' => 'Unsaved']);
        exit;
    }
    
} catch (Exception $e) {
    error_log('Exception: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
?>