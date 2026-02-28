<?php
// TEST FILE - DELETE AFTER USE
// http://localhost/school-erp/backend/api/test_users.php?role=teacher
// http://localhost/school-erp/backend/api/test_users.php?role=student

require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';

setCORSHeaders();

$pdo  = getDBConnection();
$role = $_GET['role'] ?? 'teacher';

if ($role === 'student') {
    $stmt = $pdo->query("
        SELECT s.id, s.grade, s.section, s.roll_number,
               u.id as user_id, u.name, u.email, u.phone, u.dob, u.is_active
        FROM students s
        JOIN users u ON s.user_id = u.id
        ORDER BY u.name ASC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT id, name, email, phone, dob, is_active
        FROM users WHERE role = ? ORDER BY name ASC
    ");
    $stmt->execute([$role]);
}

$data = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'role'    => $role,
    'count'   => count($data),
    'data'    => $data
], JSON_PRETTY_PRINT);
