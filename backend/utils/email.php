<?php
// Email Service using SendGrid
require_once __DIR__ . '/../config/config.php';

class EmailService {
    private $sendgrid_api_key;
    private $from_email;
    private $from_name;
    
    public function __construct() {
        $this->sendgrid_api_key = SENDGRID_API_KEY;
        $this->from_email = FROM_EMAIL;
        $this->from_name = FROM_NAME;
    }
    
    public function sendEmail($to_email, $to_name, $subject, $html_content, $text_content = null) {
        if (empty($this->sendgrid_api_key)) {
            error_log("SendGrid API key not configured");
            return false;
        }
        
        if (!$text_content) {
            $text_content = strip_tags($html_content);
        }
        
        $data = [
            'personalizations' => [
                [
                    'to' => [
                        [
                            'email' => $to_email,
                            'name' => $to_name
                        ]
                    ]
                ]
            ],
            'from' => [
                'email' => $this->from_email,
                'name' => $this->from_name
            ],
            'subject' => $subject,
            'content' => [
                [
                    'type' => 'text/plain',
                    'value' => $text_content
                ],
                [
                    'type' => 'text/html',
                    'value' => $html_content
                ]
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.sendgrid.com/v3/mail/send');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->sendgrid_api_key,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code >= 200 && $http_code < 300) {
            return true;
        } else {
            error_log("SendGrid error: HTTP $http_code - $response");
            return false;
        }
    }
    
    public function sendBookingConfirmation($booking_data) {
        $subject = "Booking Confirmation - " . $booking_data['booking_reference'];
        
        $html_content = $this->getBookingConfirmationHTML($booking_data);
        $text_content = $this->getBookingConfirmationText($booking_data);
        
        $result = $this->sendEmail(
            $booking_data['customer_email'],
            $booking_data['customer_name'],
            $subject,
            $html_content,
            $text_content
        );
        
        // Also send copy to admin
        if ($result) {
            $this->sendEmail(
                BUSINESS_EMAIL,
                'Admin',
                "New Booking - " . $booking_data['booking_reference'],
                $html_content,
                $text_content
            );
        }
        
        return $result;
    }
    
    private function getBookingConfirmationHTML($data) {
        $pickup_datetime = date('l, F j, Y at g:i A', strtotime($data['pickup_date'] . ' ' . $data['pickup_time']));
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #0000ff; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-radius: 0 0 5px 5px; }
                .booking-details { background: white; padding: 20px; margin: 20px 0; border-radius: 5px; border: 1px solid #e0e0e0; }
                .detail-row { display: flex; justify-content: space-between; margin: 10px 0; padding: 10px 0; border-bottom: 1px solid #eee; }
                .detail-label { font-weight: bold; color: #666; }
                .detail-value { color: #333; }
                .total { font-size: 1.2em; font-weight: bold; color: #0000ff; }
                .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; }
                .button { display: inline-block; padding: 12px 30px; background: #0000ff; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Booking Confirmation</h1>
                    <p style='margin: 0; font-size: 1.2em;'>Thank you for choosing Andrew's Airport Transfers</p>
                </div>
                
                <div class='content'>
                    <p>Dear {$data['customer_name']},</p>
                    <p>Your booking has been confirmed. Please find the details below:</p>
                    
                    <div class='booking-details'>
                        <div class='detail-row'>
                            <span class='detail-label'>Booking Reference:</span>
                            <span class='detail-value'><strong>{$data['booking_reference']}</strong></span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Pickup Location:</span>
                            <span class='detail-value'>{$data['pickup_location']}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Dropoff Location:</span>
                            <span class='detail-value'>{$data['dropoff_location']}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Date & Time:</span>
                            <span class='detail-value'>{$pickup_datetime}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Vehicle:</span>
                            <span class='detail-value'>{$data['vehicle_name']}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Passengers:</span>
                            <span class='detail-value'>{$data['adults']} Adults" . 
                            ($data['children'] > 0 ? ", {$data['children']} Children" : "") . "</span>
                        </div>";
                        
        if (!empty($data['flight_number'])) {
            $html .= "
                        <div class='detail-row'>
                            <span class='detail-label'>Flight Number:</span>
                            <span class='detail-value'>{$data['flight_number']}</span>
                        </div>";
        }
        
        $html .= "
                        <div class='detail-row total'>
                            <span class='detail-label'>Total Price:</span>
                            <span class='detail-value'>AUD \${$data['total_price']}</span>
                        </div>
                    </div>
                    
                    <p><strong>Important Information:</strong></p>
                    <ul>
                        <li>Your driver will meet you at the pickup location at the scheduled time</li>
                        <li>Payment will be collected upon arrival ({$data['payment_method']})</li>
                        <li>For airport pickups, your driver will wait at the arrivals area</li>
                        <li>Free cancellation up to 24 hours before your trip</li>
                    </ul>
                    
                    <p>If you need to make any changes or have questions, please contact us:</p>
                    <p>
                        Phone: <a href='tel:" . BUSINESS_PHONE . "'>" . BUSINESS_PHONE . "</a><br>
                        Email: <a href='mailto:" . BUSINESS_EMAIL . "'>" . BUSINESS_EMAIL . "</a>
                    </p>
                </div>
                
                <div class='footer'>
                    <p>Andrew's Airport Transfers<br>
                    Sunshine Coast, Queensland, Australia<br>
                    <a href='https://aatqld.com'>www.aatqld.com</a></p>
                </div>
            </div>
        </body>
        </html>";
        
        return $html;
    }
    
    private function getBookingConfirmationText($data) {
        $pickup_datetime = date('l, F j, Y at g:i A', strtotime($data['pickup_date'] . ' ' . $data['pickup_time']));
        
        $text = "BOOKING CONFIRMATION\n";
        $text .= "====================\n\n";
        $text .= "Dear {$data['customer_name']},\n\n";
        $text .= "Your booking has been confirmed.\n\n";
        $text .= "BOOKING DETAILS\n";
        $text .= "---------------\n";
        $text .= "Booking Reference: {$data['booking_reference']}\n";
        $text .= "Pickup: {$data['pickup_location']}\n";
        $text .= "Dropoff: {$data['dropoff_location']}\n";
        $text .= "Date & Time: {$pickup_datetime}\n";
        $text .= "Vehicle: {$data['vehicle_name']}\n";
        $text .= "Passengers: {$data['adults']} Adults";
        if ($data['children'] > 0) {
            $text .= ", {$data['children']} Children";
        }
        $text .= "\n";
        if (!empty($data['flight_number'])) {
            $text .= "Flight Number: {$data['flight_number']}\n";
        }
        $text .= "Total Price: AUD \${$data['total_price']}\n\n";
        $text .= "For questions or changes, contact us:\n";
        $text .= "Phone: " . BUSINESS_PHONE . "\n";
        $text .= "Email: " . BUSINESS_EMAIL . "\n\n";
        $text .= "Thank you for choosing Andrew's Airport Transfers!\n";
        
        return $text;
    }
}
?>
