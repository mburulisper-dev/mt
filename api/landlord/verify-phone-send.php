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
require_once '../../includes/SMS.php';

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['user_id']) || empty($input['phone'])) {
    sendResponse('error', 'User ID and phone required', null, 400);
    exit();
}

try {
    $user_id = intval($input['user_id']);
    $phone = trim($input['phone']);
    
    // Validate phone format (Kenya format: +254XXXXXXXXX or 0XXXXXXXXX)
    if (!preg_match('/^(\+254|0)7\d{8}$/', $phone)) {
        sendResponse('error', 'Invalid phone format', null, 400);
        exit();
    }
    
    // Check if user exists
    $checkQuery = "SELECT id FROM users WHERE id = ? AND user_type = 'landlord'";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('i', $user_id);
    $checkStmt->execute();
    $userResult = $checkStmt->get_result();
    
    if ($userResult->num_rows === 0) {
        $checkStmt->close();
        sendResponse('error', 'User not found', null, 404);
        exit();
    }
    $checkStmt->close();
    
    // Generate 6-digit OTP
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    // Update landlord profile
    $updateQuery = "UPDATE landlord_profiles 
                    SET phone_verification_code = ?, 
                        phone_verification_expires = ?
                    WHERE user_id = ?";
    
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param('ssi', $otp, $expires_at, $user_id);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Send SMS
    $sms_service = new SMS();
    $sms_sent = $sms_service->sendOTP($phone, $otp);
    
    if ($sms_sent) {
        // Log audit
        $logQuery = "INSERT INTO verification_audit_log (landlord_id, verification_type, action, status, ip_address) 
                     VALUES (?, 'phone', 'send_otp', 'sent', ?)";
        $logStmt = $conn->prepare($logQuery);
        $ip = $_SERVER['REMOTE_ADDR'];
        $logStmt->bind_param('is', $user_id, $ip);
        $logStmt->execute();
        $logStmt->close();
        
        sendResponse('success', 'OTP sent to phone', ['expires_in' => 600], 200);
    } else {
        sendResponse('error', 'Failed to send SMS', null, 500);
    }
} catch (Exception $e) {
    logError('Phone verification error: ' . $e->getMessage());
    sendResponse('error', 'Server error', null, 500);
}

$conn->close();
?>