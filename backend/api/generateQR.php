<?php
// generateQR.php - Returns student QR data (student ID to encode)
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError('Method not allowed', 405);

$authUser  = getAuthUser();
$pdo       = getDBConnection();
$studentId = (int)($_GET['student_id'] ?? 0);

if ($authUser['role'] === 'student') {
    $stmt = $pdo->prepare("SELECT s.id, u.name, s.roll_number, s.grade, s.section FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
    $stmt->execute([$authUser['id']]);
} elseif (in_array($authUser['role'], ['teacher', 'admin'])) {
    if (!$studentId) sendError('student_id required');
    $stmt = $pdo->prepare("SELECT s.id, u.name, s.roll_number, s.grade, s.section FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
    $stmt->execute([$studentId]);
} else {
    sendError('Access denied', 403);
}

$student = $stmt->fetch();
if (!$student) sendError('Student not found', 404);

// QR payload - just the student ID (frontend generates QR from this)
sendResponse([
    'success'    => true,
    'qr_data'    => (string)$student['id'],
    'student'    => $student,
]);
