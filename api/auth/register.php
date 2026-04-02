<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validate.php';

enableCORS();
requireMethod('POST');

$input = getJsonInput();

// Validate input
if (!isset($input['fullname']) || !validateFullName($input['fullname'])) {
    sendResponse('error', 'Invalid full name', null, 400);
}

if (!isset($input['email']) || !validateEmail($input['email'])) {
    sendResponse('error', 'Invalid email address', null, 400);
}

if (!isset($input['phone']) || !validatePhone($input['phone'])) {
    sendResponse('error', 'Invalid phone number', null, 400);
}

if (!isset($input['password']) || !validatePassword($input['password'])) {
    sendResponse('error', 'Password must be 4-20 characters', null, 400);
}

if (!isset($input['title']) || !validateTitle($input['title'])) {
    sendResponse('error', 'Invalid title', null, 400);
}

if (!isset($input['user_type']) || !validateUserType($input['user_type'])) {
    sendResponse('error', 'Invalid user type', null, 400);
}

$fullname = escapeString($conn, sanitize($input['fullname']));
$email = escapeString($conn, sanitize($input['email']));
$phone = escapeString($conn, sanitize($input['phone']));
$password = $input['password'];
$title = escapeString($conn, sanitize($input['title']));
$user_type = escapeString($conn, sanitize($input['user_type']));

// Check if email exists
$checkQuery = "SELECT id FROM users WHERE email = ? LIMIT 1";
$checkStmt = $conn->prepare($checkQuery);

if (!$checkStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$checkStmt->bind_param('s', $email);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    $checkStmt->close();
    sendResponse('error', 'Email already registered', null, 409);
}

$checkStmt->close();

// Hash password
$hashedPassword = hashPassword($password);

// Insert user
$insertQuery = "INSERT INTO users (fullname, email, phone, password, title, user_type) 
                VALUES (?, ?, ?, ?, ?, ?)";

$insertStmt = $conn->prepare($insertQuery);

if (!$insertStmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$insertStmt->bind_param('ssssss', $fullname, $email, $phone, $hashedPassword, $title, $user_type);

if (!$insertStmt->execute()) {
    logError('Registration failed: ' . $insertStmt->error);
    $insertStmt->close();
    sendResponse('error', 'Registration failed', null, 500);
}

$userId = $insertStmt->insert_id;
$insertStmt->close();

// Generate token
$token = generateToken($userId, $email, $user_type);

sendResponse('success', 'Registration successful', [
    'token' => $token,
    'user_id' => $userId,
    'email' => $email,
    'fullname' => $fullname,
    'user_type' => $user_type
], 201);

$conn->close();
?>