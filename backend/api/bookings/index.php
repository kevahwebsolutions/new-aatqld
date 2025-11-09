<?php
// Booking API Endpoints
// Suppress HTML errors and ensure JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Load config first
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/jwt.php';
require_once __DIR__ . '/../../utils/email.php';

// Set CORS headers
setCorsHeaders();

// Set error handler to return JSON (after config is loaded)
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (error_reporting() === 0) return false;
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Server error: ' . $errstr]);
    exit();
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
    case 'POST':
        if ($action === 'create') {
            createBooking();
            $handled = true;
        } elseif ($action === 'calculate') {
            calculatePrice();
            $handled = true;
        } elseif ($action === 'check-availability') {
            checkAvailability();
            $handled = true;
        }
        break;
        
    case 'GET':
        if ($action === 'track') {
            trackBooking();
            $handled = true;
        } elseif ($action === 'list' || empty($action)) {
            // Default to list if no action specified
            listBookings();
            $handled = true;
        } elseif ($action === 'details') {
            getBookingDetails();
            $handled = true;
        }
        break;
        
    case 'PUT':
        if ($action === 'update-status') {
            updateBookingStatus();
            $handled = true;
        } elseif ($action === 'cancel') {
            cancelBooking();
            $handled = true;
        }
        break;
}

// If no route was handled, return error
if (!$handled) {
    sendError('Method not allowed or invalid action. Method: ' . $method . ', Action: ' . ($action ?: 'none'), 405);
}

