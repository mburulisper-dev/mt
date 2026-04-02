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
require_once '../../includes/Email.php';

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['email'])) {
    http_response_code(400);
    sendResponse('error', 'Email is required', null, 400);
    exit();
}

try {
    $email = filter_var($input['email'], FILTER_SANITIZE_EMAIL);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        sendResponse('error', 'Invalid email format', null, 400);
        exit();
    }
    
    // Generate 6-digit verification code
    $verification_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 minutes'));
    
    // Create temporary storage for email verification (before user is created)
    // Insert or update email verification record
    $checkQuery = "SELECT id FROM email_verifications WHERE email = ?";
    $checkStmt = $conn->prepare($checkQuery);
    if (!$checkStmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    $checkStmt->bind_param('s', $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $checkStmt->close();
    
    if ($checkResult->num_rows > 0) {
        // Update existing
        $updateQuery = "UPDATE email_verifications 
                        SET code = ?, expires_at = ?, created_at = NOW()
                        WHERE email = ?";
        $updateStmt = $conn->prepare($updateQuery);
        if (!$updateStmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        $updateStmt->bind_param('sss', $verification_code, $expires_at, $email);
        $updateStmt->execute();
        $updateStmt->close();
    } else {
        // Insert new
        $insertQuery = "INSERT INTO email_verifications (email, code, created_at, expires_at) 
                        VALUES (?, ?, NOW(), ?)";
        $insertStmt = $conn->prepare($insertQuery);
        if (!$insertStmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        $insertStmt->bind_param('sss', $email, $verification_code, $expires_at);
        $insertStmt->execute();
        $insertStmt->close();
    }
    
    // Send email with verification code
    $email_service = new Email();
    $email_sent = $email_service->sendEmailVerification($email, $verification_code);
    
    if ($email_sent) {
        sendResponse('success', 'Verification code sent to email', ['expires_in' => 1800], 200);
    } else {
        http_response_code(500);
        sendResponse('error', 'Failed to send email', null, 500);
    }
} catch (Exception $e) {
    logError('Email verification error: ' . $e->getMessage());
    http_response_code(500);
    sendResponse('error', 'Server error: ' . $e->getMessage(), null, 500);
}

$conn->close();
?>