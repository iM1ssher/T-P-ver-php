<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/login.php');
}

verify_csrf();

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$role = (string) ($_POST['role'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || !in_array($role, ['traveler', 'planner', 'admin'], true)) {
    flash('error', '請輸入有效的登入資料。');
    redirect('/login.php');
}

$stmt = pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || $user['role'] !== $role || !password_verify($password, $user['password'])) {
    flash('error', '帳號、密碼或角色不正確。');
    redirect('/login.php');
}

login_user($user);
flash('success', '登入成功。');
redirect(dashboard_path($user['role']));
