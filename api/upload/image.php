<?php
header('Content-Type: application/json');

// DEBUG: Log everything
$debug = [];
$debug['step'] = 'Starting upload';
$debug['post_method'] = $_SERVER['REQUEST_METHOD'];
$debug['files_received'] = isset($_FILES['file']) ? 'YES' : 'NO';

// Check if file was uploaded
if (!isset($_FILES['file'])) {
    $debug['error'] = 'No file in $_FILES';
    die(json_encode($debug));
}

$file = $_FILES['file'];
$debug['filename'] = $file['name'];
$debug['type'] = $file['type'];
$debug['size'] = $file['size'];
$debug['error'] = $file['error'];

// Validate file
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($file['type'], $allowedTypes)) {
    $debug['validation_error'] = 'Invalid type: ' . $file['type'];
    die(json_encode($debug));
}

if ($file['size'] > 5 * 1024 * 1024) {
    $debug['validation_error'] = 'File too large';
    die(json_encode($debug));
}

if ($file['error'] !== UPLOAD_ERR_OK) {
    $debug['validation_error'] = 'Upload error: ' . $file['error'];
    die(json_encode($debug));
}

// Check upload directory
$uploadDir = __DIR__ . '/../../uploads/';
$debug['upload_dir'] = $uploadDir;
$debug['dir_exists'] = is_dir($uploadDir) ? 'YES' : 'NO';
$debug['dir_writable'] = is_writable($uploadDir) ? 'YES' : 'NO';

if (!is_dir($uploadDir)) {
    $debug['creating_dir'] = 'Attempting to create...';
    if (!mkdir($uploadDir, 0755, true)) {
        $debug['error'] = 'Cannot create directory';
        die(json_encode($debug));
    }
    $debug['creating_dir'] = 'SUCCESS';
}

// Generate filename
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$filepath = $uploadDir . $filename;
$debug['target_path'] = $filepath;

// Move file
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    $publicPath = '/nyumba-find-backend/uploads/' . $filename;
    $debug['status'] = 'success';
    $debug['filename'] = $filename;
    $debug['url'] = $publicPath;
    echo json_encode($debug);
} else {
    $debug['error'] = 'Failed to move uploaded file';
    echo json_encode($debug);
}
?>