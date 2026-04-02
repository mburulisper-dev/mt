<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$landlord = isset($_GET['landlord']) ? $_GET['landlord'] : null;
$location = isset($_GET['location']) ? escapeString($conn, sanitize($_GET['location'])) : null;
$price = isset($_GET['price']) ? intval($_GET['price']) : null;
$room_type = isset($_GET['room_type']) ? escapeString($conn, sanitize($_GET['room_type'])) : null;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Get specific apartment
if ($id) {
    $query = "SELECT * FROM apartments WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        logError('Prepare failed: ' . $conn->error);
        sendResponse('error', 'Database error', null, 500);
    }
    
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        sendResponse('error', 'Apartment not found', null, 404);
    }
    
    $apartment = $result->fetch_assoc();
    $stmt->close();
    
    // Get amenities
    $amenQuery = "SELECT amenity_name FROM amenities WHERE apartment_id = ?";
    $amenStmt = $conn->prepare($amenQuery);
    $amenStmt->bind_param('i', $id);
    $amenStmt->execute();
    $amenResult = $amenStmt->get_result();
    $amenities = [];
    
    while ($amenity = $amenResult->fetch_assoc()) {
        $amenities[] = $amenity['amenity_name'];
    }
    
    $amenStmt->close();
    $apartment['amenities'] = $amenities;
    
    sendResponse('success', 'Apartment retrieved', $apartment);
    $conn->close();
    exit;
}

// Get apartments by landlord
if ($landlord === 'true') {
    $user = requireAuth();
    $landlord_id = $user['user_id'];
    
    $query = "SELECT * FROM apartments WHERE landlord_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        logError('Prepare failed: ' . $conn->error);
        sendResponse('error', 'Database error', null, 500);
    }
    
    $stmt->bind_param('i', $landlord_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $apartments = [];
    
    while ($row = $result->fetch_assoc()) {
        $amenQuery = "SELECT amenity_name FROM amenities WHERE apartment_id = ?";
        $amenStmt = $conn->prepare($amenQuery);
        $amenStmt->bind_param('i', $row['id']);
        $amenStmt->execute();
        $amenResult = $amenStmt->get_result();
        $amenities = [];
        
        while ($amenity = $amenResult->fetch_assoc()) {
            $amenities[] = $amenity['amenity_name'];
        }
        
        $amenStmt->close();
        $row['amenities'] = $amenities;
        $apartments[] = $row;
    }
    
    $stmt->close();
    
    sendResponse('success', 'Apartments retrieved', $apartments);
    $conn->close();
    exit;
}

// Get all apartments with filters
$query = "SELECT * FROM apartments WHERE 1=1";
$params = [];
$types = '';

if ($location) {
    $query .= " AND location LIKE ?";
    $params[] = '%' . $location . '%';
    $types .= 's';
}

if ($room_type) {
    $query .= " AND room_type = ?";
    $params[] = $room_type;
    $types .= 's';
}

if ($price) {
    $query .= " AND price <= ?";
    $params[] = $price;
    $types .= 'i';
}

$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);

if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$apartments = [];

while ($row = $result->fetch_assoc()) {
    $amenQuery = "SELECT amenity_name FROM amenities WHERE apartment_id = ?";
    $amenStmt = $conn->prepare($amenQuery);
    $amenStmt->bind_param('i', $row['id']);
    $amenStmt->execute();
    $amenResult = $amenStmt->get_result();
    $amenities = [];
    
    while ($amenity = $amenResult->fetch_assoc()) {
        $amenities[] = $amenity['amenity_name'];
    }
    
    $amenStmt->close();
    $row['amenities'] = $amenities;
    $apartments[] = $row;
}

$stmt->close();

sendResponse('success', 'Apartments retrieved', $apartments);

$conn->close();
?>