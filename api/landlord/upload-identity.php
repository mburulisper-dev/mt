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

// Get POST data
$user_id = intval($_POST['user_id'] ?? 0);
$document_type = trim($_POST['document_type'] ?? '');
$document_number = trim($_POST['document_number'] ?? '');

// Validate input
if (empty($user_id)) {
    sendResponse('error', 'User ID required', null, 400);
    exit();
}

if (empty($document_type)) {
    sendResponse('error', 'Document type required', null, 400);
    exit();
}

if (empty($document_number)) {
    sendResponse('error', 'Document number required', null, 400);
    exit();
}

// Validate document type
$allowed_types = ['national_id', 'passport', 'drivers_license'];
if (!in_array($document_type, $allowed_types)) {
    sendResponse('error', 'Invalid document type', null, 400);
    exit();
}

// Check if file uploaded
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    sendResponse('error', 'No file uploaded or upload error', null, 400);
    exit();
}

try {
    $file = $_FILES['document'];
    
    // Validate file
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_extensions)) {
        sendResponse('error', 'Only JPG, PNG, WebP files allowed', null, 400);
        exit();
    }
    
    // Check file size (5MB max)
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        sendResponse('error', 'File size exceeds 5MB limit', null, 400);
        exit();
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime_type, $allowed_mimes)) {
        sendResponse('error', 'Invalid file type', null, 400);
        exit();
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = __DIR__ . '/../../uploads/identity_documents/';
    if (!file_exists($upload_dir)) {
        @mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $timestamp = time();
    $filename = 'identity_' . $user_id . '_' . $timestamp . '.' . $file_ext;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        sendResponse('error', 'Failed to save file', null, 500);
        exit();
    }
    
    // Check if landlord profile exists
    $check_query = "SELECT id FROM landlord_profiles WHERE user_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param('i', $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        // Create landlord profile
        $insert_query = "INSERT INTO landlord_profiles (user_id, identity_document_type, identity_document_number, identity_document_url, identity_verification_status) 
                         VALUES (?, ?, ?, ?, 'pending')";
        $insert_stmt = $conn->prepare($insert_query);
        $document_url = '/nyumba-find-backend/uploads/identity_documents/' . $filename;
        $insert_stmt->bind_param('isss', $user_id, $document_type, $document_number, $document_url);
        $insert_stmt->execute();
        $insert_stmt->close();
    } else {
        // Update existing landlord profile
        $update_query = "UPDATE landlord_profiles 
                         SET identity_document_type = ?, 
                             identity_document_number = ?, 
                             identity_document_url = ?,
                             identity_verification_status = 'pending'
                         WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $document_url = '/nyumba-find-backend/uploads/identity_documents/' . $filename;
        $update_stmt->bind_param('sssi', $document_type, $document_number, $document_url, $user_id);
        $update_stmt->execute();
        $update_stmt->close();
    }
    $check_stmt->close();
    
    // Log audit
    $log_query = "INSERT INTO verification_audit_log (landlord_id, verification_type, action, status, ip_address) 
                  VALUES (?, 'identity', 'upload', 'pending', ?)";
    $log_stmt = $conn->prepare($log_query);
    $ip = $_SERVER['REMOTE_ADDR'];
    $log_stmt->bind_param('is', $user_id, $ip);
    $log_stmt->execute();
    $log_stmt->close();
    
    sendResponse('success', 'Document uploaded successfully. Awaiting admin review', [
        'document_url' => $document_url,
        'filename' => $filename
    ], 200);
    
} catch (Exception $e) {
    logError('Upload identity error: ' . $e->getMessage());
    sendResponse('error', 'Server error: ' . $e->getMessage(), null, 500);
}

$conn->close();
?>