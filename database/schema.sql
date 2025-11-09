-- Andrew's Airport Transfers Database Schema
-- Database: aat_booking_system

CREATE DATABASE IF NOT EXISTS aat_booking_system;
USE aat_booking_system;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    role ENUM('customer', 'admin') DEFAULT 'customer',
    email_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

-- Fleet/Vehicles table
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50) NOT NULL,
    category ENUM('Sedan', 'SUV', 'People Mover') NOT NULL,
    max_passengers INT NOT NULL,
    max_luggage_large INT DEFAULT 0,
    max_luggage_medium INT DEFAULT 0,
    max_luggage_small INT DEFAULT 0,
    base_rate DECIMAL(10, 2) NOT NULL,
    per_km_rate DECIMAL(5, 2) DEFAULT 0,
    is_available BOOLEAN DEFAULT TRUE,
    features TEXT,
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Airports and Locations
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    type ENUM('airport', 'area', 'custom') NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    address TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Pricing Rules
CREATE TABLE pricing_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT,
    from_location_id INT,
    to_location_id INT,
    fixed_price DECIMAL(10, 2),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (from_location_id) REFERENCES locations(id) ON DELETE CASCADE,
    FOREIGN KEY (to_location_id) REFERENCES locations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_route (vehicle_id, from_location_id, to_location_id)
);

-- Bookings table
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_reference VARCHAR(20) UNIQUE NOT NULL,
    user_id INT,
    vehicle_id INT,
    booking_type ENUM('Door-to-Door Transfer', 'Airport Transfer', 'Hourly Package', 'Business Transfer', 'Wedding Car Hire', 'Special Occasion') NOT NULL,
    pickup_location TEXT NOT NULL,
    pickup_latitude DECIMAL(10, 8),
    pickup_longitude DECIMAL(11, 8),
    dropoff_location TEXT NOT NULL,
    dropoff_latitude DECIMAL(10, 8),
    dropoff_longitude DECIMAL(11, 8),
    pickup_date DATE NOT NULL,
    pickup_time TIME NOT NULL,
    flight_number VARCHAR(20),
    adults INT DEFAULT 1,
    children INT DEFAULT 0,
    infants INT DEFAULT 0,
    front_facing_seats INT DEFAULT 0,
    rear_facing_seats INT DEFAULT 0,
    booster_seats INT DEFAULT 0,
    luggage_large INT DEFAULT 0,
    luggage_medium INT DEFAULT 0,
    luggage_small INT DEFAULT 0,
    distance_km DECIMAL(10, 2),
    duration_minutes INT,
    base_price DECIMAL(10, 2) NOT NULL,
    extras_price DECIMAL(10, 2) DEFAULT 0,
    total_price DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('Credit Card', 'Bank Transfer', 'Cash', 'PayID') DEFAULT 'Cash',
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    booking_status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    special_requirements TEXT,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    terms_accepted BOOLEAN DEFAULT FALSE,
    cancellation_reason TEXT,
    cancelled_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    INDEX idx_booking_ref (booking_reference),
    INDEX idx_pickup_date (pickup_date),
    INDEX idx_status (booking_status)
);

-- Email Templates
CREATE TABLE email_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    variables TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Email Logs
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    error_message TEXT,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Testimonials
CREATE TABLE testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    review TEXT NOT NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Settings
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Availability Calendar
CREATE TABLE availability_calendar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT,
    date DATE NOT NULL,
    time_slot TIME,
    is_available BOOLEAN DEFAULT TRUE,
    booking_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    UNIQUE KEY unique_slot (vehicle_id, date, time_slot)
);

-- Insert default data
INSERT INTO vehicles (name, type, category, max_passengers, max_luggage_large, max_luggage_medium, max_luggage_small, base_rate, features) VALUES
('Tesla Model 3', 'Luxury Sedan', 'Sedan', 4, 1, 1, 1, 75.00, 'Electric, Premium Sound System, Autopilot'),
('KIA EV 9', 'Luxury SUV', 'SUV', 6, 1, 2, 2, 75.00, 'Electric, 7 Seats, Premium Interior'),
('Kia Carnival', 'Luxury People Mover', 'People Mover', 6, 2, 2, 2, 75.00, 'Spacious, Entertainment System, Comfort Seats'),
('Hyundai Palisade', 'Luxury SUV', 'SUV', 6, 2, 2, 2, 75.00, 'Premium Interior, Safety Features, Quiet Cabin'),
('Toyota Kluger', 'Luxury SUV', 'SUV', 6, 1, 2, 2, 75.00, 'Hybrid, Reliable, Comfortable'),
('Toyota Camry', 'Luxury Sedan', 'Sedan', 4, 1, 1, 1, 75.00, 'Hybrid, Fuel Efficient, Smooth Ride');

