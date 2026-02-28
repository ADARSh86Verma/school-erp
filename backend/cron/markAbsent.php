#!/usr/bin/env php
<?php
/**
 * CRON JOB - Mark Absent Students After Class Ends
 * 
 * Run every 15 minutes via crontab:
 * */15 * * * * php /var/www/html/school-erp/backend/cron/markAbsent.php >> /var/log/school_erp_cron.log 2>&1
 */

require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Find completed classes where attendance hasn't been marked for all enrolled students
$stmt = $pdo->query("
    SELECT c.id as class_id, c.class_date, c.teacher_id,
           cs.student_id
    FROM classes c
    JOIN class_students cs ON cs.class_id = c.id
    WHERE CONCAT(c.class_date, ' ', c.end_time) < NOW()
      AND c.class_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)
      AND NOT EXISTS (
        SELECT 1 FROM attendance a
        WHERE a.class_id = c.id
          AND a.student_id = cs.student_id
          AND a.date = c.class_date
      )
");
$missing = $stmt->fetchAll();

if (empty($missing)) {
    echo date('[Y-m-d H:i:s]') . " No missing attendance to mark.\n";
    exit;
}

$insertStmt = $pdo->prepare("
    INSERT IGNORE INTO attendance (student_id, class_id, teacher_id, date, status, marked_by)
    VALUES (?, ?, ?, ?, 'absent', 'system')
");

$notifyStmt = $pdo->prepare("
    INSERT INTO notifications (user_id, title, message, type)
    SELECT s.parent_id,
           'Absence Alert',
           CONCAT('Your child was absent from ', c.class_name, ' on ', ?),
           'absence'
    FROM students s
    JOIN classes c ON c.id = ?
    WHERE s.id = ? AND s.parent_id IS NOT NULL
");

$count = 0;
foreach ($missing as $row) {
    $insertStmt->execute([$row['student_id'], $row['class_id'], $row['teacher_id'], $row['class_date']]);
    
    if ($insertStmt->rowCount() > 0) {
        $count++;
        // Notify parent
        $notifyStmt->execute([$row['class_date'], $row['class_id'], $row['student_id']]);
    }
}

echo date('[Y-m-d H:i:s]') . " Marked $count students as absent.\n";
