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

if (empty($input['user_id']) || empty($input['otp'])) {
    sendResponse('error', 'User ID and OTP required', null, 400);
    exit();
}

try {
    $user_id = intval($input['user_id']);
    $otp = trim($input['otp']);
    
    // Verify OTP
    $verifyQuery = "SELECT id FROM landlord_profiles 
                    WHERE user_id = ? 
                    AND phone_verification_code = ? 
                    AND phone_verification_expires > NOW()";
    
    $verifyStmt = $conn->prepare($verifyQuery);
    $verifyStmt->bind_param('is', $user_id, $otp);
    $verifyStmt->execute();
    $verifyResult = $verifyStmt->get_result();
    
    if ($verifyResult->num_rows === 0) {
        $verifyStmt->close();
        sendResponse('error', 'Invalid or expired OTP', null, 400);
        exit();
    }
    $verifyStmt->close();
    
    // Update verification status
    $updateQuery = "UPDATE landlord_profiles 
                    SET phone_verified = 1, 
                        phone_verified_at = NOW(),
                        phone_verification_code = NULL,
                        phone_verification_expires = NULL
                    WHERE user_id = ?";
    
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param('i', $user_id);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Log audit
    $logQuery = "INSERT INTO verification_audit_log (landlord_id, verification_type, action, status, ip_address) 
                 VALUES (?, 'phone', 'verify_otp', 'verified', ?)";
    $logStmt = $conn->prepare($logQuery);
    $ip = $_SERVER['REMOTE_ADDR'];
    $logStmt->bind_param('is', $user_id, $ip);
    $logStmt->execute();
    $logStmt->close();
    
    sendResponse('success', 'Phone verified successfully', null, 200);
} catch (Exception $e) {
    logError('Phone confirmation error: ' . $e->getMessage());
    sendResponse('error', 'Server error', null, 500);
}

$conn->close();
?>