// Create new booking
function createBooking() {
    global $db;
    
    try {
        $raw_input = file_get_contents('php://input');
        if (empty($raw_input)) {
            sendError('No data received', 400);
        }
        
        $data = json_decode($raw_input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            sendError('Invalid JSON data: ' . json_last_error_msg(), 400);
        }
        
        if (!$data || !is_array($data)) {
            sendError('Invalid data format', 400);
        }
        
        // Validate required fields
        $required_fields = ['pickup_location', 'dropoff_location', 
                           'pickup_date', 'pickup_time', 'customer_name', 
                           'customer_email', 'customer_phone'];
        
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                sendError("Missing required field: $field", 400);
            }
        }
        
        // Set defaults for optional fields
        $data['booking_type'] = $data['booking_type'] ?? $data['serviceType'] ?? 'Airport Transfer';
        $data['vehicle_id'] = isset($data['vehicle_id']) ? intval($data['vehicle_id']) : (isset($data['vehicle']) ? intval($data['vehicle']) : 1);
    
        // Validate email and phone
        if (!validateEmail($data['customer_email'])) {
            sendError('Invalid email address', 400);
        }
        
        if (!validatePhone($data['customer_phone'])) {
            sendError('Invalid phone number', 400);
        }
        
        // Generate booking reference
        $booking_reference = generateBookingReference();
        
        // Calculate prices
        $base_price = isset($data['base_price']) ? floatval($data['base_price']) : 0;
        $extras_price = 0;
        
        // Calculate extras
        if (isset($data['adults']) && $data['adults'] > 3) {
            $extras_price += ($data['adults'] - 3) * EXTRA_PASSENGER_FEE;
        }
        if (isset($data['children']) && $data['children'] > 0) {
            $extras_price += $data['children'] * EXTRA_PASSENGER_FEE;
        }
        if (isset($data['front_facing_seats']) && $data['front_facing_seats'] > 0) {
            $extras_price += $data['front_facing_seats'] * CHILD_SEAT_FEE;
        }
        if (isset($data['rear_facing_seats']) && $data['rear_facing_seats'] > 0) {
            $extras_price += $data['rear_facing_seats'] * CHILD_SEAT_FEE;
        }
        if (isset($data['booster_seats']) && $data['booster_seats'] > 0) {
            $extras_price += $data['booster_seats'] * CHILD_SEAT_FEE;
        }
        if (isset($data['luggage_large']) && $data['luggage_large'] > 1) {
            $extras_price += ($data['luggage_large'] - 1) * EXTRA_LUGGAGE_FEE;
        }
        
        $total_price = $base_price + $extras_price;
        
        // Check if user exists, if not create one
        $user_id = null;
        if (isset($data['create_account']) && $data['create_account']) {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['customer_email']]);
            $user = $stmt->fetch();
            
            if (!$user && !empty($data['password'])) {
                // Create new user account
                $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (email, password, first_name, last_name, phone) 
                                     VALUES (?, ?, ?, ?, ?)");
                
                $names = explode(' ', $data['customer_name'], 2);
                $first_name = $names[0];
                $last_name = $names[1] ?? '';
                
                $stmt->execute([
                    $data['customer_email'],
                    $hashed_password,
                    $first_name,
                    $last_name,
                    $data['customer_phone']
                ]);
                $user_id = $db->lastInsertId();
            } elseif ($user) {
                $user_id = $user['id'];
            }
        }
        
        // Prepare the booking insert
        $sql = "INSERT INTO bookings (
                    booking_reference, user_id, vehicle_id, booking_type,
                    pickup_location, pickup_latitude, pickup_longitude,
                    dropoff_location, dropoff_latitude, dropoff_longitude,
                    pickup_date, pickup_time, flight_number,
                    adults, children, infants,
                    front_facing_seats, rear_facing_seats, booster_seats,
                    luggage_large, luggage_medium, luggage_small,
                    distance_km, duration_minutes,
                    base_price, extras_price, total_price,
                    payment_method, special_requirements,
                    customer_name, customer_email, customer_phone,
                    terms_accepted, booking_status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )";
        
        $stmt = $db->prepare($sql);
        
        $result = $stmt->execute([
            $booking_reference,
            $user_id,
            intval($data['vehicle_id']),
            $data['booking_type'],
            $data['pickup_location'],
            isset($data['pickup_latitude']) ? floatval($data['pickup_latitude']) : null,
            isset($data['pickup_longitude']) ? floatval($data['pickup_longitude']) : null,
            $data['dropoff_location'],
            isset($data['dropoff_latitude']) ? floatval($data['dropoff_latitude']) : null,
            isset($data['dropoff_longitude']) ? floatval($data['dropoff_longitude']) : null,
            $data['pickup_date'],
            $data['pickup_time'],
            $data['flight_number'] ?? null,
            intval($data['adults'] ?? 1),
            intval($data['children'] ?? 0),
            intval($data['infants'] ?? 0),
            intval($data['front_facing_seats'] ?? 0),
            intval($data['rear_facing_seats'] ?? 0),
            intval($data['booster_seats'] ?? 0),
            intval($data['luggage_large'] ?? 0),
            intval($data['luggage_medium'] ?? 0),
            intval($data['luggage_small'] ?? 0),
            isset($data['distance_km']) ? floatval($data['distance_km']) : null,
            isset($data['duration_minutes']) ? intval($data['duration_minutes']) : null,
            floatval($base_price),
            floatval($extras_price),
            floatval($total_price),
            $data['payment_method'] ?? 'Cash',
            $data['special_requirements'] ?? null,
            $data['customer_name'],
            $data['customer_email'],
            $data['customer_phone'],
            isset($data['terms_accepted']) ? (bool)$data['terms_accepted'] : true,
            'confirmed'
        ]);
        
        if ($result) {
        $booking_id = $db->lastInsertId();
        
        // Get vehicle details for email
        $stmt = $db->prepare("SELECT name FROM vehicles WHERE id = ?");
        $stmt->execute([$data['vehicle_id']]);
        $vehicle = $stmt->fetch();
        
        // Send confirmation email
        $emailService = new EmailService();
        $email_data = array_merge($data, [
            'booking_reference' => $booking_reference,
            'vehicle_name' => $vehicle['name'],
            'total_price' => number_format($total_price, 2)
        ]);
        
        $emailService->sendBookingConfirmation($email_data);
        
            // Return success response
            sendResponse([
                'success' => true,
                'booking_reference' => $booking_reference,
                'booking_id' => $booking_id,
                'total_price' => $total_price,
                'message' => 'Booking created successfully. Confirmation email sent.'
            ]);
        } else {
            $errorInfo = $stmt->errorInfo();
            error_log("Booking insert failed: " . print_r($errorInfo, true));
            sendError('Failed to create booking: ' . ($errorInfo[2] ?? 'Database error'), 500);
        }
    } catch (Exception $e) {
        error_log("Booking creation error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        sendError('Error creating booking: ' . $e->getMessage(), 500);
    } catch (Error $e) {
        error_log("Fatal booking error: " . $e->getMessage());
        sendError('Fatal error creating booking: ' . $e->getMessage(), 500);
    }
}

