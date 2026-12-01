<?php
// Session start (if not already started)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// App & Base URL Settings
define('APP_NAME', 'Student Management System');
define('BASE_URL', 'http://localhost/student_management');

// Database Credentials (XAMPP Default)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'student_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// SMTP Email Settings (PHPMailer - Gmail Example)
// পরে আপনি নিজের Gmail ও 16-digit App Password এখানে বসাবেন
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your_email@gmail.com');
define('SMTP_PASSWORD', 'your_16_digit_app_password');
define('SMTP_FROM_EMAIL', 'your_email@gmail.com');
define('SMTP_FROM_NAME', APP_NAME);