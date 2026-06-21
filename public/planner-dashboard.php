<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

$user = require_role('planner');

$statsStmt = pdo()->prepare(
    'SELECT
        (SELECT COUNT(*) FROM trips WHERE author_id = ? AND is_published = 1) AS published_count,
        (SELECT COUNT(*) FROM trips WHERE author_id = ? AND is_published = 0) AS draft_count,
        (SELECT COUNT(*) FROM favorite_planners WHERE planner_id = ?) AS follower_count,
        (SELECT COUNT(*) FROM favorite_trips WHERE user_id = ?) AS favorite_trip_count'
);
$statsStmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
$stats = $statsStmt->fetch();

$tripsStmt = pdo()->prepare('SELECT * FROM trips WHERE author_id = ? ORDER BY updated_at DESC');
$tripsStmt->execute([$user['id']]);
$trips = $tripsStmt->fetchAll();
$drafts = array_values(array_filter($trips, fn (array $trip): bool => (int) $trip['is_published'] === 0));
$published = array_values(array_filter($trips, fn (array $trip): bool => (int) $trip['is_published'] === 1));

$favoriteTrips = pdo()->prepare(
    'SELECT ft.created_at, t.id, t.title, t.summary, t.average_rating
     FROM favorite_trips ft
     JOIN trips t ON t.id = ft.trip_id
     WHERE ft.user_id = ?
     ORDER BY ft.created_at DESC'
);
$favoriteTrips->execute([$user['id']]);

/* ── 已發布行程地圖資料 ── */
$mapTripsStmt = pdo()->prepare(
    'SELECT id, title, lat, lng, average_rating FROM trips
     WHERE author_id = ? AND is_published = 1 AND lat IS NOT NULL AND lng IS NOT NULL
     ORDER BY updated_at DESC'
);
$mapTripsStmt->execute([$user['id']]);
$mapTrips = $mapTripsStmt->fetchAll();
$hasMapTrips = count($mapTrips) > 0;
$loadMap = $hasMapTrips;

$pageTitle = '規劃師儀表板';
$pageType = 'planner_dashboard';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel">
    <div class="actions">
        <div>
            <p class="eyebrow">規劃師儀表板</p>
            <h1><?= e($user['name'] ?: $user['email']) ?></h1>
        </div>
        <a class="button primary" href="/editor.php">建立行程</a>
    </div>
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
            <span class="badge"><?= (int) $stats['published_count'] ?> 個已發布</span>
            <span class="badge"><?= (int) $stats['draft_count'] ?> 個草稿</span>
            <span class="badge"><?= (int) $stats['follower_count'] ?> 位收藏者</span>
            <span class="badge"><?= (int) $stats['favorite_trip_count'] ?> 個收藏行程</span>
        </div>
    </div>
</section>

<?php
/* ── 熱門景點統計 ── */
$hotStmt = pdo()->prepare(
    'SELECT ts.name, COUNT(DISTINCT ts.trip_id) AS trip_count
     FROM trip_spots ts
     JOIN trips t ON t.id = ts.trip_id
     WHERE t.author_id = ?
     GROUP BY ts.name
     ORDER BY trip_count DESC
     LIMIT 10'
);
$hotStmt->execute([$user['id']]);
$hotSpots = $hotStmt->fetchAll();
if (count($hotSpots) > 0):
?>
<section class="panel">
    <h2>熱門景點</h2>
    <p class="muted">跨行程使用次數統計</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>景點名稱</th><th>使用次數</th></tr>
            </thead>
            <tbody>
                <?php foreach ($hotSpots as $hs): ?>
                <tr><td><?= e($hs['name']) ?></td><td><?= (int) $hs['trip_count'] ?> 次</td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($hasMapTrips): ?>
<section class="panel">
    <h2>行程地圖</h2>
    <div id="planner-map" style="height:350px;border-radius:8px;overflow:hidden;"></div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var map = initMap('planner-map', [25.033, 121.565], 8);
        var markers = [];
        <?php foreach ($mapTrips as $trip): ?>
        if (<?= json_encode($trip['lat']) ?> != null && <?= json_encode($trip['lng']) ?> != null) {
            var m = addTripMarker(map, {
                id: <?= (int) $trip['id'] ?>,
                title: <?= json_encode($trip['title']) ?>,
                lat: <?= json_encode($trip['lat']) ?>,
                lng: <?= json_encode($trip['lng']) ?>,
                average_rating: <?= json_encode($trip['average_rating']) ?>
            });
            markers.push(m);
        }
        <?php endforeach; ?>
        if (markers.length > 0) {
            fitAllMarkers(map, markers);
        }
    });
    </script>
</section>
<?php endif; ?>

<section class="panel">
    <h2>草稿</h2>
    <div class="grid two">
        <?php foreach ($drafts as $trip): ?>
            <article class="card"><div class="card-body">
                <span class="badge gray">草稿</span>
                <h3><a href="/editor.php?id=<?= (int) $trip['id'] ?>"><?= e($trip['title']) ?></a></h3>
                <p class="muted"><?= e($trip['summary'] ?: '尚未提供摘要。') ?></p>
                <a class="button small" href="/editor.php?id=<?= (int) $trip['id'] ?>">編輯</a>
                <a class="button small" href="/trip.php?id=<?= (int) $trip['id'] ?>">預覽</a>
            </div></article>
        <?php endforeach; ?>
        <?php if (!$drafts): ?><p class="muted">目前沒有草稿。</p><?php endif; ?>
    </div>
</section>

<section class="panel">
    <h2>已發布行程</h2>
    <div class="grid two">
        <?php foreach ($published as $trip): ?>
            <article class="card"><div class="card-body">
                <span class="badge">已發布</span>
                <h3><a href="/trip.php?id=<?= (int) $trip['id'] ?>"><?= e($trip['title']) ?></a></h3>
                <p class="muted"><?= e($trip['summary'] ?: '尚未提供摘要。') ?></p>
                <p class="meta">評分 <?= e(format_rating($trip['average_rating'])) ?>｜<?= (int) $trip['review_count'] ?> 則評論</p>
                <a class="button small" href="/editor.php?id=<?= (int) $trip['id'] ?>">編輯</a>
            </div></article>
        <?php endforeach; ?>
        <?php if (!$published): ?><p class="muted">目前沒有已發布行程。</p><?php endif; ?>
    </div>
</section>

<section class="panel">
    <h2>收藏行程</h2>
    <div class="grid two">
        <?php foreach ($favoriteTrips->fetchAll() as $trip): ?>
            <article class="card"><div class="card-body">
                <h3><a href="/trip.php?id=<?= (int) $trip['id'] ?>"><?= e($trip['title']) ?></a></h3>
                <p class="muted"><?= e($trip['summary'] ?: '尚未提供摘要。') ?></p>
            </div></article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
