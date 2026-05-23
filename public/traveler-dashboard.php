<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

$user = require_role('traveler');

$statsStmt = pdo()->prepare(
    'SELECT
        (SELECT COUNT(*) FROM trip_participations WHERE user_id = ?) AS participation_count,
        (SELECT COUNT(*) FROM favorite_trips WHERE user_id = ?) AS favorite_trip_count,
        (SELECT COUNT(*) FROM favorite_planners WHERE traveler_id = ?) AS favorite_planner_count,
        (SELECT COUNT(*) FROM reviews WHERE reviewer_id = ?) AS review_count'
);
$statsStmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
$stats = $statsStmt->fetch();

$participations = pdo()->prepare(
    'SELECT p.joined_at, t.id, t.title, t.summary, t.cover_image, t.average_rating
     FROM trip_participations p
     JOIN trips t ON t.id = p.trip_id
     WHERE p.user_id = ?
     ORDER BY p.joined_at DESC'
);
$participations->execute([$user['id']]);

$favoriteTrips = pdo()->prepare(
    'SELECT ft.created_at, t.id, t.title, t.summary, t.cover_image, t.average_rating
     FROM favorite_trips ft
     JOIN trips t ON t.id = ft.trip_id
     WHERE ft.user_id = ?
     ORDER BY ft.created_at DESC'
);
$favoriteTrips->execute([$user['id']]);

$favoritePlanners = pdo()->prepare(
    'SELECT fp.created_at, u.id, u.email, u.name, u.avatar_url,
            COUNT(t.id) AS published_trip_count
     FROM favorite_planners fp
     JOIN users u ON u.id = fp.planner_id
     LEFT JOIN trips t ON t.author_id = u.id AND t.is_published = 1
     WHERE fp.traveler_id = ?
     GROUP BY fp.created_at, u.id, u.email, u.name, u.avatar_url
     ORDER BY fp.created_at DESC'
);
$favoritePlanners->execute([$user['id']]);

$pageTitle = '旅人儀表板';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel">
    <p class="eyebrow">旅人儀表板</p>
    <h1><?= e($user['name'] ?: $user['email']) ?></h1>
    <div class="grid two">
        <form method="post" action="/actions/profile-update.php" class="form-grid">
            <?= csrf_field() ?>
            <label>顯示名稱
                <input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="120">
            </label>
            <label>頭像網址
                <input type="url" name="avatar_url" value="<?= e($user['avatar_url']) ?>">
            </label>
            <button class="primary" type="submit">更新個人資料</button>
        </form>
        <div class="stats">
            <span class="badge"><?= (int) $stats['participation_count'] ?> 個參加行程</span>
            <span class="badge"><?= (int) $stats['favorite_trip_count'] ?> 個收藏行程</span>
            <span class="badge"><?= (int) $stats['favorite_planner_count'] ?> 位收藏規劃師</span>
            <span class="badge"><?= (int) $stats['review_count'] ?> 則評論</span>
        </div>
    </div>
</section>

<section class="panel">
    <h2>參加過的行程</h2>
    <div class="grid two">
        <?php foreach ($participations->fetchAll() as $trip): ?>
            <article class="card"><div class="card-body">
                <h3><a href="/trip.php?id=<?= (int) $trip['id'] ?>"><?= e($trip['title']) ?></a></h3>
                <p class="muted"><?= e($trip['summary'] ?: '尚未提供摘要。') ?></p>
                <p class="meta">評分 <?= e(format_rating($trip['average_rating'])) ?>｜加入於 <?= e(format_date($trip['joined_at'])) ?></p>
            </div></article>
        <?php endforeach; ?>
    </div>
</section>

<section class="panel">
    <h2>收藏行程</h2>
    <div class="grid two">
        <?php foreach ($favoriteTrips->fetchAll() as $trip): ?>
            <article class="card"><div class="card-body">
                <h3><a href="/trip.php?id=<?= (int) $trip['id'] ?>"><?= e($trip['title']) ?></a></h3>
                <p class="muted"><?= e($trip['summary'] ?: '尚未提供摘要。') ?></p>
                <p class="meta">收藏於 <?= e(format_date($trip['created_at'])) ?></p>
            </div></article>
        <?php endforeach; ?>
    </div>
</section>

<section class="panel">
    <h2>收藏規劃師</h2>
    <div class="grid three">
        <?php foreach ($favoritePlanners->fetchAll() as $planner): ?>
            <article class="card"><div class="card-body">
                <h3><a href="/planner.php?id=<?= (int) $planner['id'] ?>"><?= e($planner['name'] ?: $planner['email']) ?></a></h3>
                <p class="muted"><?= (int) $planner['published_trip_count'] ?> 個公開行程</p>
            </div></article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
