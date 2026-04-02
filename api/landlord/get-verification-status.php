<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$user_id = intval($_GET['user_id'] ?? 0);

if ($user_id === 0) {
    sendResponse('error', 'User ID required', null, 400);
    exit();
}

try {
    $query = "SELECT 
                user_id,
                email_verified,
                email_verified_at,
                phone_verified,
                phone_verified_at,
                identity_verified,
                identity_verified_at,
                identity_document_type,
                identity_verification_status,
                verification_status
              FROM landlord_profiles
              WHERE user_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        sendResponse('error', 'Profile not found', null, 404);
        exit();
    }
    
    $profile = $result->fetch_assoc();
    $stmt->close();
    
    // Calculate completion percentage
    $completion = 0;
    if ($profile['email_verified']) $completion += 33;
    if ($profile['phone_verified']) $completion += 33;
    if ($profile['identity_verified']) $completion += 34;
    
    sendResponse('success', 'Verification status retrieved', array_merge($profile, ['completion_percentage' => $completion]), 200);
} catch (Exception $e) {
    logError('Get verification status error: ' . $e->getMessage());
    sendResponse('error', 'Server error', null, 500);
}

$conn->close();
?>