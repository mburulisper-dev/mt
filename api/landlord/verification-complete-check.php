<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

// Require landlord authentication
$user = requireAuth();

if ($user['user_type'] !== 'landlord') {
    sendResponse('error', 'Landlord access required', null, 403);
    exit();
}

try {
    $landlord_id = $user['user_id'];
    
    // Get verification profile
    $query = "SELECT 
                user_id,
                email_verified,
                email_verified_at,
                phone_verified,
                phone_verified_at,
                identity_verified,
                identity_verified_at,
                identity_verification_status,
                verification_status,
                rejection_reason,
                created_at
              FROM landlord_profiles
              WHERE user_id = ?";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        logError('Prepare failed: ' . $conn->error);
        sendResponse('error', 'Database error', null, 500);
        exit();
    }
    
    $stmt->bind_param('i', $landlord_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        sendResponse('error', 'Verification profile not found', null, 404);
        exit();
    }
    
    $profile = $result->fetch_assoc();
    $stmt->close();
    
    // Determine completion status
    $all_verified = ($profile['email_verified'] && $profile['phone_verified'] && $profile['identity_verified']);
    
    // Calculate completion percentage
    $completion_steps = 0;
    if ($profile['email_verified']) $completion_steps++;
    if ($profile['phone_verified']) $completion_steps++;
    if ($profile['identity_verified']) $completion_steps++;
    
    $completion_percentage = ($completion_steps / 3) * 100;
    
    // Determine next required step
    $next_step = null;
    if (!$profile['email_verified']) {
        $next_step = 'email_verification';
    } elseif (!$profile['phone_verified']) {
        $next_step = 'phone_verification';
    } elseif (!$profile['identity_verified']) {
        $next_step = 'identity_verification';
    }
    
    sendResponse('success', 'Verification status retrieved', [
        'is_fully_verified' => $all_verified,
        'can_list_properties' => $all_verified && $profile['identity_verification_status'] === 'approved',
        'completion_percentage' => round($completion_percentage, 2),
        'next_step' => $next_step,
        'steps' => [
            'email_verification' => [
                'completed' => (bool)$profile['email_verified'],
                'completed_at' => $profile['email_verified_at']
            ],
            'phone_verification' => [
                'completed' => (bool)$profile['phone_verified'],
                'completed_at' => $profile['phone_verified_at']
            ],
            'identity_verification' => [
                'completed' => (bool)$profile['identity_verified'],
                'completed_at' => $profile['identity_verified_at'],
                'status' => $profile['identity_verification_status'],
                'rejection_reason' => $profile['rejection_reason']
            ]
        ]
    ], 200);
    
} catch (Exception $e) {
    logError('Verification complete check error: ' . $e->getMessage());
    sendResponse('error', 'Server error', null, 500);
}

$conn->close();
?>