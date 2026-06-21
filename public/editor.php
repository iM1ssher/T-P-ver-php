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
$pageType = 'editor';
$bodyDataAttrs = $trip
    ? ' data-trip-id="' . (int) $trip['id'] . '" data-trip-title="' . e($trip['title']) . '"'
    : '';
$loadMap = $trip !== null;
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

<?php if ($trip):
/* ── 行程景點 ── */
$spotsStmt = pdo()->prepare(
    'SELECT id, name, lat, lng, sort_order
     FROM trip_spots WHERE trip_id = ? ORDER BY sort_order ASC'
);
$spotsStmt->execute([$trip['id']]);
$editorSpots = $spotsStmt->fetchAll();
$hasEditorSpots = count($editorSpots) > 0;
?>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<section class="panel">
    <h2>行程景點</h2>

    <!-- 現有景點清單 -->
    <div id="spot-list" style="margin-bottom:16px;">
        <?php foreach ($editorSpots as $spot): ?>
        <div class="card spot-item" data-spot-id="<?= (int) $spot['id'] ?>" style="margin-bottom:8px;">
            <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <span style="cursor:grab;color:#94a3b8;" title="拖曳排序">⠿</span>
                <div style="flex:1;">
                    <strong><?= e($spot['name']) ?></strong>
                    <span class="muted" style="font-size:13px;"><?= e((string) $spot['lat']) ?>, <?= e((string) $spot['lng']) ?></span>
                </div>
                <button class="small" onclick="editSpot(<?= (int) $spot['id'] ?>, '<?= e($spot['name'], "'") ?>', <?= e((string) $spot['lat']) ?>, <?= e((string) $spot['lng']) ?>)">編輯</button>
                <form method="post" action="/actions/spot-save.php" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="intent" value="delete">
                    <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
                    <input type="hidden" name="spot_id" value="<?= (int) $spot['id'] ?>">
                    <button class="danger small" type="submit" onclick="return confirm('確定刪除此景點？')">刪除</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$hasEditorSpots): ?>
        <p class="muted">尚未新增任何景點。</p>
        <?php endif; ?>
    </div>

    <!-- 新增/編輯表單 -->
    <form id="spot-form" method="post" action="/actions/spot-save.php" class="form-grid" style="border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
        <?= csrf_field() ?>
        <input type="hidden" name="trip_id" value="<?= (int) $trip['id'] ?>">
        <input type="hidden" name="spot_id" id="spot-id" value="">
        <input type="hidden" name="intent" id="spot-intent" value="create">
        <div class="grid two">
            <label>景點名稱
                <input type="text" name="name" id="spot-name" required maxlength="255" placeholder="例如：台北101">
            </label>
            <label>經度
                <input type="number" name="lng" id="spot-lng" step="0.0000001" required placeholder="121.565">
            </label>
        </div>
        <div class="grid two">
            <label>緯度
                <input type="number" name="lat" id="spot-lat" step="0.0000001" required placeholder="25.033">
            </label>
            <div style="display:flex;align-items:flex-end;gap:8px;">
                <button class="primary" type="submit" id="spot-submit">新增景點</button>
                <button type="button" id="spot-cancel" style="display:none;" onclick="resetSpotForm()">取消編輯</button>
            </div>
        </div>
    </form>

    <!-- 地圖選點 -->
    <div id="spot-picker-map" style="height:250px;border-radius:8px;overflow:hidden;margin-top:12px;"></div>
    <p class="muted" style="font-size:13px;margin-top:6px;">點擊地圖標記位置，經緯度會自動填入。</p>
</section>

<script>
var spotPickerMap, spotPickerMarker;

function initSpotPicker() {
    spotPickerMap = L.map('spot-picker-map').setView([25.033, 121.565], 8);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 18,
    }).addTo(spotPickerMap);

    spotPickerMap.on('click', function (e) {
        if (spotPickerMarker) {
            spotPickerMarker.setLatLng(e.latlng);
        } else {
            spotPickerMarker = L.marker(e.latlng).addTo(spotPickerMap);
        }
        document.getElementById('spot-lat').value = e.latlng.lat.toFixed(6);
        document.getElementById('spot-lng').value = e.latlng.lng.toFixed(6);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initSpotPicker();

    /* ── SortableJS: 拖曳排序 ── */
    var spotList = document.getElementById('spot-list');
    if (spotList) {
        new Sortable(spotList, {
            handle: '.card-body',
            animation: 150,
            onEnd: function () {
                var ids = [];
                spotList.querySelectorAll('.spot-item').forEach(function (el) {
                    ids.push(el.dataset.spotId);
                });
                var form = document.createElement('form');
                form.method = 'post';
                form.action = '/actions/reorder-spots.php';
                form.innerHTML = '<?= csrf_field() ?>' +
                    '<input name="trip_id" value="<?= (int) $trip['id'] ?>">' +
                    '<input name="spot_ids" value="' + ids.join(',') + '">';
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
});

/* ── 編輯景點 ── */
function editSpot(spotId, name, lat, lng) {
    document.getElementById('spot-id').value = spotId;
    document.getElementById('spot-name').value = name;
    document.getElementById('spot-lat').value = lat;
    document.getElementById('spot-lng').value = lng;
    document.getElementById('spot-intent').value = 'update';
    document.getElementById('spot-submit').textContent = '更新景點';
    document.getElementById('spot-cancel').style.display = 'inline-flex';

    /* 移動地圖到該點 */
    if (spotPickerMap) {
        spotPickerMap.setView([parseFloat(lat), parseFloat(lng)], 13);
        if (spotPickerMarker) {
            spotPickerMarker.setLatLng([parseFloat(lat), parseFloat(lng)]);
        } else {
            spotPickerMarker = L.marker([parseFloat(lat), parseFloat(lng)]).addTo(spotPickerMap);
        }
    }
}

function resetSpotForm() {
    document.getElementById('spot-id').value = '';
    document.getElementById('spot-name').value = '';
    document.getElementById('spot-lat').value = '';
    document.getElementById('spot-lng').value = '';
    document.getElementById('spot-intent').value = 'create';
    document.getElementById('spot-submit').textContent = '新增景點';
    document.getElementById('spot-cancel').style.display = 'none';
}
</script>

<?php endif; ?><!-- end if trip -->
<?php require __DIR__ . '/../partials/footer.php'; ?>
