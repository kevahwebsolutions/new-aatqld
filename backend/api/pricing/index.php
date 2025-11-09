<?php
// Pricing API Endpoints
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
            listPricingRules();
            $handled = true;
        } elseif ($action === 'locations') {
            listLocations();
            $handled = true;
        } elseif ($action === 'fees') {
            getExtraFees();
            $handled = true;
        }
        break;
        
    case 'POST':
        if ($action === 'create') {
            createPricingRule();
            $handled = true;
        } elseif ($action === 'calculate') {
            calculatePrice();
            $handled = true;
        }
        break;
        
    case 'PUT':
        if ($action === 'update') {
            updatePricingRule();
            $handled = true;
        } elseif ($action === 'update-fees') {
            updateExtraFees();
            $handled = true;
        }
        break;
        
    case 'DELETE':
        if ($action === 'delete') {
            deletePricingRule();
            $handled = true;
        }
        break;
}

// If no route was handled, return error
if (!$handled) {
    sendError('Method not allowed or invalid action. Method: ' . $method . ', Action: ' . ($action ?: 'none'), 405);
}

// List all pricing rules
function listPricingRules() {
    global $db;
    
    try {
        $vehicle_id = $_GET['vehicle_id'] ?? '';
        
        $sql = "SELECT pr.*, 
                       v.name as vehicle_name,
                       fl.name as from_location_name,
                       tl.name as to_location_name
                FROM pricing_rules pr
                LEFT JOIN vehicles v ON pr.vehicle_id = v.id
                LEFT JOIN locations fl ON pr.from_location_id = fl.id
                LEFT JOIN locations tl ON pr.to_location_id = tl.id
                WHERE 1=1";
        
        $params = [];
        if (!empty($vehicle_id)) {
            $sql .= " AND pr.vehicle_id = ?";
            $params[] = $vehicle_id;
        }
        
        $sql .= " ORDER BY v.name, fl.name, tl.name";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $rules = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'pricing_rules' => $rules
        ]);
    } catch (Exception $e) {
        error_log("Error listing pricing rules: " . $e->getMessage());
        sendResponse([
            'success' => true,
            'pricing_rules' => []
        ]);
    }
}

// List all locations
function listLocations() {
    global $db;
    
    $type = $_GET['type'] ?? '';
    
    $sql = "SELECT * FROM locations WHERE is_active = 1";
    $params = [];
    
    if (!empty($type)) {
        $sql .= " AND type = ?";
        $params[] = $type;
    }
    
    $sql .= " ORDER BY type, name";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    
    $locations = $stmt->fetchAll();
    
    sendResponse([
        'success' => true,
        'locations' => $locations
    ]);
}

// Get extra fees from settings
function getExtraFees() {
    global $db;
    
    $sql = "SELECT setting_key, setting_value FROM settings 
            WHERE setting_key IN ('extra_passenger_fee', 'extra_luggage_fee', 'child_seat_fee')";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    
    $settings = $stmt->fetchAll();
    
    $fees = [
        'extra_passenger_fee' => EXTRA_PASSENGER_FEE,
        'extra_luggage_fee' => EXTRA_LUGGAGE_FEE,
        'child_seat_fee' => CHILD_SEAT_FEE
    ];
    
    foreach ($settings as $setting) {
        $fees[$setting['setting_key']] = floatval($setting['setting_value']);
    }
    
    sendResponse([
        'success' => true,
        'fees' => $fees
    ]);
}

// Create pricing rule (admin only)
function createPricingRule() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required_fields = ['vehicle_id', 'from_location_id', 'to_location_id', 'fixed_price'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            sendError("Missing required field: $field");
        }
    }
    
    // Check if rule already exists
    $sql = "SELECT id FROM pricing_rules 
            WHERE vehicle_id = ? AND from_location_id = ? AND to_location_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$data['vehicle_id'], $data['from_location_id'], $data['to_location_id']]);
    
    if ($stmt->fetch()) {
        sendError('Pricing rule already exists for this route');
    }
    
    $sql = "INSERT INTO pricing_rules (vehicle_id, from_location_id, to_location_id, fixed_price, is_active) 
            VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $data['vehicle_id'],
        $data['from_location_id'],
        $data['to_location_id'],
        $data['fixed_price'],
        $data['is_active'] ?? true
    ]);
    
    if ($result) {
        $rule_id = $db->lastInsertId();
        sendResponse([
            'success' => true,
            'rule_id' => $rule_id,
            'message' => 'Pricing rule created successfully'
        ]);
    } else {
        sendError('Failed to create pricing rule', 500);
    }
}

// Update pricing rule (admin only)
function updatePricingRule() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Pricing rule ID required');
    }
    
    $updates = [];
    $params = [];
    
    $allowed_fields = ['vehicle_id', 'from_location_id', 'to_location_id', 'fixed_price', 'is_active'];
    
    foreach ($allowed_fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    if (count($updates) === 0) {
        sendError('No updates provided');
    }
    
    $params[] = $id;
    
    $sql = "UPDATE pricing_rules SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Pricing rule updated successfully'
        ]);
    } else {
        sendError('Failed to update pricing rule', 500);
    }
}

// Update extra fees (admin only)
function updateExtraFees() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $fees = [
        'extra_passenger_fee' => $data['extra_passenger_fee'] ?? null,
        'extra_luggage_fee' => $data['extra_luggage_fee'] ?? null,
        'child_seat_fee' => $data['child_seat_fee'] ?? null
    ];
    
    foreach ($fees as $key => $value) {
        if ($value !== null) {
            $sql = "INSERT INTO settings (setting_key, setting_value, setting_type) 
                    VALUES (?, ?, 'number')
                    ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()";
            $stmt = $db->prepare($sql);
            $stmt->execute([$key, $value, $value]);
        }
    }
    
    sendResponse([
        'success' => true,
        'message' => 'Extra fees updated successfully'
    ]);
}

