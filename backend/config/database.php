<?php
// ============================================================
// DATABASE CONFIGURATION
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'school_erp');
define('DB_USER', 'root');       // Change for production
define('DB_PASS', '');           // Change for production
define('DB_CHARSET', 'utf8mb4');

// JWT Secret (change this to a random 64-char string in production)
define('JWT_SECRET', 'your_super_secret_jwt_key_change_in_production_64chars_minimum');
define('JWT_EXPIRY', 86400); // 24 hours

// App Settings
define('APP_URL', 'http://localhost/school-erp/backend');
define('FRONTEND_URL', 'http://localhost:5173');

// OTP Settings
define('OTP_EXPIRY_MINUTES', 10);

function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            exit;
        }
    }
    return $pdo;
}