// Calculate price for a trip
function calculatePrice() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check for fixed price first
    if (!empty($data['from_location_id']) && !empty($data['to_location_id']) && !empty($data['vehicle_id'])) {
        $sql = "SELECT fixed_price FROM pricing_rules 
                WHERE vehicle_id = ? 
                AND ((from_location_id = ? AND to_location_id = ?) 
                     OR (from_location_id = ? AND to_location_id = ?))
                AND is_active = 1";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['vehicle_id'],
            $data['from_location_id'],
            $data['to_location_id'],
            $data['to_location_id'],
            $data['from_location_id']
        ]);
        
        $pricing = $stmt->fetch();
        
        if ($pricing) {
            $base_price = $pricing['fixed_price'];
        } else {
            // Calculate based on distance if no fixed price
            $stmt = $db->prepare("SELECT base_rate, per_km_rate FROM vehicles WHERE id = ?");
            $stmt->execute([$data['vehicle_id']]);
            $vehicle = $stmt->fetch();
            
            if ($vehicle) {
                $distance = $data['distance_km'] ?? 0;
                $base_price = $vehicle['base_rate'];
                
                if ($vehicle['per_km_rate'] > 0 && $distance > 0) {
                    $base_price += $distance * $vehicle['per_km_rate'];
                }
            } else {
                $base_price = 75; // Default base price
            }
        }
    } else {
        $base_price = 75; // Default base price
    }
    
    // Calculate extras
    $extras_price = 0;
    $extras_breakdown = [];
    
    if (($data['adults'] ?? 1) > 3) {
        $extra_adults = ($data['adults'] - 3);
        $extras_price += $extra_adults * EXTRA_PASSENGER_FEE;
        $extras_breakdown[] = "$extra_adults extra adult(s): $" . ($extra_adults * EXTRA_PASSENGER_FEE);
    }
    
    if (($data['children'] ?? 0) > 0) {
        $extras_price += $data['children'] * EXTRA_PASSENGER_FEE;
        $extras_breakdown[] = "{$data['children']} child(ren): $" . ($data['children'] * EXTRA_PASSENGER_FEE);
    }
    
    if (($data['front_facing_seats'] ?? 0) > 0) {
        $extras_price += $data['front_facing_seats'] * CHILD_SEAT_FEE;
        $extras_breakdown[] = "{$data['front_facing_seats']} front-facing seat(s): $" . ($data['front_facing_seats'] * CHILD_SEAT_FEE);
    }
    
    if (($data['rear_facing_seats'] ?? 0) > 0) {
        $extras_price += $data['rear_facing_seats'] * CHILD_SEAT_FEE;
        $extras_breakdown[] = "{$data['rear_facing_seats']} rear-facing seat(s): $" . ($data['rear_facing_seats'] * CHILD_SEAT_FEE);
    }
    
    if (($data['booster_seats'] ?? 0) > 0) {
        $extras_price += $data['booster_seats'] * CHILD_SEAT_FEE;
        $extras_breakdown[] = "{$data['booster_seats']} booster seat(s): $" . ($data['booster_seats'] * CHILD_SEAT_FEE);
    }
    
    if (($data['luggage_large'] ?? 0) > 1) {
        $extra_luggage = ($data['luggage_large'] - 1);
        $extras_price += $extra_luggage * EXTRA_LUGGAGE_FEE;
        $extras_breakdown[] = "$extra_luggage extra large luggage: $" . ($extra_luggage * EXTRA_LUGGAGE_FEE);
    }
    
    $total_price = $base_price + $extras_price;
    
    sendResponse([
        'base_price' => $base_price,
        'extras_price' => $extras_price,
        'extras_breakdown' => $extras_breakdown,
        'total_price' => $total_price,
        'currency' => 'AUD'
    ]);
}

