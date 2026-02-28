<?php
// getMonthlyReport.php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError('Method not allowed', 405);

$authUser  = getAuthUser();
$pdo       = getDBConnection();
$studentId = (int)($_GET['student_id'] ?? 0);
$year      = (int)($_GET['year']  ?? date('Y'));
$month     = (int)($_GET['month'] ?? date('m'));

// Resolve student_id based on role
if ($authUser['role'] === 'student') {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$authUser['id']]);
    $s = $stmt->fetch();
    $studentId = $s['id'] ?? 0;
} elseif ($authUser['role'] === 'parent') {
    // Use first child or specified
    if (!$studentId) {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE parent_id = ? LIMIT 1");
        $stmt->execute([$authUser['id']]);
        $s = $stmt->fetch();
        $studentId = $s['id'] ?? 0;
    }
}

if (!$studentId) sendError('student_id required');

// Get monthly breakdown
$stmt = $pdo->prepare("
    SELECT
        DAY(a.date) as day,
        a.status,
        c.class_name,
        c.subject,
        a.scan_time
    FROM attendance a
    JOIN classes c ON a.class_id = c.id
    WHERE a.student_id = ?
      AND YEAR(a.date) = ?
      AND MONTH(a.date) = ?
    ORDER BY a.date ASC
");
$stmt->execute([$studentId, $year, $month]);
$records = $stmt->fetchAll();

// Aggregate by status
$summary = ['present' => 0, 'late' => 0, 'absent' => 0];
$daily   = [];

foreach ($records as $r) {
    $summary[$r['status']]++;
    $daily[$r['day']][] = $r;
}

sendResponse([
    'success' => true,
    'data'    => [
        'year'    => $year,
        'month'   => $month,
        'summary' => $summary,
        'records' => $records,
        'daily'   => $daily,
    ]
]);
