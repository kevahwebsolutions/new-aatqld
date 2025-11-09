<?php
// Authentication API Endpoints
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/jwt.php';
require_once __DIR__ . '/../../utils/email.php';

// Set CORS headers
setCorsHeaders();

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Initialize database
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    sendError('Database connection failed', 500);
}

// Route the request
switch ($method) {
    case 'POST':
        if ($action === 'login') {
            login();
        } elseif ($action === 'register') {
            register();
        } elseif ($action === 'forgot-password') {
            forgotPassword();
        } elseif ($action === 'reset-password') {
            resetPassword();
        } elseif ($action === 'refresh') {
            refreshToken();
        }
        break;
        
    case 'GET':
        if ($action === 'profile') {
            getProfile();
        } elseif ($action === 'verify') {
            verifyEmail();
        }
        break;
        
    case 'PUT':
        if ($action === 'update-profile') {
            updateProfile();
        } elseif ($action === 'change-password') {
            changePassword();
        }
        break;
        
    case 'DELETE':
        if ($action === 'logout') {
            logout();
        }
        break;
        
    default:
        sendError('Method not allowed', 405);
}

// User login
function login() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['email']) || empty($data['password'])) {
        sendError('Email and password required');
    }
    
    $email = sanitizeInput($data['email']);
    $password = $data['password'];
    
    // Get user from database
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);
    
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        sendError('Invalid email or password', 401);
    }
    
    // Check if email is verified
    if (!$user['email_verified']) {
        sendError('Please verify your email address first');
    }
    
    // Generate JWT token
    $token_payload = [
        'id' => $user['id'],
        'email' => $user['email'],
        'role' => $user['role'],
        'name' => $user['first_name'] . ' ' . $user['last_name']
    ];
    
    $token = JWTAuth::encode($token_payload);
    
    // Update last login
    $sql = "UPDATE users SET updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$user['id']]);
    
    sendResponse([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['first_name'] . ' ' . $user['last_name'],
            'role' => $user['role'],
            'phone' => $user['phone']
        ],
        'message' => 'Login successful'
    ]);
}

// User registration
function register() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    if (empty($data['email']) || empty($data['password']) || empty($data['first_name']) || empty($data['last_name'])) {
        sendError('All fields are required');
    }
    
    $email = sanitizeInput($data['email']);
    $password = $data['password'];
    $first_name = sanitizeInput($data['first_name']);
    $last_name = sanitizeInput($data['last_name']);
    $phone = sanitizeInput($data['phone'] ?? '');
    
    // Validate email
    if (!validateEmail($email)) {
        sendError('Invalid email address');
    }
    
    // Validate password strength
    if (strlen($password) < 8) {
        sendError('Password must be at least 8 characters long');
    }
    
    // Check if email already exists
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        sendError('Email already registered');
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate verification token
    $verification_token = bin2hex(random_bytes(32));
    
    // Insert new user
    $sql = "INSERT INTO users (email, password, first_name, last_name, phone, role, email_verified) 
            VALUES (?, ?, ?, ?, ?, 'customer', FALSE)";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $email,
        $hashed_password,
        $first_name,
        $last_name,
        $phone
    ]);
    
    if ($result) {
        $user_id = $db->lastInsertId();
        
        // Send verification email
        $emailService = new EmailService();
        $verification_link = BASE_URL . "/backend/api/auth/?action=verify&token=$verification_token&email=$email";
        
        $subject = "Verify Your Email - Andrew's Airport Transfers";
        $message = "
            <h2>Welcome to Andrew's Airport Transfers!</h2>
            <p>Please click the link below to verify your email address:</p>
            <a href='$verification_link' style='display: inline-block; padding: 10px 20px; background: #0000ff; color: white; text-decoration: none; border-radius: 5px;'>Verify Email</a>
            <p>Or copy this link: $verification_link</p>
        ";
        
        $emailService->sendEmail($email, "$first_name $last_name", $subject, $message);
        
        sendResponse([
            'success' => true,
            'message' => 'Registration successful. Please check your email to verify your account.'
        ]);
    } else {
        sendError('Registration failed', 500);
    }
}

