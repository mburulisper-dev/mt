<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['code']) || empty($input['email'])) {
    http_response_code(400);
    sendResponse('error', 'Email and code are required', null, 400);
    exit();
}

try {
    $email = filter_var($input['email'], FILTER_SANITIZE_EMAIL);
    $code = trim($input['code']);
    
    // Verify code from email_verifications table
    $verifyQuery = "SELECT id FROM email_verifications 
                    WHERE email = ? 
                    AND code = ? 
                    AND expires_at > NOW()
                    LIMIT 1";
    
    $verifyStmt = $conn->prepare($verifyQuery);
    if (!$verifyStmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    $verifyStmt->bind_param('ss', $email, $code);
    $verifyStmt->execute();
    $verifyResult = $verifyStmt->get_result();
    
    if ($verifyResult->num_rows === 0) {
        $verifyStmt->close();
        http_response_code(400);
        sendResponse('error', 'Invalid or expired verification code', null, 400);
        exit();
    }
    
    $verifyStmt->close();
    
    // Delete the used verification code
    $deleteQuery = "DELETE FROM email_verifications WHERE email = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    if ($deleteStmt) {
        $deleteStmt->bind_param('s', $email);
        $deleteStmt->execute();
        $deleteStmt->close();
    }
    
    sendResponse('success', 'Email verified successfully', [
        'email' => $email,
        'verified' => true
    ], 200);

} catch (Exception $e) {
    logError('Email confirmation error: ' . $e->getMessage());
    http_response_code(500);
    sendResponse('error', 'Server error: ' . $e->getMessage(), null, 500);
}

$conn->close();
?>