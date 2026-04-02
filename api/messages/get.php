<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('GET');

$user = requireAuth();
$user_id = $user['user_id'];

// Get all messages for the user with apartment details
$query = "SELECT 
            m.id,
            m.sender_id,
            m.receiver_id,
            m.apartment_id,
            m.message,
            m.created_at,
            COALESCE(a.title, 'Apartment') as apartment_title,
            COALESCE(a.location, 'Location not specified') as apartment_location,
            COALESCE(a.price, 0) as apartment_price,
            COALESCE(a.room_type, 'Room') as apartment_room_type,
            COALESCE(u_sender.fullname, 'Unknown') as sender_name,
            COALESCE(u_sender.user_type, 'user') as sender_type,
            COALESCE(u_receiver.fullname, 'Unknown') as receiver_name,
            COALESCE(u_receiver.user_type, 'user') as receiver_type
          FROM messages m
          LEFT JOIN apartments a ON m.apartment_id = a.id
          LEFT JOIN users u_sender ON m.sender_id = u_sender.id
          LEFT JOIN users u_receiver ON m.receiver_id = u_receiver.id
          WHERE m.receiver_id = ? OR m.sender_id = ?
          ORDER BY m.created_at DESC
          LIMIT 100";

$stmt = $conn->prepare($query);

if (!$stmt) {
    logError('Prepare failed: ' . $conn->error);
    sendResponse('error', 'Database error', null, 500);
}

$stmt->bind_param('ii', $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = [];

while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$stmt->close();

sendResponse('success', 'Messages retrieved', $messages);

$conn->close();
?>