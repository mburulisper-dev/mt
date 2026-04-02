<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validate.php';
require_once __DIR__ . '/../../includes/auth.php';

enableCORS();
requireMethod('POST');


$input = getJsonInput();

// Validate input
if (!isset($input['email']) || !validateEmail($input['email'])) {
    sendResponse('error', 'Invalid email address', null, 400);
}

if (!isset($input['password']) || empty($input['password'])) {
    sendResponse('error', 'Password is required', null, 400);
}

$email = escapeString($conn, sanitize($input['email']));
$password = $input['password'];

// Find user
$query = "SELECT id, fullname, email, password, user_type, phone, title FROM users WHERE email = ? LIMIT 1";
$stmt = $conn->prepare($query);

if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    sendResponse('error', 'Invalid email or password', null, 401);
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify password
if (!verifyPassword($password, $user['password'])) {
    sendResponse('error', 'Invalid email or password', null, 401);
}

// Generate token
$token = generateToken($user['id'], $user['email'], $user['user_type']);

sendResponse('success', 'Login successful', [
    'token' => $token,
    'user_id' => $user['id'],
    'email' => $user['email'],
    'fullname' => $user['fullname'],
    'user_type' => $user['user_type'],
    'phone' => $user['phone'],
    'title' => $user['title']
]);

$conn->close();
?>