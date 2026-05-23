<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/register.php');
}

verify_csrf();

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$name = trim_or_null($_POST['name'] ?? null);
$role = (string) ($_POST['role'] ?? 'traveler');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', '請輸入有效的 Email。');
    redirect('/register.php');
}

if (strlen($password) < 6) {
    flash('error', '密碼至少需要 6 個字元。');
    redirect('/register.php');
}

if (!in_array($role, ['traveler', 'planner'], true)) {
    flash('error', '註冊時只能選擇旅人或規劃師。');
    redirect('/register.php');
}

try {
    $stmt = pdo()->prepare('INSERT INTO users (email, password, name, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $role]);

    $userId = (int) pdo()->lastInsertId();
    $userStmt = pdo()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();

    login_user($user);
    flash('success', '註冊成功，歡迎加入。');
    redirect(dashboard_path($role));
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        flash('error', '這個 Email 已經註冊。');
        redirect('/register.php');
    }

    throw $exception;
}
