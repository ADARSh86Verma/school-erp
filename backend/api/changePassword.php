<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed', 405);

$authUser = getAuthUser();
$data = getRequestBody();

$currentPassword = $data['current_password'] ?? '';
$newPassword     = $data['new_password'] ?? '';

if (!$currentPassword || !$newPassword) sendError('All fields required');
if (strlen($newPassword) < 8) sendError('Password must be at least 8 characters');

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$authUser['id']]);
$user = $stmt->fetch();

if (!password_verify($currentPassword, $user['password'])) {
    sendError('Current password is incorrect', 400);
}

$hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?");
$stmt->execute([$hashed, $authUser['id']]);

sendResponse(['success' => true, 'message' => 'Password changed successfully']);
