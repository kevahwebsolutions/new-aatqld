<?php
// Main Configuration File
define('BASE_URL', $_ENV['BASE_URL'] ?? 'http://localhost/airport-transfer-system');
define('API_URL', BASE_URL . '/backend/api');

// SendGrid Configuration
define('SENDGRID_API_KEY', $_ENV['SENDGRID_API_KEY'] ?? '');
define('FROM_EMAIL', $_ENV['FROM_EMAIL'] ?? 'noreply@aatqld.com');
define('FROM_NAME', 'Andrew\'s Airport Transfers');

// Google Maps Configuration
define('GOOGLE_MAPS_API_KEY', $_ENV['GOOGLE_MAPS_API_KEY'] ?? '');

// JWT Configuration for Authentication
define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? 'your-secret-key-change-this');
define('JWT_EXPIRY', 86400); // 24 hours

// Business Settings
define('BUSINESS_NAME', 'Andrew\'s Airport Transfers');
define('BUSINESS_PHONE', '+61 413 331 147');
define('BUSINESS_EMAIL', 'book@aatqld.com');
define('BUSINESS_ADDRESS', 'Sunshine Coast, Queensland, Australia');

// Booking Settings
define('MIN_BOOKING_HOURS', 24); // Minimum hours before pickup for booking
define('CANCELLATION_HOURS', 24); // Hours before trip for free cancellation

// Pricing Settings
define('EXTRA_PASSENGER_FEE', 10);
define('EXTRA_LUGGAGE_FEE', 10);
define('CHILD_SEAT_FEE', 10);

// File Upload Settings
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// Timezone
date_default_timezone_set('Australia/Brisbane');

// Error Reporting (disable in production)
if ($_ENV['ENVIRONMENT'] === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// CORS Headers
function setCorsHeaders() {
    // Handle OPTIONS preflight requests first
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        http_response_code(200);
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
        header("Access-Control-Allow-Credentials: true");
        header("Content-Type: application/json; charset=UTF-8");
        header("Content-Length: 0");
        exit();
    }
    
    // Always set JSON content type first
    header("Content-Type: application/json; charset=UTF-8");
    
    // Get the origin of the request
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '*');
    
    // If it's a local development environment, allow all origins
    if (strpos($origin, 'localhost') !== false || 
        strpos($origin, '127.0.0.1') !== false ||
        strpos($origin, '192.168.') !== false ||
        strpos($origin, '10.') !== false ||
        $origin === '*') {
        $allowed_origin = '*';
    } else {
        $allowed_origin = isset($_ENV['FRONTEND_URL']) ? $_ENV['FRONTEND_URL'] : $origin;
    }
    
    header("Access-Control-Allow-Origin: $allowed_origin");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    header("Access-Control-Allow-Credentials: true");
}

// Response Helper Functions
function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

function sendError($message, $status = 400) {
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit();
}

// Validation Helper Functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    // Australian phone number validation
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return preg_match('/^(04|05|06|07|08|09)\d{8}$/', $phone) || preg_match('/^61(4|5|6|7|8|9)\d{8}$/', $phone);
}

function generateBookingReference() {
    return 'AAT' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 6));
}

// Sanitization Functions
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function sanitizeArray($array) {
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $array[$key] = sanitizeArray($value);
        } else {
            $array[$key] = sanitizeInput($value);
        }
    }
    return $array;
}

// Load Environment Variables
function loadEnv($path = __DIR__ . '/../../.env') {
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
        }
    }
}

// Initialize
loadEnv();
?>
