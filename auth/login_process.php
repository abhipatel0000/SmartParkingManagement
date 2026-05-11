<?php
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    redirect('/Smart Parking Management System/login.php');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    $_SESSION['auth_error'] = 'Please fill in all fields.';
    redirect('/Smart Parking Management System/login.php');
}

$db = getDB();
$stmt = $db->prepare('SELECT id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['auth_error'] = 'Invalid email or password.';
    redirect('/Smart Parking Management System/login.php');
}

if ($user['status'] !== 'active') {
    $_SESSION['auth_error'] = 'Your account has been deactivated. Contact admin.';
    redirect('/Smart Parking Management System/login.php');
}

// Start session
$_SESSION['user_id'] = $user['id'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];

if ($user['role'] === 'admin') {
    redirect('/Smart Parking Management System/admin/dashboard.php');
} else {
    redirect('/Smart Parking Management System/user/dashboard.php');
}
