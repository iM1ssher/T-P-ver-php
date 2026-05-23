<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/trips.php';

$user = require_role('planner');
$tripId = input_int($_GET, 'id');
$trip = null;

if ($tripId !== null) {
    $trip = find_trip($tripId);
    if (!$trip || (int) $trip['author_id'] !== (int) $user['id']) {
        abort_page(404, '找不到資料', '找不到這個行程，或你沒有編輯權限。');
    }
}

$pageTitle = $trip ? '編輯行程' : '建立行程';
require __DIR__ . '/../partials/header.php';
?>
<section class="panel narrow">
    <p class="eyebrow"><?= $trip ? '編輯行程' : '建立行程' ?></p>
    <h1><?= $trip ? e($trip['title']) : '新增行程草稿' ?></h1>
    <form method="post" action="/actions/trip-save.php" class="form-grid">
        <?= csrf_field() ?>
        <?php if ($trip): ?>
            <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
        <?php endif; ?>
        <label>行程標題
            <input type="text" name="title" value="<?= e($trip['title'] ?? '') ?>" required maxlength="255">
        </label>
        <label>封面圖片網址
            <input type="url" name="cover_image" value="<?= e($trip['cover_image'] ?? '') ?>" placeholder="https://...">
        </label>
        <label>行程摘要
            <textarea name="summary" placeholder="描述行程亮點、天數與適合對象"><?= e($trip['summary'] ?? '') ?></textarea>
        </label>
        <div class="actions">
            <button type="submit" name="intent" value="draft">儲存草稿</button>
            <button class="primary" type="submit" name="intent" value="publish">發布行程</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
