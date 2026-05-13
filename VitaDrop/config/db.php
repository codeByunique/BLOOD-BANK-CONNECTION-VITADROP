<?php
// =============================================
// VitaDrop - Single Database Configuration
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'vitadrop');

// SMS Config (Fast2SMS) - Add your API key here
define('FAST2SMS_API_KEY', 'YOUR_FAST2SMS_API_KEY');

// Email Config
define('MAIL_FROM', 'noreply@vitadrop.com');
define('MAIL_FROM_NAME', 'VitaDrop');
define('APP_URL', 'http://localhost/blood_bank');
define('APP_NAME', 'VitaDrop');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Database connection failed. Please check config/db.php");
}

$conn->set_charset('utf8mb4');
?>
