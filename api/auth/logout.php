<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../includes/helpers.php';

enableCORS();
requireMethod('POST');

sendResponse('success', 'Logout successful');
?>