-- Insert default locations
INSERT INTO locations (name, type, address) VALUES
('Sunshine Coast Airport', 'airport', 'Friendship Ave, Marcoola QLD 4564'),
('Brisbane Domestic Airport', 'airport', 'Airport Dr, Brisbane Airport QLD 4008'),
('Brisbane International Airport', 'airport', 'Airport Dr, Brisbane Airport QLD 4008'),
('Gold Coast Airport', 'airport', 'Eastern Ave, Bilinga QLD 4225'),
('Caloundra', 'area', 'Caloundra QLD 4551'),
('Mooloolaba', 'area', 'Mooloolaba QLD 4557'),
('Noosa', 'area', 'Noosa Heads QLD 4567');

-- Insert sample pricing rules (from the provided pricing)
INSERT INTO pricing_rules (vehicle_id, from_location_id, to_location_id, fixed_price) VALUES
-- Tesla Model 3 prices
(1, 1, 5, 99.00), -- Sunshine Coast Airport to Caloundra
(1, 1, 6, 75.00), -- Sunshine Coast Airport to Mooloolaba
(1, 1, 7, 99.00), -- Sunshine Coast Airport to Noosa
(1, 2, 7, 299.00), -- Brisbane Airport to Noosa
(1, 2, 6, 230.00), -- Brisbane Airport to Mooloolaba
(1, 2, 5, 230.00); -- Brisbane Airport to Caloundra

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('extra_passenger_fee', '10', 'number', 'Additional fee per extra passenger'),
('extra_luggage_fee', '10', 'number', 'Additional fee per extra luggage'),
('child_seat_fee', '10', 'number', 'Additional fee per child seat'),
('google_maps_api_key', '', 'text', 'Google Maps API Key'),
('sendgrid_api_key', '', 'text', 'SendGrid API Key'),
('admin_email', 'book@aatqld.com', 'text', 'Admin notification email'),
('business_phone', '+61 413 331 147', 'text', 'Business phone number'),
('booking_advance_hours', '24', 'number', 'Minimum hours in advance for booking'),
('cancellation_hours', '24', 'number', 'Hours before trip for free cancellation');

-- Insert sample testimonials
INSERT INTO testimonials (customer_name, rating, review, is_featured) VALUES
('Emily T.', 5, 'I was impressed with how fast and efficient my airport transfer was. The vehicle was clean and well-maintained, and the driver was courteous and professional. Andrews Airport Transfers made my travel experience stress-free. Will definitely use them for my future trips', TRUE),
('Sarah J.', 5, 'I''ve used Andrew''s Airport Transfers multiple times, and each experience has been fantastic. The drivers are always punctual and the rides are incredibly comfortable. I appreciate the reliability and convenience they offer. Highly recommend!', TRUE),
('Michael R.', 5, 'Outstanding service! From the seamless booking process to the quick, smooth ride, Andrew''s Airport Transfers exceeded my expectations. The attention to detail and commitment to safety gave me complete peace of mind. I''ll definitely be using them again!', TRUE);

-- Insert email templates
INSERT INTO email_templates (name, subject, body, variables) VALUES
('booking_confirmation', 'Booking Confirmation - {{booking_reference}}', 
'Dear {{customer_name}},\n\nThank you for booking with Andrew''s Airport Transfers.\n\nBooking Reference: {{booking_reference}}\nPickup: {{pickup_location}}\nDropoff: {{dropoff_location}}\nDate: {{pickup_date}}\nTime: {{pickup_time}}\nVehicle: {{vehicle_name}}\nTotal Price: ${{total_price}}\n\nWe look forward to serving you.\n\nBest regards,\nAndrew''s Airport Transfers', 
'customer_name,booking_reference,pickup_location,dropoff_location,pickup_date,pickup_time,vehicle_name,total_price'),
('booking_cancellation', 'Booking Cancellation - {{booking_reference}}', 
'Dear {{customer_name}},\n\nYour booking {{booking_reference}} has been cancelled.\n\nIf you did not request this cancellation, please contact us immediately.\n\nBest regards,\nAndrew''s Airport Transfers', 
'customer_name,booking_reference');

-- Create admin user (password: admin123 - should be changed immediately)
INSERT INTO users (email, password, first_name, last_name, phone, role, email_verified) VALUES
('admin@aatqld.com', '$2y$10$YourHashedPasswordHere', 'Andrew', 'Grice', '+61 413 331 147', 'admin', TRUE);
