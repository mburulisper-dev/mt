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

// Get query parameters
$page = intval($_GET['page'] ?? 1);
$per_page = intval($_GET['per_page'] ?? 10);
$status = trim($_GET['status'] ?? 'pending');

// Validate pagination
if ($page < 1) $page = 1;
if ($per_page < 1 || $per_page > 100) $per_page = 10;

$offset = ($page - 1) * $per_page;

try {
    // Validate status
    $allowed_statuses = ['pending', 'approved', 'rejected'];
    if (!in_array($status, $allowed_statuses)) {
        $status = 'pending';
    }
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM landlord_profiles WHERE identity_verification_status = ?";
    $count_stmt = $conn->prepare($count_query);
    if (!$count_stmt) {
        throw new Exception($conn->error);
    }
    $count_stmt->bind_param('s', $status);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $count_row = $count_result->fetch_assoc();
    $total_count = $count_row['total'];
    $count_stmt->close();
    
    // Get paginated verifications
    $query = "SELECT lp.id, lp.user_id, u.fullname, u.email, u.phone, lp.identity_document_type, lp.identity_document_number, lp.identity_document_url, lp.identity_verification_status, lp.identity_verified_at FROM landlord_profiles lp JOIN users u ON lp.user_id = u.id WHERE lp.identity_verification_status = ? ORDER BY lp.id DESC LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    
    $stmt->bind_param('sii', $status, $per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $verifications = [];
    while ($row = $result->fetch_assoc()) {
        $verifications[] = [
            'id' => intval($row['id']),
            'user_id' => intval($row['user_id']),
            'fullname' => $row['fullname'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            'document_type' => $row['identity_document_type'],
            'document_number' => $row['identity_document_number'],
            'document_url' => $row['identity_document_url'],
            'status' => $row['identity_verification_status'],
            'verified_at' => $row['identity_verified_at']
        ];
    }
    $stmt->close();
    
    $total_pages = ceil($total_count / $per_page);
    
    sendResponse('success', 'Pending verifications retrieved', [
        'verifications' => $verifications,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $per_page,
            'total_records' => $total_count,
            'total_pages' => $total_pages
        ]
    ], 200);
    
} catch (Exception $e) {
    logError('Pending verifications error: ' . $e->getMessage());
    sendResponse('error', 'Server error: ' . $e->getMessage(), null, 500);
}

$conn->close();
?>