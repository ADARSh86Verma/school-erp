<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed', 405);

// Admin check
$authUser = requireRole('admin');

$data  = getRequestBody();
$name  = sanitize($data['name'] ?? '');
$email = sanitize($data['email'] ?? '');
$role  = sanitize($data['role'] ?? '');
$phone = sanitize($data['phone'] ?? '');
$dob   = sanitize($data['dob'] ?? '');

// Validation
if (!$name)  sendError('Name is required');
if (!$email) sendError('Email is required');
if (!$role)  sendError('Role is required');
if (!validateEmail($email)) sendError('Invalid email format');
if (!in_array($role, ['teacher', 'student', 'parent'])) sendError('Invalid role');
if (in_array($role, ['teacher', 'student']) && !$dob) sendError('Date of birth is required for teacher/student');

$pdo = getDBConnection();

// Check email duplicate
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) sendError('Email already registered');

// Generate password
if (in_array($role, ['student', 'teacher'])) {
    $plainPassword = generateDefaultPassword($name, $dob);
} else {
    $plainPassword = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'), 0, 8);
}

$hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, phone, dob, must_change_password) VALUES (?,?,?,?,?,?,1)");
    $stmt->execute([$name, $email, $hashedPassword, $role, $phone ?: null, $dob ?: null]);
    $userId = $pdo->lastInsertId();

    if ($role === 'student') {
        $grade    = sanitize($data['grade'] ?? '');
        $section  = sanitize($data['section'] ?? '');
        $rollNo   = sanitize($data['roll_number'] ?? '');
        $parentId = isset($data['parent_id']) && $data['parent_id'] ? (int)$data['parent_id'] : null;

        $stmt = $pdo->prepare("INSERT INTO students (user_id, parent_id, grade, section, roll_number) VALUES (?,?,?,?,?)");
        $stmt->execute([$userId, $parentId, $grade ?: null, $section ?: null, $rollNo ?: null]);
    }

    $pdo->commit();

    sendResponse([
        'success'          => true,
        'message'          => ucfirst($role) . ' account created successfully',
        'user_id'          => $userId,
        'default_password' => $plainPassword,
    ], 201);

} catch (Exception $e) {
    $pdo->rollBack();
    sendError('Failed to create user: ' . $e->getMessage(), 500);
}
