<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError('Method not allowed', 405);

$authUser = getAuthUser();
$pdo = getDBConnection();

$role = $authUser['role'];

if ($role === 'student') {
    // Get student record
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$authUser['id']]);
    $student = $stmt->fetch();
    if (!$student) sendError('Student record not found');

    $stmt = $pdo->prepare("
        SELECT a.*, c.class_name, c.subject, c.start_time, c.end_time, c.class_date
        FROM attendance a
        JOIN classes c ON a.class_id = c.id
        WHERE a.student_id = ?
        ORDER BY a.date DESC, a.scan_time DESC
        LIMIT 50
    ");
    $stmt->execute([$student['id']]);
    $records = $stmt->fetchAll();

    // Calculate percentage
    $total   = count($records);
    $present = count(array_filter($records, fn($r) => in_array($r['status'], ['present', 'late'])));
    $percentage = $total > 0 ? round(($present / $total) * 100, 1) : 0;

    sendResponse([
        'success'    => true,
        'records'    => $records,
        'summary'    => [
            'total'      => $total,
            'present'    => $present,
            'absent'     => $total - $present,
            'percentage' => $percentage,
        ]
    ]);
}

if ($role === 'teacher') {
    $classId = (int)($_GET['class_id'] ?? 0);
    if (!$classId) sendError('class_id required');

    $stmt = $pdo->prepare("
        SELECT a.*, u.name as student_name, s.roll_number
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE a.class_id = ? AND a.teacher_id = ?
        ORDER BY a.date DESC
    ");
    $stmt->execute([$classId, $authUser['id']]);
    sendResponse(['success' => true, 'records' => $stmt->fetchAll()]);
}

if ($role === 'parent') {
    // Find child
    $stmt = $pdo->prepare("SELECT s.id as student_id, u.name FROM students s JOIN users u ON s.user_id = u.id WHERE s.parent_id = ?");
    $stmt->execute([$authUser['id']]);
    $children = $stmt->fetchAll();

    $result = [];
    foreach ($children as $child) {
        $stmt = $pdo->prepare("
            SELECT a.*, c.class_name, c.subject, c.class_date
            FROM attendance a JOIN classes c ON a.class_id = c.id
            WHERE a.student_id = ? ORDER BY a.date DESC LIMIT 30
        ");
        $stmt->execute([$child['student_id']]);
        $records = $stmt->fetchAll();
        $total   = count($records);
        $present = count(array_filter($records, fn($r) => in_array($r['status'], ['present', 'late'])));
        $result[] = [
            'student'    => $child,
            'records'    => $records,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ];
    }
    sendResponse(['success' => true, 'children' => $result]);
}

if ($role === 'admin') {
    $studentId = (int)($_GET['student_id'] ?? 0);
    if (!$studentId) sendError('student_id required');

    $stmt = $pdo->prepare("
        SELECT a.*, c.class_name, c.subject, c.class_date, u.name as teacher_name
        FROM attendance a
        JOIN classes c ON a.class_id = c.id
        JOIN users u ON a.teacher_id = u.id
        WHERE a.student_id = ?
        ORDER BY a.date DESC
    ");
    $stmt->execute([$studentId]);
    sendResponse(['success' => true, 'records' => $stmt->fetchAll()]);
}

sendError('Access denied', 403);
