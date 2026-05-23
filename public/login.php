<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

if (current_user()) {
    redirect(dashboard_path(current_user()['role']));
}

$pageTitle = '登入';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel narrow">
    <p class="eyebrow">登入</p>
    <h1>進入你的旅遊帳號</h1>
    <form method="post" action="/actions/login.php" class="form-grid">
        <?= csrf_field() ?>
        <label>Email
            <input type="email" name="email" required autocomplete="email">
        </label>
        <label>密碼
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <label>角色
            <select name="role" required>
                <option value="traveler">旅人</option>
                <option value="planner">行程規劃師</option>
                <option value="admin">管理員</option>
            </select>
        </label>
        <button class="primary" type="submit">登入</button>
    </form>
    <p class="muted">還沒有帳號？<a href="/register.php">前往註冊</a></p>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
