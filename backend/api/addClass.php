<?php
require_once __DIR__ . '/../middleware/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

setCORSHeaders();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get classes
    $authUser = getAuthUser();
    $pdo = getDBConnection();

    if ($authUser['role'] === 'teacher') {
        $stmt = $pdo->prepare("
            SELECT c.*, u.name as teacher_name,
                CASE
                    WHEN CONCAT(c.class_date, ' ', c.end_time) < NOW() THEN 'completed'
                    WHEN CONCAT(c.class_date, ' ', c.start_time) <= NOW() AND CONCAT(c.class_date, ' ', c.end_time) >= NOW() THEN 'ongoing'
                    ELSE 'upcoming'
                END as computed_status,
                (SELECT COUNT(*) FROM class_students cs WHERE cs.class_id = c.id) as total_students
            FROM classes c
            JOIN users u ON c.teacher_id = u.id
            WHERE c.teacher_id = ?
            ORDER BY c.class_date DESC, c.start_time DESC
        ");
        $stmt->execute([$authUser['id']]);
    } elseif ($authUser['role'] === 'admin') {
        $stmt = $pdo->prepare("
            SELECT c.*, u.name as teacher_name,
                CASE
                    WHEN CONCAT(c.class_date, ' ', c.end_time) < NOW() THEN 'completed'
                    WHEN CONCAT(c.class_date, ' ', c.start_time) <= NOW() AND CONCAT(c.class_date, ' ', c.end_time) >= NOW() THEN 'ongoing'
                    ELSE 'upcoming'
                END as computed_status
            FROM classes c JOIN users u ON c.teacher_id = u.id
            ORDER BY c.class_date DESC, c.start_time DESC
        ");
        $stmt->execute();
    } else {
        sendError('Access denied', 403);
    }

    $classes = $stmt->fetchAll();
    sendResponse(['success' => true, 'data' => $classes]);
}

if ($method === 'POST') {
    $authUser = requireRole(['admin', 'teacher']);
    $data = getRequestBody();

    $className  = sanitize($data['class_name'] ?? '');
    $subject    = sanitize($data['subject'] ?? '');
    $teacherId  = (int)($data['teacher_id'] ?? $authUser['id']);
    $classDate  = sanitize($data['class_date'] ?? '');
    $startTime  = sanitize($data['start_time'] ?? '');
    $endTime    = sanitize($data['end_time'] ?? '');
    $room       = sanitize($data['room'] ?? '');
    $studentIds = $data['student_ids'] ?? [];

    if (!$className || !$classDate || !$startTime || !$endTime) sendError('Required fields missing');

    $pdo = getDBConnection();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("INSERT INTO classes (class_name, subject, teacher_id, class_date, start_time, end_time, room) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$className, $subject, $teacherId, $classDate, $startTime, $endTime, $room]);
        $classId = $pdo->lastInsertId();

        // Enroll students
        if (!empty($studentIds)) {
            $enrollStmt = $pdo->prepare("INSERT IGNORE INTO class_students (class_id, student_id) VALUES (?,?)");
            foreach ($studentIds as $sid) {
                $enrollStmt->execute([$classId, (int)$sid]);
            }
        }

        $pdo->commit();
        sendResponse(['success' => true, 'message' => 'Class created', 'class_id' => $classId], 201);
    } catch (Exception $e) {
        $pdo->rollBack();
        sendError('Failed to create class: ' . $e->getMessage(), 500);
    }
}
