<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed', 405);

$data  = getRequestBody();
$email = sanitize($data['email'] ?? '');

if (!$email || !validateEmail($email)) sendError('Valid email required');

$pdo  = getDBConnection();
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND is_active = 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Always respond success to prevent email enumeration
if (!$user) {
    sendResponse(['success' => true, 'message' => 'If the email exists, an OTP has been sent.']);
}

// Generate 6-digit OTP
$otp    = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$expiry = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));

$stmt = $pdo->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE id = ?");
$stmt->execute([$otp, $expiry, $user['id']]);

// In production: send via email (SMTP / PHPMailer)
// For demo: return OTP in response (REMOVE IN PRODUCTION)
error_log("OTP for {$email}: {$otp}"); // Log to server

sendResponse([
    'success' => true,
    'message' => 'OTP sent to your email',
    // REMOVE the line below in production:
    'otp_demo' => $otp,
]);
