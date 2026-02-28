<?php
// http://localhost/school-erp/backend/debug.php
// Test karne ke baad DELETE karo!

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/auth.php';

header('Content-Type: application/json');

$pdo = getDBConnection();

// 1. Saare users dekho
$users = $pdo->query("SELECT id, name, email, role, must_change_password, is_active FROM users")->fetchAll();

// 2. Saare students dekho
$students = $pdo->query("
    SELECT s.id, s.grade, s.section, s.roll_number, u.name, u.email, u.is_active
    FROM students s JOIN users u ON s.user_id = u.id
")->fetchAll();

// 3. Test: ek naya teacher add karo
$action = $_GET['action'] ?? '';

if ($action === 'add_teacher') {
    $name = 'Test Teacher';
    $email = 'teacher_' . time() . '@school.com';
    $dob = '1990-01-15';
    $password = generateDefaultPassword($name, $dob);
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, dob, must_change_password) VALUES (?,?,?,'teacher',?,1)");
    $stmt->execute([$name, $email, $hash, $dob]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Teacher added!',
        'email' => $email,
        'default_password' => $password
    ]);
    exit;
}

if ($action === 'add_student') {
    $name = 'Test Student';
    $email = 'student_' . time() . '@school.com';
    $dob = '2010-05-23';
    $password = generateDefaultPassword($name, $dob);
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, dob, must_change_password) VALUES (?,?,?,'student',?,1)");
    $stmt->execute([$name, $email, $hash, $dob]);
    $userId = $pdo->lastInsertId();
    
    $stmt = $pdo->prepare("INSERT INTO students (user_id, grade, section, roll_number) VALUES (?,?,?,?)");
    $stmt->execute([$userId, '10', 'A', 'ROLL' . time()]);
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Student added!',
        'email' => $email,
        'default_password' => $password
    ]);
    exit;
}

echo json_encode([
    'users' => $users,
    'students' => $students,
    'test_urls' => [
        'add_teacher' => 'http://localhost/school-erp/backend/debug.php?action=add_teacher',
        'add_student' => 'http://localhost/school-erp/backend/debug.php?action=add_student',
    ]
]);
?>
