<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

enableCORS();

sendResponse('success', 'Nyumba Find API v1.0', [
    'name' => 'Nyumba Find API',
    'version' => '1.0',
    'status' => 'Online',
    'endpoints' => [
        'auth' => [
            'POST /api/auth/register.php' => 'Register new user',
            'POST /api/auth/login.php' => 'Login user',
            'POST /api/auth/logout.php' => 'Logout user'
        ],
        'apartments' => [
            'GET /api/apartments/get.php' => 'Get all apartments',
            'GET /api/apartments/get.php?id=X' => 'Get specific apartment',
            'POST /api/apartments/create.php' => 'Create apartment',
            'PUT /api/apartments/update.php' => 'Update apartment',
            'DELETE /api/apartments/delete.php' => 'Delete apartment'
        ],
        'messages' => [
            'POST /api/messages/send.php' => 'Send message',
            'GET /api/messages/get.php' => 'Get messages'
        ],
        'reviews' => [
            'POST /api/reviews/create.php' => 'Create review',
            'GET /api/reviews/get.php' => 'Get reviews'
        ],
        'saved' => [
            'POST /api/saved/save.php' => 'Save apartment',
            'DELETE /api/saved/unsave.php' => 'Unsave apartment',
            'GET /api/saved/get.php' => 'Get saved apartments'
        ],
        'users' => [
            'GET /api/users/profile.php' => 'Get profile',
            'PUT /api/users/profile.php' => 'Update profile',
            'POST /api/users/change-password.php' => 'Change password'
        ],
        'upload' => [
            'POST /api/upload/image.php' => 'Upload image'
        ]
    ]
]);
?>