<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/trips.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/planner-dashboard.php');
}

verify_csrf();
$user = require_role('planner');

$tripId = input_int($_POST, 'trip_id');
$spotIdsRaw = $_POST['spot_ids'] ?? '';

if ($tripId === null || $spotIdsRaw === '') {
    flash('error', '參數不足，無法重新排序。');
    redirect('/editor.php?id=' . $tripId);
}

/* 驗證行程所有權 */
$trip = find_trip($tripId);
if (!$trip || (int) $trip['author_id'] !== (int) $user['id']) {
    abort_page(404, '找不到資料', '你沒有編輯此行程的權限。');
}

$spotIds = explode(',', $spotIdsRaw);
$pdo = pdo();
$stmt = $pdo->prepare('UPDATE trip_spots SET sort_order = ? WHERE id = ? AND trip_id = ?');

foreach ($spotIds as $index => $idStr) {
    $spotId = (int) trim($idStr);
    if ($spotId > 0) {
        $stmt->execute([$index, $spotId, $tripId]);
    }
}

flash('success', '景點順序已更新。');
redirect('/editor.php?id=' . $tripId);
