<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

// Log all incoming data
error_log('=== COMPARISON ADD REQUEST ===');
error_log('Method: ' . $_SERVER['REQUEST_METHOD']);
error_log('Content-Type: ' . $_SERVER['CONTENT_TYPE']);
error_log('Raw Input: ' . file_get_contents('php://input'));

// Read input again (file_get_contents exhausts the stream)
$input = json_decode(file_get_contents('php://input'), true);

error_log('Parsed Input: ' . json_encode($input));

try {
    // Validate input
    if (empty($input)) {
        throw new Exception('Empty request body');
    }
    
    if (!isset($input['user_id'])) {
        throw new Exception('Missing user_id field');
    }
    
    if (!isset($input['apartment_ids'])) {
        throw new Exception('Missing apartment_ids field');
    }
    
    $user_id = intval($input['user_id']);
    $apartment_ids = is_array($input['apartment_ids']) ? array_map('intval', $input['apartment_ids']) : [];
    
    error_log('Processing: user_id=' . $user_id . ', apt_count=' . count($apartment_ids));
    
    if ($user_id <= 0) {
        throw new Exception('Invalid user_id: ' . $user_id);
    }
    
    // Check if table exists
    $table_check = "SHOW TABLES LIKE 'apartment_comparisons'";
    $table_result = $conn->query($table_check);
    
    if ($table_result->num_rows == 0) {
        error_log('Table apartment_comparisons does not exist!');
        
        // Create the table
        $create_table = "CREATE TABLE apartment_comparisons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            apartment_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (apartment_id) REFERENCES apartments(id) ON DELETE CASCADE,
            UNIQUE KEY unique_comparison (user_id, apartment_id),
            INDEX idx_user_id (user_id)
        )";
        
        if (!$conn->query($create_table)) {
            throw new Exception('Failed to create table: ' . $conn->error);
        }
        error_log('Table created successfully');
    }
    
    // Validate user exists
    $user_check = "SELECT id FROM users WHERE id = ? LIMIT 1";
    $user_stmt = $conn->prepare($user_check);
    if (!$user_stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    $user_stmt->bind_param('i', $user_id);
    if (!$user_stmt->execute()) {
        throw new Exception('Execute failed: ' . $user_stmt->error);
    }
    
    $user_result = $user_stmt->get_result();
    $user_stmt->close();
    
    if ($user_result->num_rows === 0) {
        throw new Exception('User not found: ' . $user_id);
    }
    
    error_log('User validated');
    
    // Start transaction
    if (!$conn->begin_transaction()) {
        throw new Exception('Begin transaction failed: ' . $conn->error);
    }
    
    try {
        // Delete existing comparisons
        $delete_query = "DELETE FROM apartment_comparisons WHERE user_id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        if (!$delete_stmt) {
            throw new Exception('Delete prepare failed: ' . $conn->error);
        }
        
        $delete_stmt->bind_param('i', $user_id);
        if (!$delete_stmt->execute()) {
            throw new Exception('Delete execute failed: ' . $delete_stmt->error);
        }
        
        $deleted = $delete_stmt->affected_rows;
        error_log('Deleted ' . $deleted . ' existing comparisons');
        $delete_stmt->close();
        
        // Insert new comparisons
        $inserted = 0;
        if (!empty($apartment_ids)) {
            $insert_query = "INSERT INTO apartment_comparisons (user_id, apartment_id) VALUES (?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            if (!$insert_stmt) {
                throw new Exception('Insert prepare failed: ' . $conn->error);
            }
            
            foreach ($apartment_ids as $apt_id) {
                $insert_stmt->bind_param('ii', $user_id, $apt_id);
                if (!$insert_stmt->execute()) {
                    throw new Exception('Insert execute failed for apt ' . $apt_id . ': ' . $insert_stmt->error);
                }
                $inserted++;
            }
            $insert_stmt->close();
            error_log('Inserted ' . $inserted . ' new comparisons');
        }
        
        // Commit transaction
        if (!$conn->commit()) {
            throw new Exception('Commit failed: ' . $conn->error);
        }
        
        error_log('Transaction committed successfully');
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => 'Comparisons saved successfully',
            'data' => [
                'count' => count($apartment_ids),
                'inserted' => $inserted,
                'deleted' => $deleted
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log('Transaction rollback: ' . $e->getMessage());
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    $error_msg = $e->getMessage();
    error_log('ERROR: ' . $error_msg);
    
    echo json_encode([
        'status' => 'error',
        'message' => $error_msg
    ]);
}

$conn->close();
?>