<?php
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    redirect('/Smart Parking Management System/login.php');

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

// Server-side validation
$errors = [];
if (strlen($name) < 2)
    $errors[] = 'Name must be at least 2 characters.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    $errors[] = 'Invalid email address.';
if ($phone && !preg_match('/^\d{10}$/', $phone))
    $errors[] = 'Phone must be 10 digits.';
if (strlen($password) < 8)
    $errors[] = 'Password must be at least 8 characters.';
if ($password !== $confirm)
    $errors[] = 'Passwords do not match.';

if ($errors) {
    $_SESSION['auth_error'] = implode(' ', $errors);
    redirect('/Smart Parking Management System/register.php');
}

$db = getDB();
$check = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->execute([$email]);
if ($check->fetch()) {
    $_SESSION['auth_error'] = 'An account with this email already exists.';
    redirect('/Smart Parking Management System/register.php');
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = $db->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$name, $email, $phone ?: null, $hash, 'user']);

$_SESSION['auth_error'] = '';
$_SESSION['auth_success'] = 'Account created! Please log in.';
redirect('/Smart Parking Management System/login.php');