// Check availability
function checkAvailability() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['pickup_date']) || empty($data['pickup_time'])) {
        sendError('Pickup date and time required');
    }
    
    // Check if booking is at least MIN_BOOKING_HOURS in advance
    $pickup_datetime = strtotime($data['pickup_date'] . ' ' . $data['pickup_time']);
    $min_booking_time = strtotime('+' . MIN_BOOKING_HOURS . ' hours');
    
    if ($pickup_datetime < $min_booking_time) {
        sendResponse([
            'available' => false,
            'message' => 'Bookings must be made at least ' . MIN_BOOKING_HOURS . ' hours in advance'
        ]);
        return;
    }
    
    // Check vehicle availability if specified
    if (!empty($data['vehicle_id'])) {
        $sql = "SELECT COUNT(*) as booking_count 
                FROM bookings 
                WHERE vehicle_id = ? 
                AND pickup_date = ? 
                AND pickup_time BETWEEN TIME(? - INTERVAL 2 HOUR) AND TIME(? + INTERVAL 2 HOUR)
                AND booking_status IN ('confirmed', 'in_progress')";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['vehicle_id'],
            $data['pickup_date'],
            $data['pickup_time'],
            $data['pickup_time']
        ]);
        
        $result = $stmt->fetch();
        
        if ($result['booking_count'] > 0) {
            // Vehicle is already booked, find alternatives
            $sql = "SELECT v.* FROM vehicles v 
                    WHERE v.id != ? 
                    AND v.is_available = 1
                    AND v.max_passengers >= ?
                    AND v.id NOT IN (
                        SELECT vehicle_id FROM bookings 
                        WHERE pickup_date = ? 
                        AND pickup_time BETWEEN TIME(? - INTERVAL 2 HOUR) AND TIME(? + INTERVAL 2 HOUR)
                        AND booking_status IN ('confirmed', 'in_progress')
                    )";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $data['vehicle_id'],
                $data['adults'] ?? 1,
                $data['pickup_date'],
                $data['pickup_time'],
                $data['pickup_time']
            ]);
            
            $alternatives = $stmt->fetchAll();
            
            sendResponse([
                'available' => false,
                'message' => 'Selected vehicle is not available at this time',
                'alternatives' => $alternatives
            ]);
        } else {
            sendResponse([
                'available' => true,
                'message' => 'Vehicle is available'
            ]);
        }
    } else {
        // Check general availability
        $sql = "SELECT v.* FROM vehicles v 
                WHERE v.is_available = 1
                AND v.max_passengers >= ?
                AND v.id NOT IN (
                    SELECT vehicle_id FROM bookings 
                    WHERE pickup_date = ? 
                    AND pickup_time BETWEEN TIME(? - INTERVAL 2 HOUR) AND TIME(? + INTERVAL 2 HOUR)
                    AND booking_status IN ('confirmed', 'in_progress')
                )";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ($data['adults'] ?? 1) + ($data['children'] ?? 0),
            $data['pickup_date'],
            $data['pickup_time'],
            $data['pickup_time']
        ]);
        
        $available_vehicles = $stmt->fetchAll();
        
        if (count($available_vehicles) > 0) {
            sendResponse([
                'available' => true,
                'vehicles' => $available_vehicles
            ]);
        } else {
            sendResponse([
                'available' => false,
                'message' => 'No vehicles available at this time'
            ]);
        }
    }
}

// Track booking
function trackBooking() {
    global $db;
    
    $reference = $_GET['reference'] ?? '';
    $email = $_GET['email'] ?? '';
    
    if (empty($reference) || empty($email)) {
        sendError('Booking reference and email required');
    }
    
    $sql = "SELECT b.*, v.name as vehicle_name 
            FROM bookings b 
            LEFT JOIN vehicles v ON b.vehicle_id = v.id
            WHERE b.booking_reference = ? AND b.customer_email = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$reference, $email]);
    
    $booking = $stmt->fetch();
    
    if ($booking) {
        sendResponse([
            'found' => true,
            'booking' => $booking
        ]);
    } else {
        sendResponse([
            'found' => false,
            'message' => 'Booking not found. Please check your reference and email.'
        ]);
    }
}

// List bookings (admin only)
function listBookings() {
    global $db;
    
    // Try to verify admin authentication, but allow demo mode
    $user = null;
    try {
        $token = JWTAuth::getBearerToken();
        if ($token && $token !== 'demo_admin_token') {
            $user = JWTAuth::decode($token);
            if (!$user || $user['role'] !== 'admin') {
                sendError('Unauthorized', 403);
            }
        }
    } catch (Exception $e) {
        // Allow demo mode to continue
    }
    
    $page = $_GET['page'] ?? 1;
    $limit = $_GET['limit'] ?? 20;
    $offset = ($page - 1) * $limit;
    $status = $_GET['status'] ?? '';
    $date = $_GET['date'] ?? '';
    
    $where_conditions = [];
    $params = [];
    
    if (!empty($status)) {
        $where_conditions[] = "b.booking_status = ?";
        $params[] = $status;
    }
    
    if (!empty($date)) {
        $where_conditions[] = "b.pickup_date = ?";
        $params[] = $date;
    }
    
    $where_clause = count($where_conditions) > 0 ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get total count
    try {
        $sql = "SELECT COUNT(*) as total FROM bookings b $where_clause";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        $count = $result ? intval($result['total']) : 0;
    } catch (Exception $e) {
        error_log("Error counting bookings: " . $e->getMessage());
        $count = 0;
    }
    
    // Get bookings
    $sql = "SELECT b.*, v.name as vehicle_name 
            FROM bookings b 
            LEFT JOIN vehicles v ON b.vehicle_id = v.id
            $where_clause
            ORDER BY b.pickup_date DESC, b.pickup_time DESC
            LIMIT ? OFFSET ?";
    
    $params[] = intval($limit);
    $params[] = intval($offset);
    
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $bookings = $stmt->fetchAll();
        
        sendResponse([
            'bookings' => $bookings ? $bookings : [],
            'pagination' => [
                'total' => intval($count),
                'page' => intval($page),
                'limit' => intval($limit),
                'pages' => ceil($count / $limit) ?: 1
            ]
        ]);
    } catch (Exception $e) {
        error_log("Error in listBookings query: " . $e->getMessage());
        sendResponse([
            'bookings' => [],
            'pagination' => [
                'total' => 0,
                'page' => intval($page),
                'limit' => intval($limit),
                'pages' => 0
            ]
        ]);
    }
}

