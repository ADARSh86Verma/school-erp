<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
}

$data = getRequestBody();
$email = sanitize($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
    sendError('Email and password are required');
}

if (!validateEmail($email)) {
    sendError('Invalid email format');
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, name, email, password, role, must_change_password, is_active FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    sendError('Invalid email or password', 401);
}

if (!$user['is_active']) {
    sendError('Account is deactivated. Contact admin.', 403);
}

// Fetch extra info based on role
$extraInfo = [];
if ($user['role'] === 'student') {
    $stmt = $pdo->prepare("SELECT grade, section, roll_number, parent_id FROM students WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $extraInfo = $stmt->fetch() ?: [];
}

$token = generateJWT([
    'id'    => $user['id'],
    'email' => $user['email'],
    'role'  => $user['role'],
    'name'  => $user['name'],
]);

sendResponse([
    'success' => true,
    'message' => 'Login successful',
    'token'   => $token,
    'user'    => [
        'id'                  => $user['id'],
        'name'                => $user['name'],
        'email'               => $user['email'],
        'role'                => $user['role'],
        'must_change_password'=> (bool)$user['must_change_password'],
        ...$extraInfo,
    ]
]);
