<?php
// verifyOTP.php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed', 405);

$data  = getRequestBody();
$email = sanitize($data['email'] ?? '');
$otp   = sanitize($data['otp'] ?? '');

if (!$email || !$otp) sendError('Email and OTP required');

$pdo  = getDBConnection();
$stmt = $pdo->prepare("SELECT id, reset_token, token_expiry FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || $user['reset_token'] !== $otp) sendError('Invalid OTP', 400);
if (strtotime($user['token_expiry']) < time()) sendError('OTP expired. Please request a new one.', 400);

sendResponse(['success' => true, 'message' => 'OTP verified successfully']);
