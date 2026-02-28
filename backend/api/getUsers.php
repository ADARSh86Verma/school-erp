<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

$method   = $_SERVER['REQUEST_METHOD'];
$authUser = requireRole('admin');
$pdo      = getDBConnection();

if ($method === 'GET') {
    $role = sanitize($_GET['role'] ?? '');
    if (!in_array($role, ['teacher', 'student', 'parent', 'admin'])) {
        sendError('Invalid role');
    }

    if ($role === 'student') {
        $stmt = $pdo->query("
            SELECT s.id, s.grade, s.section, s.roll_number, s.parent_id,
                   u.id as user_id, u.name, u.email, u.phone, u.dob, u.is_active,
                   p.name as parent_name
            FROM students s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN users p ON s.parent_id = p.id
            ORDER BY u.name ASC
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT id, name, email, phone, dob, is_active, must_change_password, created_at
            FROM users
            WHERE role = ? AND is_active = 1
            ORDER BY name ASC
        ");
        $stmt->execute([$role]);
    }

    $data = $stmt->fetchAll();
    sendResponse(['success' => true, 'data' => $data]);
}

if ($method === 'DELETE') {
    $userId = (int)($_GET['id'] ?? 0);
    if (!$userId) sendError('User ID required');

    // Prevent deleting self
    if ($userId === $authUser['id']) sendError('Cannot delete yourself');

    $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
    $stmt->execute([$userId]);
    sendResponse(['success' => true, 'message' => 'User deactivated successfully']);
}

sendError('Method not allowed', 405);
