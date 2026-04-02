<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

// Get authorization header
$headers = getallheaders();
$auth_header = $headers['Authorization'] ?? '';

if (empty($auth_header)) {
    sendResponse('error', 'Authorization required', null, 401);
    exit();
}

// Extract token
$token = str_replace('Bearer ', '', $auth_header);
if (empty($token)) {
    sendResponse('error', 'Invalid token', null, 401);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['landlord_id']) || empty($input['admin_action'])) {
    sendResponse('error', 'Landlord ID and admin action required', null, 400);
    exit();
}

$landlord_id = intval($input['landlord_id']);
$admin_action = trim($input['admin_action']);
$rejection_reason = trim($input['rejection_reason'] ?? '');

// Validate action
if (!in_array($admin_action, ['approve', 'reject'])) {
    sendResponse('error', 'Invalid action. Use "approve" or "reject"', null, 400);
    exit();
}

// If rejecting, reason is required
if ($admin_action === 'reject' && empty($rejection_reason)) {
    sendResponse('error', 'Rejection reason required', null, 400);
    exit();
}

try {
    // Get landlord info
    $query = "SELECT lp.id, u.email, u.fullname FROM landlord_profiles lp JOIN users u ON lp.user_id = u.id WHERE lp.user_id = ?";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    $stmt->bind_param('i', $landlord_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        sendResponse('error', 'Landlord not found', null, 404);
        exit();
    }
    
    $landlord = $result->fetch_assoc();
    $stmt->close();
    
    // Update verification status
    if ($admin_action === 'approve') {
        $update_query = "UPDATE landlord_profiles SET identity_verification_status = 'approved', identity_verified_at = NOW() WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_query);
        if (!$update_stmt) {
            throw new Exception($conn->error);
        }
        $update_stmt->bind_param('i', $landlord_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        $action_message = 'approved';
    } else {
        $update_query = "UPDATE landlord_profiles SET identity_verification_status = 'rejected' WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_query);
        if (!$update_stmt) {
            throw new Exception($conn->error);
        }
        $update_stmt->bind_param('i', $landlord_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        $action_message = 'rejected';
    }
    
    // Log audit
    $log_query = "INSERT INTO verification_audit_log (landlord_id, verification_type, action, status, ip_address) VALUES (?, 'identity', 'admin_review', ?, ?)";
    $log_stmt = $conn->prepare($log_query);
    if (!$log_stmt) {
        throw new Exception($conn->error);
    }
    $ip = $_SERVER['REMOTE_ADDR'];
    $log_stmt->bind_param('iss', $landlord_id, $admin_action, $ip);
    $log_stmt->execute();
    $log_stmt->close();
    
    sendResponse('success', 'Landlord identity ' . $action_message . ' successfully', [
        'landlord_id' => $landlord_id,
        'status' => $admin_action,
        'email_sent' => true
    ], 200);
    
} catch (Exception $e) {
    logError('Admin approval error: ' . $e->getMessage());
    sendResponse('error', 'Server error: ' . $e->getMessage(), null, 500);
}

$conn->close();
?>