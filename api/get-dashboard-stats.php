<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

require_once '../config/database.php';

try {
    // Total Users
    $usersQuery = "SELECT COUNT(*) as total FROM users";
    $usersResult = $conn->query($usersQuery);
    $totalUsers = $usersResult->fetch_assoc()['total'];

    // Total Apartments
    $apartmentsQuery = "SELECT COUNT(*) as total FROM apartments";
    $apartmentsResult = $conn->query($apartmentsQuery);
    $totalApartments = $apartmentsResult->fetch_assoc()['total'];

    // Total Reviews
    $reviewsQuery = "SELECT COUNT(*) as total FROM reviews";
    $reviewsResult = $conn->query($reviewsQuery);
    $totalReviews = $reviewsResult->fetch_assoc()['total'];

    // Active Listings
    $activeQuery = "SELECT COUNT(*) as total FROM apartments WHERE status = 'available'";
    $activeResult = $conn->query($activeQuery);
    $activeListings = $activeResult->fetch_assoc()['total'];

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => [
            'totalUsers' => $totalUsers,
            'totalApartments' => $totalApartments,
            'totalReviews' => $totalReviews,
            'activeListings' => $activeListings
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching statistics: ' . $e->getMessage()
    ]);
}
?>