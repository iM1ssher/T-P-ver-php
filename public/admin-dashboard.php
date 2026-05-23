<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

$admin = require_role('admin');

$users = pdo()->query(
    'SELECT u.id, u.email, u.name, u.role, u.created_at,
            COUNT(DISTINCT t.id) AS trip_count,
            COUNT(DISTINCT p.id) AS participation_count,
            COUNT(DISTINCT r.id) AS review_count
     FROM users u
     LEFT JOIN trips t ON t.author_id = u.id
     LEFT JOIN trip_participations p ON p.user_id = u.id
     LEFT JOIN reviews r ON r.reviewer_id = u.id
     GROUP BY u.id, u.email, u.name, u.role, u.created_at
     ORDER BY u.created_at DESC'
)->fetchAll();

$reviews = pdo()->query(
    'SELECT r.*, u.email AS reviewer_email, u.name AS reviewer_name, t.title AS trip_title
     FROM reviews r
     JOIN users u ON u.id = r.reviewer_id
     JOIN trips t ON t.id = r.trip_id
     ORDER BY r.created_at DESC
     LIMIT 50'
)->fetchAll();

$pageTitle = '管理員儀表板';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel">
    <p class="eyebrow">管理員儀表板</p>
    <h1><?= e($admin['name'] ?: $admin['email']) ?></h1>
    <p class="muted">管理使用者角色與刪除不適當評論。</p>
</section>

<section class="panel">
    <h2>使用者管理</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>使用者</th>
                    <th>角色</th>
                    <th>統計</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['name'] ?: $row['email']) ?></strong><br>
                            <span class="muted"><?= e($row['email']) ?></span>
                        </td>
                        <td><span class="badge gray"><?= e($row['role']) ?></span></td>
                        <td class="muted">
                            行程 <?= (int) $row['trip_count'] ?> /
                            參加 <?= (int) $row['participation_count'] ?> /
                            評論 <?= (int) $row['review_count'] ?>
                        </td>
                        <td>
                            <form method="post" action="/actions/admin-user-role.php" class="actions">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                                <select name="role">
                                    <?php foreach (['traveler' => '旅人', 'planner' => '規劃師', 'admin' => '管理員'] as $role => $label): ?>
                                        <option value="<?= e($role) ?>" <?= $row['role'] === $role ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="small" type="submit">更新</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>評論管理</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>行程</th>
                    <th>評論者</th>
                    <th>內容</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td><a href="/trip.php?id=<?= (int) $review['trip_id'] ?>"><?= e($review['trip_title']) ?></a></td>
                        <td><?= e($review['reviewer_name'] ?: $review['reviewer_email']) ?></td>
                        <td>
                            <span class="badge gray"><?= (int) $review['rating'] ?> 分</span>
                            <?= e($review['comment'] ?: '沒有文字評論。') ?>
                        </td>
                        <td>
                            <form method="post" action="/actions/admin-delete-review.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                <button class="danger small" type="submit">刪除</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reviews): ?>
                    <tr><td colspan="4" class="muted">目前沒有評論。</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
