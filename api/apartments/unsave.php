<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

error_reporting(E_ALL);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        error_log('=== UNSAVE APARTMENT ===');
        $input = json_decode(file_get_contents('php://input'), true);
        error_log('Input: ' . json_encode($input));

        if (!isset($input['user_id']) || !isset($input['apartment_id'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error', 
                'message' => 'Missing user_id or apartment_id'
            ]);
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
            echo json_encode([
                'status' => 'error', 
                'message' => 'Database error: ' . $conn->error
            ]);
            exit;
        }
        
        $delete_stmt->bind_param('ii', $student_id, $apartment_id);
        
        if (!$delete_stmt->execute()) {
            error_log('Execute error: ' . $delete_stmt->error);
            http_response_code(500);
            echo json_encode([
                'status' => 'error', 
                'message' => 'Failed to unsave: ' . $delete_stmt->error
            ]);
            $delete_stmt->close();
            exit;
        }
        
        $affected_rows = $delete_stmt->affected_rows;
        $delete_stmt->close();
        
        error_log('Unsaved successfully. Rows affected: ' . $affected_rows);
        echo json_encode([
            'status' => 'success', 
            'message' => 'Apartment unsaved',
            'data' => ['deleted_count' => $affected_rows]
        ]);
        exit;
    }
    
} catch (Exception $e) {
    error_log('Exception: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>