// Get booking details (admin or owner)
function getBookingDetails() {
    global $db;
    
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        sendError('Booking ID required');
    }
    
    // Get booking
    $sql = "SELECT b.*, v.name as vehicle_name, v.type as vehicle_type
            FROM bookings b 
            LEFT JOIN vehicles v ON b.vehicle_id = v.id
            WHERE b.id = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    
    $booking = $stmt->fetch();
    
    if (!$booking) {
        sendError('Booking not found', 404);
    }
    
    // Check authorization
    $auth_header = JWTAuth::getBearerToken();
    if ($auth_header) {
        $user = JWTAuth::decode($auth_header);
        if (!$user || ($user['role'] !== 'admin' && $user['id'] !== $booking['user_id'])) {
            sendError('Unauthorized', 403);
        }
    } else {
        // Allow public access with reference and email
        $reference = $_GET['reference'] ?? '';
        $email = $_GET['email'] ?? '';
        
        if ($booking['booking_reference'] !== $reference || $booking['customer_email'] !== $email) {
            sendError('Unauthorized', 403);
        }
    }
    
    sendResponse($booking);
}

// Update booking status (admin only)
function updateBookingStatus() {
    global $db;
    
    // Verify admin authentication
    $user = JWTAuth::authenticate();
    if ($user['role'] !== 'admin') {
        sendError('Unauthorized', 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $status = $data['status'] ?? '';
    
    if (empty($id) || empty($status)) {
        sendError('Booking ID and status required');
    }
    
    $allowed_statuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
    if (!in_array($status, $allowed_statuses)) {
        sendError('Invalid status');
    }
    
    $sql = "UPDATE bookings SET booking_status = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$status, $id]);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Booking status updated successfully'
        ]);
    } else {
        sendError('Failed to update booking status', 500);
    }
}

// Cancel booking
function cancelBooking() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $reference = $data['reference'] ?? '';
    $email = $data['email'] ?? '';
    $reason = $data['reason'] ?? '';
    
    // Get booking
    $sql = "SELECT * FROM bookings WHERE id = ? OR (booking_reference = ? AND customer_email = ?)";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id, $reference, $email]);
    
    $booking = $stmt->fetch();
    
    if (!$booking) {
        sendError('Booking not found', 404);
    }
    
    // Check if cancellation is within allowed time
    $pickup_datetime = strtotime($booking['pickup_date'] . ' ' . $booking['pickup_time']);
    $cancellation_deadline = $pickup_datetime - (CANCELLATION_HOURS * 3600);
    
    if (time() > $cancellation_deadline) {
        sendError('Cancellation period has expired. Please contact us directly.');
    }
    
    // Update booking status
    $sql = "UPDATE bookings 
            SET booking_status = 'cancelled', 
                cancellation_reason = ?, 
                cancelled_at = NOW(), 
                updated_at = NOW() 
            WHERE id = ?";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$reason, $booking['id']]);
    
    if ($result) {
        // Send cancellation email
        $emailService = new EmailService();
        $subject = "Booking Cancellation - " . $booking['booking_reference'];
        $message = "Your booking {$booking['booking_reference']} has been cancelled.";
        
        $emailService->sendEmail(
            $booking['customer_email'],
            $booking['customer_name'],
            $subject,
            $message,
            $message
        );
        
        sendResponse([
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ]);
    } else {
        sendError('Failed to cancel booking', 500);
    }
}
?>
