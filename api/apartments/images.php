<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();

// ===== VERIFY AUTHENTICATION =====
$token = getAuthToken();
if (!$token) {
    sendResponse('error', 'Unauthorized', null, 401);
}

try {
    $user = decodeToken($token);
    $landlord_id = $user['user_id'];
} catch (Exception $e) {
    sendResponse('error', 'Invalid token', null, 401);
}

$method = $_SERVER['REQUEST_METHOD'];

// ===== POST: UPLOAD NEW IMAGE =====
if ($method === 'POST') {
    if (!isset($_FILES['file']) || !isset($_POST['apartment_id'])) {
        sendResponse('error', 'Missing file or apartment_id', null, 400);
    }

    $apartment_id = intval($_POST['apartment_id']);
    $file = $_FILES['file'];

    // Verify apartment belongs to landlord
    $checkQuery = "SELECT id FROM apartments WHERE id = ? AND landlord_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('ii', $apartment_id, $landlord_id);
    $checkStmt->execute();

    if ($checkStmt->get_result()->num_rows === 0) {
        $checkStmt->close();
        sendResponse('error', 'Apartment not found or unauthorized', null, 404);
    }
    $checkStmt->close();

    // Validate file
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        sendResponse('error', 'Invalid file type. Allowed: JPEG, PNG, WebP', null, 400);
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        sendResponse('error', 'File size exceeds 5MB limit', null, 400);
    }

    // Create upload directory if not exists
    $uploadDir = __DIR__ . '/../../uploads/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            sendResponse('error', 'Failed to create uploads directory', null, 500);
        }
    }

    // Generate unique filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_') . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
    $filepath = $uploadDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        sendResponse('error', 'Failed to upload file', null, 500);
    }

    // Insert into database
    $image_path = '/nyumba-find-backend/uploads/' . $filename;
    $insertQuery = "INSERT INTO apartment_images (apartment_id, image_path, is_primary) 
                    VALUES (?, ?, FALSE)";
    
    $insertStmt = $conn->prepare($insertQuery);
    if (!$insertStmt) {
        unlink($filepath); // Delete file if DB insert fails
        sendResponse('error', 'Database error', null, 500);
    }

    $insertStmt->bind_param('is', $apartment_id, $image_path);
    
    if ($insertStmt->execute()) {
        $image_id = $insertStmt->insert_id;
        $insertStmt->close();
        sendResponse('success', 'Image uploaded successfully', [
            'image_id' => $image_id,
            'image_path' => $image_path,
            'filename' => $filename
        ]);
    } else {
        $insertStmt->close();
        unlink($filepath);
        sendResponse('error', 'Failed to save image record', null, 500);
    }
}

// ===== GET: RETRIEVE IMAGES FOR APARTMENT =====
elseif ($method === 'GET') {
    $apartment_id = isset($_GET['apartment_id']) ? intval($_GET['apartment_id']) : null;

    if (!$apartment_id) {
        sendResponse('error', 'Apartment ID required', null, 400);
    }

    // Verify apartment exists and belongs to landlord (optional for viewing own)
    $query = "SELECT id, image_path, is_primary, uploaded_at 
              FROM apartment_images 
              WHERE apartment_id = ? 
              ORDER BY is_primary DESC, id ASC";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        sendResponse('error', 'Database error', null, 500);
    }

    $stmt->bind_param('i', $apartment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $images = [];

    while ($row = $result->fetch_assoc()) {
        $images[] = $row;
    }
    $stmt->close();

    sendResponse('success', 'Images retrieved', $images);
}

// ===== DELETE: REMOVE IMAGE =====
elseif ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $image_id = isset($data['image_id']) ? intval($data['image_id']) : null;

    if (!$image_id) {
        sendResponse('error', 'Image ID required', null, 400);
    }

    // Verify image belongs to landlord's apartment
    $selectQuery = "SELECT ai.image_path, a.landlord_id 
                    FROM apartment_images ai
                    JOIN apartments a ON ai.apartment_id = a.id
                    WHERE ai.id = ?";
    
    $selectStmt = $conn->prepare($selectQuery);
    $selectStmt->bind_param('i', $image_id);
    $selectStmt->execute();
    $imageRow = $selectStmt->get_result()->fetch_assoc();
    $selectStmt->close();

    if (!$imageRow || $imageRow['landlord_id'] != $landlord_id) {
        sendResponse('error', 'Image not found or unauthorized', null, 404);
    }

    // Delete file from server
    $filepath = __DIR__ . '/../../' . ltrim($imageRow['image_path'], '/');
    if (file_exists($filepath)) {
        unlink($filepath);
    }

    // Delete database record
    $deleteQuery = "DELETE FROM apartment_images WHERE id = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bind_param('i', $image_id);

    if ($deleteStmt->execute()) {
        $deleteStmt->close();
        sendResponse('success', 'Image deleted successfully', ['image_id' => $image_id]);
    } else {
        $deleteStmt->close();
        sendResponse('error', 'Failed to delete image', null, 500);
    }
}

else {
    sendResponse('error', 'Method not allowed', null, 405);
}

$conn->close();
?>