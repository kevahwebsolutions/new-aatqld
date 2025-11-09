<?php
// Test API Endpoint
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Set CORS headers
setCorsHeaders();

// Test database connection
$database = new Database();
$db = $database->getConnection();

$response = [
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'api_url' => API_URL,
    'base_url' => BASE_URL,
    'database' => [
        'connected' => $db !== null,
        'error' => $db ? null : 'Database connection failed'
    ],
    'server' => [
        'php_version' => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown'
    ],
    'cors' => [
        'origin' => $_SERVER['HTTP_ORIGIN'] ?? 'Not set',
        'referer' => $_SERVER['HTTP_REFERER'] ?? 'Not set'
    ]
];

// Test database query if connected
if ($db) {
    try {
        $stmt = $db->query("SELECT 1 as test");
        $result = $stmt->fetch();
        $response['database']['query_test'] = $result ? 'Success' : 'Failed';
    } catch (Exception $e) {
        $response['database']['query_test'] = 'Error: ' . $e->getMessage();
    }
}

sendResponse($response);
?>

