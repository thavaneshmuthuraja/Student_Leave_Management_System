<?php
// ============================================================================
// config.example.php — CONFIGURATION TEMPLATE
// ============================================================================
// Copy this file to config.php and fill in your real values.
// NEVER commit config.php to version control.
//
//   cp config.example.php config.php
//
// ============================================================================

// --- Essential Setup ---
if (session_status() == PHP_SESSION_NONE) { session_start(); }
// IMPORTANT: For production, change display_errors to 0 and log errors instead.
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set the default timezone for all date/time functions.
date_default_timezone_set('Asia/Kolkata'); // Change if not in India

// --- Base URL ---
if (!defined('BASE_URL')) {
    $protocol = (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on' ? "http://" : "https://");
    $host = $_SERVER['HTTP_HOST'];
    $project_folder_name = '/Student_Leave_Management_System'; // <<< ADJUST TO YOUR FOLDER NAME
    define('BASE_URL', $protocol . $host . $project_folder_name . '/');
}

// --- Twilio (SMS) Credentials ---
// Get these from: https://console.twilio.com
define('TWILIO_SID', 'YOUR_TWILIO_SID_HERE');
define('TWILIO_TOKEN', 'YOUR_TWILIO_AUTH_TOKEN_HERE');
define('TWILIO_NUMBER', '+1XXXXXXXXXX');

// --- Pusher (Real-time Chat) Credentials ---
// Get these from: https://pusher.com/apps
define('PUSHER_APP_ID', 'YOUR_PUSHER_APP_ID');
define('PUSHER_APP_KEY', 'YOUR_PUSHER_APP_KEY');
define('PUSHER_APP_SECRET', 'YOUR_PUSHER_APP_SECRET');
define('PUSHER_APP_CLUSTER', 'ap2'); // e.g., 'ap2' for Asia Pacific

// --- Database Configuration ---
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');         // Your MySQL password
define('DB_NAME', 'leave_system_db');
define('TOTAL_WORKING_DAYS', 90);

// --- Email Configuration (PHPMailer via Gmail SMTP) ---
// Use a Gmail App Password (NOT your regular Gmail password).
// Generate one at: https://myaccount.google.com/apppasswords
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'your_email@gmail.com');
define('SMTP_PASS', 'your_gmail_app_password_here');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls'); // 'tls' for port 587, 'ssl' for port 465
define('SMTP_FROM_EMAIL', 'your_email@gmail.com');
define('SMTP_FROM_NAME', 'Leave Management System');

// --- Database Connection ---
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME)
    or die("DB Connect Error: " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8mb4");

// --- Helper: Sanitize Input ---
function sanitize_input($data) {
    if (is_array($data)) { return array_map('sanitize_input', $data); }
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// --- Helper: Generate Initial Avatar ---
function generate_initial_avatar($name, $size = 50) {
    $initial = '?'; $name_parts = explode(' ', trim($name));
    if (!empty(trim($name))) {
        $first = !empty($name_parts[0]) ? strtoupper(substr($name_parts[0], 0, 1)) : '';
        if (count($name_parts) >= 2) { $initial = $first . (!empty(end($name_parts)) ? strtoupper(substr(end($name_parts), 0, 1)) : ''); }
        elseif (!empty($first)) { $initial = (strlen($name_parts[0]) >= 2) ? strtoupper(substr($name_parts[0], 0, 2)) : $first; }
        if (empty(trim($initial))) { $initial = '?'; }
    }
    $colors = ['#1abc9c','#2ecc71','#3498db','#9b59b6','#f1c40f','#e67e22','#e74c3c','#34495e'];
    $bgColor = $colors[abs(crc32(trim($name))) % count($colors)];
    $style = "display:inline-flex;align-items:center;justify-content:center;width:{$size}px;height:{$size}px;border-radius:50%;background-color:{$bgColor};color:#fff;font-size:".round($size*0.45)."px;font-weight:bold;vertical-align:middle;text-transform:uppercase;line-height:1;overflow:hidden;";
    return '<div class="avatar-initials" style="'.htmlspecialchars($style,ENT_QUOTES,'UTF-8').'">'.htmlspecialchars($initial,ENT_QUOTES,'UTF-8').'</div>';
}
?>
