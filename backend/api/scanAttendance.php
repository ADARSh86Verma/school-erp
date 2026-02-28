<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed', 405);

$authUser  = requireRole('teacher');
$data      = getRequestBody();
$studentId = (int)($data['student_id'] ?? 0);
$classId   = (int)($data['class_id'] ?? 0);

if (!$studentId || !$classId) sendError('student_id and class_id required');

$pdo = getDBConnection();

// Verify class belongs to this teacher
$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND teacher_id = ?");
$stmt->execute([$classId, $authUser['id']]);
$class = $stmt->fetch();
if (!$class) sendError('Class not found or unauthorized', 403);

// Verify student enrolled in class
$stmt = $pdo->prepare("SELECT cs.id FROM class_students cs JOIN students s ON cs.student_id = s.id WHERE cs.class_id = ? AND s.id = ?");
$stmt->execute([$classId, $studentId]);
if (!$stmt->fetch()) sendError('Student not enrolled in this class');

$today    = date('Y-m-d');
$now      = date('H:i:s');
$nowDT    = new DateTime();
$startDT  = new DateTime($class['class_date'] . ' ' . $class['start_time']);

// Determine status
$status = ($nowDT > $startDT) ? 'late' : 'present';

// Check duplicate attendance
$stmt = $pdo->prepare("SELECT id, status FROM attendance WHERE student_id = ? AND class_id = ? AND date = ?");
$stmt->execute([$studentId, $classId, $today]);
$existing = $stmt->fetch();

if ($existing) {
    sendResponse([
        'success' => false,
        'message' => 'Attendance already marked',
        'status'  => $existing['status']
    ]);
}

// Insert attendance
$stmt = $pdo->prepare("INSERT INTO attendance (student_id, class_id, teacher_id, date, scan_time, status, marked_by) VALUES (?,?,?,?,?,?,'qr_scan')");
$stmt->execute([$studentId, $classId, $authUser['id'], $today, $now, $status]);

// Get student name for response
$stmt = $pdo->prepare("SELECT u.name FROM users u JOIN students s ON s.user_id = u.id WHERE s.id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

sendResponse([
    'success'      => true,
    'message'      => 'Attendance marked successfully',
    'status'       => $status,
    'student_name' => $student['name'] ?? 'Unknown',
    'scan_time'    => $now,
]);
