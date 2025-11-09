<?php
// Vehicles API Endpoints
// Suppress HTML errors and ensure JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/jwt.php';

// Set CORS headers
setCorsHeaders();

// Ensure JSON output on errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['error' => 'Internal server error']);
        exit();
    }
});

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Initialize database
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    sendError('Database connection failed', 500);
}

// Handle OPTIONS requests for CORS preflight
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Route the request
$handled = false;

switch ($method) {
    case 'GET':
        if ($action === 'list' || empty($action)) {
            listVehicles();
            $handled = true;
        } elseif ($action === 'details') {
            getVehicleDetails();
            $handled = true;
        }
        break;
        
    case 'POST':
        if ($action === 'create') {
            createVehicle();
            $handled = true;
        }
        break;
        
    case 'PUT':
        if ($action === 'update') {
            updateVehicle();
            $handled = true;
        } elseif ($action === 'toggle-availability') {
            toggleAvailability();
            $handled = true;
        }
        break;
        
    case 'DELETE':
        if ($action === 'delete') {
            deleteVehicle();
            $handled = true;
        }
        break;
}

// If no route was handled, return error
if (!$handled) {
    sendError('Method not allowed or invalid action. Method: ' . $method . ', Action: ' . ($action ?: 'none'), 405);
}

// List all vehicles
function listVehicles() {
    global $db;
    
    try {
        $sql = "SELECT * FROM vehicles ORDER BY name ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $vehicles = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'vehicles' => $vehicles
        ]);
    } catch (Exception $e) {
        error_log("Error listing vehicles: " . $e->getMessage());
        sendError('Error loading vehicles: ' . $e->getMessage(), 500);
    }
}

// Get vehicle details
function getVehicleDetails() {
    global $db;
    
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Vehicle ID required');
    }
    
    $sql = "SELECT * FROM vehicles WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    
    $vehicle = $stmt->fetch();
    
    if ($vehicle) {
        sendResponse([
            'success' => true,
            'vehicle' => $vehicle
        ]);
    } else {
        sendError('Vehicle not found', 404);
    }
}

// Create new vehicle (admin only)
function createVehicle() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required_fields = ['name', 'type', 'category', 'max_passengers', 'base_rate'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            sendError("Missing required field: $field");
        }
    }
    
    $sql = "INSERT INTO vehicles (name, type, category, max_passengers, max_luggage_large, max_luggage_medium, max_luggage_small, base_rate, per_km_rate, is_available, features, image_url) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $data['name'],
        $data['type'],
        $data['category'],
        $data['max_passengers'],
        $data['max_luggage_large'] ?? 0,
        $data['max_luggage_medium'] ?? 0,
        $data['max_luggage_small'] ?? 0,
        $data['base_rate'],
        $data['per_km_rate'] ?? 0,
        $data['is_available'] ?? true,
        $data['features'] ?? null,
        $data['image_url'] ?? null
    ]);
    
    if ($result) {
        $vehicle_id = $db->lastInsertId();
        sendResponse([
            'success' => true,
            'vehicle_id' => $vehicle_id,
            'message' => 'Vehicle created successfully'
        ]);
    } else {
        sendError('Failed to create vehicle', 500);
    }
}

// Update vehicle (admin only)
function updateVehicle() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Vehicle ID required');
    }
    
    $updates = [];
    $params = [];
    
    $allowed_fields = ['name', 'type', 'category', 'max_passengers', 'max_luggage_large', 
                      'max_luggage_medium', 'max_luggage_small', 'base_rate', 'per_km_rate', 
                      'is_available', 'features', 'image_url'];
    
    foreach ($allowed_fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    if (count($updates) === 0) {
        sendError('No updates provided');
    }
    
    $updates[] = "updated_at = NOW()";
    $params[] = $id;
    
    $sql = "UPDATE vehicles SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Vehicle updated successfully'
        ]);
    } else {
        sendError('Failed to update vehicle', 500);
    }
}

// Toggle vehicle availability (admin only)
function toggleAvailability() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Vehicle ID required');
    }
    
    $sql = "UPDATE vehicles SET is_available = NOT is_available, updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$id]);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Vehicle availability updated'
        ]);
    } else {
        sendError('Failed to update availability', 500);
    }
}

// Delete vehicle (admin only)
function deleteVehicle() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Vehicle ID required');
    }
    
    // Check if vehicle has bookings
    $sql = "SELECT COUNT(*) as booking_count FROM bookings WHERE vehicle_id = ? AND booking_status IN ('pending', 'confirmed', 'in_progress')";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $result = $stmt->fetch();
    
    if ($result['booking_count'] > 0) {
        sendError('Cannot delete vehicle with active bookings', 400);
    }
    
    $sql = "DELETE FROM vehicles WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$id]);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Vehicle deleted successfully'
        ]);
    } else {
        sendError('Failed to delete vehicle', 500);
    }
}
?>

