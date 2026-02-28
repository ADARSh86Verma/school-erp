<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError('Method not allowed', 405);

$authUser = getAuthUser();
$pdo = getDBConnection();
$role = $authUser['role'];

if ($role === 'admin') {
    // Counts
    $teachers = $pdo->query("SELECT COUNT(*) as c FROM users WHERE role='teacher' AND is_active=1")->fetch()['c'];
    $students = $pdo->query("SELECT COUNT(*) as c FROM users WHERE role='student' AND is_active=1")->fetch()['c'];
    $classes  = $pdo->query("SELECT COUNT(*) as c FROM classes WHERE class_date = CURDATE()")->fetch()['c'];
    $totalClasses = $pdo->query("SELECT COUNT(*) as c FROM classes")->fetch()['c'];

    // Today's attendance
    $todayPresent = $pdo->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status IN ('present','late')")->fetch()['c'];
    $todayAbsent  = $pdo->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='absent'")->fetch()['c'];

    // Recent classes
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as teacher_name,
        (SELECT COUNT(*) FROM attendance a WHERE a.class_id=c.id AND a.status IN ('present','late')) as present_count
        FROM classes c JOIN users u ON c.teacher_id=u.id
        WHERE c.class_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ORDER BY c.class_date DESC, c.start_time DESC LIMIT 10
    ");
    $stmt->execute();
    $recentClasses = $stmt->fetchAll();

    sendResponse([
        'success' => true,
        'data' => [
            'stats' => compact('teachers', 'students', 'classes', 'totalClasses', 'todayPresent', 'todayAbsent'),
            'recent_classes' => $recentClasses,
        ]
    ]);
}

if ($role === 'teacher') {
    $stmt = $pdo->prepare("
        SELECT c.*,
            CASE
                WHEN CONCAT(c.class_date,' ',c.end_time) < NOW() THEN 'completed'
                WHEN CONCAT(c.class_date,' ',c.start_time) <= NOW() AND CONCAT(c.class_date,' ',c.end_time) >= NOW() THEN 'ongoing'
                ELSE 'upcoming'
            END as computed_status,
            (SELECT COUNT(*) FROM class_students cs WHERE cs.class_id = c.id) as total_students,
            (SELECT COUNT(*) FROM attendance a WHERE a.class_id = c.id AND a.date = c.class_date AND a.status IN ('present','late')) as present_count
        FROM classes c
        WHERE c.teacher_id = ?
        ORDER BY c.class_date DESC, c.start_time DESC LIMIT 20
    ");
    $stmt->execute([$authUser['id']]);
    $classes = $stmt->fetchAll();

    $totalClasses = count($classes);
    $todayClasses = count(array_filter($classes, fn($c) => $c['class_date'] === date('Y-m-d')));

    sendResponse([
        'success' => true,
        'data' => [
            'stats' => compact('totalClasses', 'todayClasses'),
            'classes' => $classes,
        ]
    ]);
}

if ($role === 'student') {
    $stmt = $pdo->prepare("SELECT id, parent_id, grade, section FROM students WHERE user_id = ?");
    $stmt->execute([$authUser['id']]);
    $student = $stmt->fetch();
    if (!$student) sendError('Student record not found');

    // Classes enrolled in
    $stmt = $pdo->prepare("
        SELECT c.*,
            CASE
                WHEN CONCAT(c.class_date,' ',c.end_time) < NOW() THEN 'completed'
                WHEN CONCAT(c.class_date,' ',c.start_time) <= NOW() AND CONCAT(c.class_date,' ',c.end_time) >= NOW() THEN 'ongoing'
                ELSE 'upcoming'
            END as computed_status,
            a.status as my_attendance
        FROM class_students cs
        JOIN classes c ON cs.class_id = c.id
        LEFT JOIN attendance a ON a.class_id = c.id AND a.student_id = ? AND a.date = c.class_date
        WHERE cs.student_id = ?
        ORDER BY c.class_date DESC, c.start_time DESC LIMIT 20
    ");
    $stmt->execute([$student['id'], $student['id']]);
    $classes = $stmt->fetchAll();

    // Attendance stats
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total,
            SUM(status IN ('present','late')) as present,
            SUM(status='absent') as absent,
            SUM(status='late') as late
        FROM attendance WHERE student_id = ?
    ");
    $stmt->execute([$student['id']]);
    $stats = $stmt->fetch();
    $stats['percentage'] = $stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100, 1) : 0;

    sendResponse([
        'success' => true,
        'data' => [
            'student'  => $student,
            'stats'    => $stats,
            'classes'  => $classes,
        ]
    ]);
}

if ($role === 'parent') {
    $stmt = $pdo->prepare("SELECT s.id, s.grade, s.section, s.roll_number, u.name, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.parent_id = ?");
    $stmt->execute([$authUser['id']]);
    $children = $stmt->fetchAll();

    $childrenData = [];
    foreach ($children as $child) {
        // Attendance stats
        $stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(status IN ('present','late')) as present FROM attendance WHERE student_id = ?");
        $stmt->execute([$child['id']]);
        $stats = $stmt->fetch();
        $stats['percentage'] = $stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100, 1) : 0;

        // Classes
        $stmt = $pdo->prepare("
            SELECT c.*,
                CASE
                    WHEN CONCAT(c.class_date,' ',c.end_time) < NOW() THEN 'completed'
                    WHEN CONCAT(c.class_date,' ',c.start_time) <= NOW() AND CONCAT(c.class_date,' ',c.end_time) >= NOW() THEN 'ongoing'
                    ELSE 'upcoming'
                END as computed_status,
                a.status as child_attendance
            FROM class_students cs
            JOIN classes c ON cs.class_id = c.id
            LEFT JOIN attendance a ON a.class_id = c.id AND a.student_id = ? AND a.date = c.class_date
            WHERE cs.student_id = ?
            ORDER BY c.class_date DESC, c.start_time DESC LIMIT 10
        ");
        $stmt->execute([$child['id'], $child['id']]);
        $classes = $stmt->fetchAll();

        $childrenData[] = [
            'info'    => $child,
            'stats'   => $stats,
            'classes' => $classes,
        ];
    }

    sendResponse(['success' => true, 'data' => ['children' => $childrenData]]);
}

sendError('Access denied', 403);
