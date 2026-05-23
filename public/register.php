<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

if (current_user()) {
    redirect(dashboard_path(current_user()['role']));
}

$pageTitle = '註冊';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel narrow">
    <p class="eyebrow">註冊</p>
    <h1>建立旅遊平台帳號</h1>
    <form method="post" action="/actions/register.php" class="form-grid">
        <?= csrf_field() ?>
        <label>顯示名稱
            <input type="text" name="name" maxlength="120" placeholder="你的名稱">
        </label>
        <label>Email
            <input type="email" name="email" required autocomplete="email">
        </label>
        <label>密碼
            <input type="password" name="password" required minlength="6" autocomplete="new-password">
        </label>
        <label>角色
            <select name="role" required>
                <option value="traveler">旅人</option>
                <option value="planner">行程規劃師</option>
            </select>
        </label>
        <button class="primary" type="submit">註冊並登入</button>
    </form>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
