<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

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

// ===== VALIDATE FILE =====
if (!isset($_FILES['file'])) {
    sendResponse('error', 'No CSV file provided', null, 400);
}

$file = $_FILES['file'];
$allowed_types = ['text/csv', 'text/plain', 'application/vnd.ms-excel'];

if (!in_array($file['type'], $allowed_types) || !str_ends_with($file['name'], '.csv')) {
    sendResponse('error', 'File must be CSV format', null, 400);
}

// ===== READ CSV FILE =====
$handle = fopen($file['tmp_name'], 'r');
if (!$handle) {
    sendResponse('error', 'Failed to read CSV file', null, 500);
}

// Read header row
$header = fgetcsv($handle);
$expected_columns = ['title', 'location', 'price', 'room_type', 'amenities', 'description'];

// ===== PARSE APARTMENTS FROM CSV =====
$apartments = [];
$errors = [];
$row_num = 2;

while (($row = fgetcsv($handle)) !== FALSE) {
    if (count($row) < 4) {
        $errors[] = "Row $row_num: Invalid number of columns (need at least 4)";
        $row_num++;
        continue;
    }

    $title = trim($row[0] ?? '');
    $location = trim($row[1] ?? '');
    $price = floatval($row[2] ?? 0);
    $room_type = trim($row[3] ?? '');
    $amenities_str = trim($row[4] ?? '');
    $description = trim($row[5] ?? '');

    // Validation
    if (empty($title) || strlen($title) < 5) {
        $errors[] = "Row $row_num: Title must be at least 5 characters";
        $row_num++;
        continue;
    }

    if (empty($location) || strlen($location) < 3) {
        $errors[] = "Row $row_num: Location must be at least 3 characters";
        $row_num++;
        continue;
    }

    if ($price <= 0 || $price > 10000000) {
        $errors[] = "Row $row_num: Price must be between 1 and 10,000,000";
        $row_num++;
        continue;
    }

    if (empty($room_type)) {
        $errors[] = "Row $row_num: Room type is required";
        $row_num++;
        continue;
    }

    $amenities = array_filter(array_map('trim', explode(',', $amenities_str)));

    $apartments[] = [
        'title' => $title,
        'location' => $location,
        'price' => $price,
        'room_type' => $room_type,
        'amenities' => $amenities,
        'description' => $description,
        'row' => $row_num
    ];
    $row_num++;
}

fclose($handle);

if (count($apartments) === 0) {
    sendResponse('error', 'No valid apartments found in CSV', null, 400);
}

// ===== INSERT APARTMENTS INTO DATABASE =====
$successful = 0;
$failed = 0;
$failed_rows = [];

foreach ($apartments as $apt) {
    $insertQuery = "INSERT INTO apartments (landlord_id, title, location, price, room_type, status, image_path, description, amenities, created_at) 
                    VALUES (?, ?, ?, ?, ?, 'available', ?, ?, ?, NOW())";

    $stmt = $conn->prepare($insertQuery);
    if (!$stmt) {
        $failed++;
        $failed_rows[] = $apt['row'];
        continue;
    }

    $placeholder_image = '/nyumba-find-backend/uploads/placeholder.png';
    $amenities_json = json_encode($apt['amenities']);
    
    $stmt->bind_param('issdssss', 
        $landlord_id, 
        $apt['title'], 
        $apt['location'], 
        $apt['price'], 
        $apt['room_type'],
        $placeholder_image,
        $apt['description'],
        $amenities_json
    );

    if ($stmt->execute()) {
        $successful++;
    } else {
        $failed++;
        $failed_rows[] = $apt['row'];
        $errors[] = "Row " . $apt['row'] . ": " . $stmt->error;
    }
    $stmt->close();
}

sendResponse('success', 'Bulk upload complete', [
    'total_rows' => count($apartments),
    'successful' => $successful,
    'failed' => $failed,
    'failed_rows' => $failed_rows,
    'errors' => array_slice($errors, 0, 10) // Limit to 10 error messages
]);

$conn->close();
?>