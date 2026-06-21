<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/trips.php';
require_once __DIR__ . '/../lib/reviews.php';

$tripId = input_int($_GET, 'id');
if ($tripId === null) {
    abort_page(400, '輸入錯誤', '請提供有效的行程 ID。');
}

$user = current_user();
$trip = find_visible_trip($tripId, $user);
if (!$trip) {
    abort_page(404, '找不到資料', '找不到這個行程，或你沒有查看權限。');
}

$reviews = get_trip_reviews($tripId);
$isParticipating = $user ? user_has_participation((int) $user['id'], $tripId) : false;
$isFavorited = $user && in_array($user['role'], ['traveler', 'planner'], true)
    ? user_favorited_trip((int) $user['id'], $tripId)
    : false;
$myReview = $user ? get_user_review_for_trip((int) $user['id'], $tripId) : null;

/* ── 行程地圖資料 ── */
$spotsStmt = pdo()->prepare(
    'SELECT id, name, lat, lng, sort_order
     FROM trip_spots WHERE trip_id = ? ORDER BY sort_order ASC'
);
$spotsStmt->execute([$tripId]);
$spots = $spotsStmt->fetchAll();
$hasSpots = count($spots) > 0;
$loadMap = $hasSpots;

$pageTitle = $trip['title'];
$pageType = 'trip_detail';
$bodyDataAttrs = ' data-trip-id="' . (int) $trip['id'] . '" data-trip-title="' . e($trip['title']) . '"';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel">
    <div class="grid two">
        <div>
            <?php if ($trip['cover_image']): ?>
                <img class="cover" src="<?= e($trip['cover_image']) ?>" alt="<?= e($trip['title']) ?>">
            <?php else: ?>
                <div class="placeholder-cover">無圖片</div>
            <?php endif; ?>
        </div>
        <div>
            <p class="eyebrow"><?= (int) $trip['is_published'] === 1 ? '公開行程' : '草稿' ?></p>
            <h1><?= e($trip['title']) ?></h1>
            <p class="muted"><?= e($trip['summary'] ?: '尚未提供行程摘要。') ?></p>
            <p class="meta">評分：<?= e(format_rating($trip['average_rating'])) ?>（<?= (int) $trip['review_count'] ?> 則評論）</p>
            <p class="meta">規劃師：<a href="/planner.php?id=<?= (int) $trip['author_id'] ?>"><?= e($trip['author_name'] ?: $trip['author_email']) ?></a></p>
            <div class="actions">
                <?php if ($user): ?>
                    <?php if ((int) $trip['is_published'] === 1): ?>
                        <form method="post" action="/actions/participation.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
                            <input type="hidden" name="intent" value="<?= $isParticipating ? 'leave' : 'join' ?>">
                            <button class="<?= $isParticipating ? '' : 'primary' ?>" type="submit"><?= $isParticipating ? '取消參加' : '參加行程' ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['traveler', 'planner'], true) && (int) $trip['is_published'] === 1): ?>
                        <form method="post" action="/actions/favorite-trip.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
                            <input type="hidden" name="intent" value="<?= $isFavorited ? 'remove' : 'add' ?>">
                            <button type="submit"><?= $isFavorited ? '取消收藏' : '收藏行程' ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'planner' && (int) $trip['author_id'] === (int) $user['id']): ?>
                        <a class="button" href="/editor.php?id=<?= (int) $trip['id'] ?>">編輯行程</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a class="button primary" href="/login.php">登入後參加或收藏</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($hasSpots): ?>
<section class="panel">
    <div class="collapsible-header" onclick="this.parentElement.classList.toggle('collapsed')" style="cursor:pointer;user-select:none;">
        <h2 style="display:inline;margin:0;">行程地圖與景點</h2>
        <span style="float:right;color:#64748b;font-size:13px;">[折疊]</span>
    </div>
    <div class="collapsible-body">
        <div id="trip-map" style="height:300px;border-radius:8px;overflow:hidden;margin-bottom:16px;"></div>
        <div class="grid two">
            <?php foreach ($spots as $spot): ?>
            <article class="card">
                <div class="card-body">
                    <h3><?= e($spot['name']) ?></h3>
                    <p class="muted"><?= e((string) $spot['lat']) ?>, <?= e((string) $spot['lng']) ?></p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var map = initMap('trip-map', [25.033, 121.565], 8);
            var markers = [];
            <?php foreach ($spots as $spot): ?>
            if (<?= json_encode($spot['lat']) ?> != null && <?= json_encode($spot['lng']) ?> != null) {
                var lat = parseFloat(<?= json_encode($spot['lat']) ?>);
                var lng = parseFloat(<?= json_encode($spot['lng']) ?>);
                var m = L.marker([lat, lng]).addTo(map);
                m.bindPopup('<strong>' + escapeHtml(<?= json_encode($spot['name']) ?>) + '</strong>');
                markers.push(m);
            }
            <?php endforeach; ?>
            if (markers.length > 1) {
                fitAllMarkers(map, markers);
            } else if (markers.length === 1 && <?= json_encode($spots[0]['lat'] ?? null) ?> != null) {
                map.setView([parseFloat(<?= json_encode($spots[0]['lat']) ?>), parseFloat(<?= json_encode($spots[0]['lng']) ?>)], 13);
            }
        });
        </script>
    </div>
</section>
<?php endif; ?>

<section class="panel">
    <h2>評論</h2>
    <?php if ($user && $isParticipating): ?>
        <form method="post" action="/actions/review.php" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
            <input type="hidden" name="intent" value="<?= $myReview ? 'update' : 'create' ?>">
            <?php if ($myReview): ?>
                <input type="hidden" name="review_id" value="<?= (int) $myReview['id'] ?>">
            <?php endif; ?>
            <label>評分
                <select name="rating" required>
                    <?php for ($score = 5; $score >= 1; $score--): ?>
                        <option value="<?= $score ?>" <?= $myReview && (int) $myReview['rating'] === $score ? 'selected' : '' ?>><?= $score ?> 分</option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>評論
                <textarea name="comment" placeholder="分享你的行程心得"><?= e($myReview['comment'] ?? '') ?></textarea>
            </label>
            <div class="actions">
                <button class="primary" type="submit"><?= $myReview ? '更新評論' : '送出評論' ?></button>
            </div>
        </form>
        <?php if ($myReview): ?>
            <form method="post" action="/actions/review.php" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
                <input type="hidden" name="review_id" value="<?= (int) $myReview['id'] ?>">
                <input type="hidden" name="intent" value="delete">
                <button class="danger small" type="submit">刪除我的評論</button>
            </form>
        <?php endif; ?>
    <?php elseif ($user): ?>
        <p class="muted">參加行程後才能留下評論。</p>
    <?php else: ?>
        <p class="muted">登入並參加行程後即可評論。</p>
    <?php endif; ?>

    <div class="grid">
        <?php foreach ($reviews as $review): ?>
            <article class="card">
                <div class="card-body">
                    <p><strong><?= e($review['reviewer_name'] ?: '匿名使用者') ?></strong> <span class="badge gray"><?= (int) $review['rating'] ?> 分</span></p>
                    <p><?= e($review['comment'] ?: '沒有留下文字評論。') ?></p>
                    <p class="muted">更新於 <?= e(format_date($review['updated_at'])) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$reviews): ?>
            <p class="muted">目前還沒有評論。</p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
