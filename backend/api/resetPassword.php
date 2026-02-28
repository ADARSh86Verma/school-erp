<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed', 405);

$data        = getRequestBody();
$email       = sanitize($data['email'] ?? '');
$otp         = sanitize($data['otp'] ?? '');
$newPassword = $data['new_password'] ?? '';

if (!$email || !$otp || !$newPassword) sendError('All fields required');
if (strlen($newPassword) < 8) sendError('Password must be at least 8 characters');

$pdo  = getDBConnection();
$stmt = $pdo->prepare("SELECT id, reset_token, token_expiry FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || $user['reset_token'] !== $otp) sendError('Invalid OTP', 400);
if (strtotime($user['token_expiry']) < time()) sendError('OTP expired', 400);

$hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL, must_change_password = 0 WHERE id = ?");
$stmt->execute([$hashed, $user['id']]);

sendResponse(['success' => true, 'message' => 'Password reset successfully']);