// Calculate price based on route and vehicle
function calculatePrice() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $pickup = $data['pickup_location'] ?? '';
    $dropoff = $data['dropoff_location'] ?? '';
    $vehicle_id = $data['vehicle_id'] ?? null;
    $distance_km = $data['distance_km'] ?? null;
    
    $base_price = 75; // Default base price
    
    // Try to find matching locations
    if (!empty($pickup) && !empty($dropoff)) {
        $sql = "SELECT id FROM locations WHERE name LIKE ? OR address LIKE ? LIMIT 1";
        $stmt = $db->prepare($sql);
        
        // Try to match pickup location
        $pickup_location_id = null;
        $stmt->execute(["%$pickup%", "%$pickup%"]);
        $pickup_loc = $stmt->fetch();
        if ($pickup_loc) {
            $pickup_location_id = $pickup_loc['id'];
        }
        
        // Try to match dropoff location
        $dropoff_location_id = null;
        $stmt->execute(["%$dropoff%", "%$dropoff%"]);
        $dropoff_loc = $stmt->fetch();
        if ($dropoff_loc) {
            $dropoff_location_id = $dropoff_loc['id'];
        }
        
        // If we have both location IDs and vehicle ID, check for fixed pricing
        if ($pickup_location_id && $dropoff_location_id && $vehicle_id) {
            $sql = "SELECT fixed_price FROM pricing_rules 
                    WHERE vehicle_id = ? 
                    AND ((from_location_id = ? AND to_location_id = ?) 
                         OR (from_location_id = ? AND to_location_id = ?))
                    AND is_active = 1";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$vehicle_id, $pickup_location_id, $dropoff_location_id, 
                           $dropoff_location_id, $pickup_location_id]);
            $pricing = $stmt->fetch();
            
            if ($pricing) {
                $base_price = $pricing['fixed_price'];
            } elseif ($vehicle_id && $distance_km) {
                // Calculate based on distance
                $sql = "SELECT base_rate, per_km_rate FROM vehicles WHERE id = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$vehicle_id]);
                $vehicle = $stmt->fetch();
                
                if ($vehicle) {
                    $base_price = $vehicle['base_rate'];
                    if ($vehicle['per_km_rate'] > 0 && $distance_km > 0) {
                        $base_price += $distance_km * $vehicle['per_km_rate'];
                    }
                }
            }
        } elseif ($vehicle_id && $distance_km) {
            // Calculate based on distance if no fixed pricing
            $sql = "SELECT base_rate, per_km_rate FROM vehicles WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute([$vehicle_id]);
            $vehicle = $stmt->fetch();
            
            if ($vehicle) {
                $base_price = $vehicle['base_rate'];
                if ($vehicle['per_km_rate'] > 0 && $distance_km > 0) {
                    $base_price += $distance_km * $vehicle['per_km_rate'];
                }
            }
        }
    }
    
    // Calculate extras
    $extras_price = 0;
    $extras_breakdown = [];
    
    $adults = intval($data['adults'] ?? 1);
    $children = intval($data['children'] ?? 0);
    $front_facing_seats = intval($data['front_facing_seats'] ?? 0);
    $rear_facing_seats = intval($data['rear_facing_seats'] ?? 0);
    $booster_seats = intval($data['booster_seats'] ?? 0);
    $luggage_large = intval($data['luggage_large'] ?? 0);
    
    if ($adults > 3) {
        $extra_adults = $adults - 3;
        $fee = $extra_adults * EXTRA_PASSENGER_FEE;
        $extras_price += $fee;
        $extras_breakdown[] = "$extra_adults extra adult(s): $" . number_format($fee, 2);
    }
    
    if ($children > 0) {
        $fee = $children * EXTRA_PASSENGER_FEE;
        $extras_price += $fee;
        $extras_breakdown[] = "$children child(ren): $" . number_format($fee, 2);
    }
    
    if ($front_facing_seats > 0) {
        $fee = $front_facing_seats * CHILD_SEAT_FEE;
        $extras_price += $fee;
        $extras_breakdown[] = "$front_facing_seats front-facing seat(s): $" . number_format($fee, 2);
    }
    
    if ($rear_facing_seats > 0) {
        $fee = $rear_facing_seats * CHILD_SEAT_FEE;
        $extras_price += $fee;
        $extras_breakdown[] = "$rear_facing_seats rear-facing seat(s): $" . number_format($fee, 2);
    }
    
    if ($booster_seats > 0) {
        $fee = $booster_seats * CHILD_SEAT_FEE;
        $extras_price += $fee;
        $extras_breakdown[] = "$booster_seats booster seat(s): $" . number_format($fee, 2);
    }
    
    if ($luggage_large > 1) {
        $extra_luggage = $luggage_large - 1;
        $fee = $extra_luggage * EXTRA_LUGGAGE_FEE;
        $extras_price += $fee;
        $extras_breakdown[] = "$extra_luggage extra large luggage: $" . number_format($fee, 2);
    }
    
    $total_price = $base_price + $extras_price;
    
    sendResponse([
        'success' => true,
        'base_price' => round($base_price, 2),
        'extras_price' => round($extras_price, 2),
        'extras_breakdown' => $extras_breakdown,
        'total_price' => round($total_price, 2),
        'currency' => 'AUD'
    ]);
}

// Delete pricing rule (admin only)
function deletePricingRule() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Pricing rule ID required');
    }
    
    $sql = "DELETE FROM pricing_rules WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$id]);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Pricing rule deleted successfully'
        ]);
    } else {
        sendError('Failed to delete pricing rule', 500);
    }
}
?>