// Get user profile
function getProfile() {
    global $db;
    
    $user = JWTAuth::authenticate();
    
    $sql = "SELECT id, email, first_name, last_name, phone, role, created_at 
            FROM users WHERE id = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$user['id']]);
    
    $profile = $stmt->fetch();
    
    if ($profile) {
        // Get user's booking history
        $sql = "SELECT COUNT(*) as total_bookings, 
                       SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed_bookings
                FROM bookings 
                WHERE user_id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$user['id']]);
        
        $booking_stats = $stmt->fetch();
        
        $profile['booking_stats'] = $booking_stats;
        
        sendResponse($profile);
    } else {
        sendError('Profile not found', 404);
    }
}

// Update user profile
function updateProfile() {
    global $db;
    
    $user = JWTAuth::authenticate();
    $data = json_decode(file_get_contents('php://input'), true);
    
    $updates = [];
    $params = [];
    
    if (!empty($data['first_name'])) {
        $updates[] = "first_name = ?";
        $params[] = sanitizeInput($data['first_name']);
    }
    
    if (!empty($data['last_name'])) {
        $updates[] = "last_name = ?";
        $params[] = sanitizeInput($data['last_name']);
    }
    
    if (!empty($data['phone'])) {
        if (!validatePhone($data['phone'])) {
            sendError('Invalid phone number');
        }
        $updates[] = "phone = ?";
        $params[] = sanitizeInput($data['phone']);
    }
    
    if (count($updates) === 0) {
        sendError('No updates provided');
    }
    
    $updates[] = "updated_at = NOW()";
    $params[] = $user['id'];
    
    $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Profile updated successfully'
        ]);
    } else {
        sendError('Failed to update profile', 500);
    }
}

// Change password
function changePassword() {
    global $db;
    
    $user = JWTAuth::authenticate();
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['current_password']) || empty($data['new_password'])) {
        sendError('Current and new passwords required');
    }
    
    // Verify current password
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$user['id']]);
    
    $result = $stmt->fetch();
    
    if (!password_verify($data['current_password'], $result['password'])) {
        sendError('Current password is incorrect');
    }
    
    // Validate new password
    if (strlen($data['new_password']) < 8) {
        sendError('New password must be at least 8 characters long');
    }
    
    // Update password
    $hashed_password = password_hash($data['new_password'], PASSWORD_DEFAULT);
    
    $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$hashed_password, $user['id']]);
    
    if ($result) {
        sendResponse([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    } else {
        sendError('Failed to change password', 500);
    }
}

// Verify email
function verifyEmail() {
    global $db;
    
    $token = $_GET['token'] ?? '';
    $email = $_GET['email'] ?? '';
    
    if (empty($token) || empty($email)) {
        sendError('Invalid verification link');
    }
    
    // Update user's email_verified status
    $sql = "UPDATE users SET email_verified = TRUE, updated_at = NOW() WHERE email = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$email]);
    
    if ($result && $stmt->rowCount() > 0) {
        // Redirect to success page
        header("Location: " . BASE_URL . "/verification-success.html");
        exit();
    } else {
        sendError('Invalid or expired verification link');
    }
}

// Forgot password
function forgotPassword() {
    global $db;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['email'])) {
        sendError('Email required');
    }
    
    $email = sanitizeInput($data['email']);
    
    // Check if user exists
    $sql = "SELECT id, first_name, last_name FROM users WHERE email = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);
    
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store reset token (you might want to create a separate table for this)
        // For now, we'll send it via email
        
        $emailService = new EmailService();
        $reset_link = BASE_URL . "/reset-password.html?token=$reset_token&email=$email";
        
        $subject = "Password Reset - Andrew's Airport Transfers";
        $message = "
            <h2>Password Reset Request</h2>
            <p>You requested to reset your password. Click the link below to reset it:</p>
            <a href='$reset_link' style='display: inline-block; padding: 10px 20px; background: #0000ff; color: white; text-decoration: none; border-radius: 5px;'>Reset Password</a>
            <p>This link will expire in 1 hour.</p>
            <p>If you didn't request this, please ignore this email.</p>
        ";
        
        $emailService->sendEmail($email, $user['first_name'] . ' ' . $user['last_name'], $subject, $message);
    }
    
    // Always return success to prevent email enumeration
    sendResponse([
        'success' => true,
        'message' => 'If an account exists with this email, a password reset link has been sent.'
    ]);
}

// Logout (optional - mainly for token invalidation if implementing blacklist)
function logout() {
    // In a real implementation, you might want to blacklist the token
    sendResponse([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
}

// Refresh token
function refreshToken() {
    $user = JWTAuth::authenticate();
    
    // Generate new token
    $token = JWTAuth::encode($user);
    
    sendResponse([
        'success' => true,
        'token' => $token
    ]);
}
?>
