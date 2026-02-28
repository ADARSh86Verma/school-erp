<?php
// addStudent.php - wrapper for student-specific management
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

$method   = $_SERVER['REQUEST_METHOD'];
$authUser = requireRole('admin');
$pdo      = getDBConnection();

if ($method === 'GET') {
    $stmt = $pdo->query("
        SELECT s.id, s.grade, s.section, s.roll_number, s.parent_id,
               u.name, u.email, u.phone, u.dob, u.is_active,
               p.name as parent_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN users p ON s.parent_id = p.id
        ORDER BY u.name ASC
    ");
    sendResponse(['success' => true, 'data' => $stmt->fetchAll()]);
}

if ($method === 'PUT') {
    $data      = getRequestBody();
    $studentId = (int)($data['id'] ?? 0);
    if (!$studentId) sendError('Student ID required');

    $grade    = sanitize($data['grade'] ?? '');
    $section  = sanitize($data['section'] ?? '');
    $rollNo   = sanitize($data['roll_number'] ?? '');
    $parentId = $data['parent_id'] ? (int)$data['parent_id'] : null;

    $stmt = $pdo->prepare("UPDATE students SET grade=?, section=?, roll_number=?, parent_id=? WHERE id=?");
    $stmt->execute([$grade, $section, $rollNo, $parentId, $studentId]);
    sendResponse(['success' => true, 'message' => 'Student updated']);
}

if ($method === 'DELETE') {
    $studentId = (int)($_GET['id'] ?? 0);
    if (!$studentId) sendError('Student ID required');

    // Get user_id first
    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
    $stmt->execute([$studentId]);
    $s = $stmt->fetch();
    if (!$s) sendError('Student not found', 404);

    $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?")->execute([$s['user_id']]);
    sendResponse(['success' => true, 'message' => 'Student deactivated']);
}

sendError('Method not allowed', 405);
