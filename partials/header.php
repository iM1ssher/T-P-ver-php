<?php

require_once __DIR__ . '/../lib/auth.php';

$currentUser = current_user();
$pageTitle = $pageTitle ?? 'Travel Platform';
$flashes = consume_flashes();
?>
<!doctype html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?>｜Travel Platform</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="/index.php">
        <span class="brand-mark">旅</span>
        <span>Travel Platform</span>
    </a>
    <nav class="nav">
        <a href="/index.php">探索行程</a>
        <?php if ($currentUser): ?>
            <a href="<?= e(dashboard_path($currentUser['role'])) ?>">我的儀表板</a>
            <?php if ($currentUser['role'] === 'planner'): ?>
                <a href="/editor.php">建立行程</a>
            <?php endif; ?>
            <form method="post" action="/actions/logout.php" class="inline-form">
                <?= csrf_field() ?>
                <button class="link-button" type="submit">登出</button>
            </form>
        <?php else: ?>
            <a href="/login.php">登入</a>
            <a class="button small" href="/register.php">註冊</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php foreach ($flashes as $flash): ?>
        <div class="flash <?= e($flash['type'] ?? 'info') ?>"><?= e($flash['message'] ?? '') ?></div>
    <?php endforeach; ?>
