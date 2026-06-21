<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/trips.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/planner-dashboard.php');
}

verify_csrf();
$user = require_role('planner');

$intent = (string) ($_POST['intent'] ?? '');
$tripId = input_int($_POST, 'trip_id');

if ($tripId === null) {
    flash('error', '缺少行程 ID。');
    redirect('/editor.php');
}

/* 驗證行程所有權 */
$trip = find_trip($tripId);
if (!$trip || (int) $trip['author_id'] !== (int) $user['id']) {
    abort_page(404, '找不到資料', '你沒有編輯此行程的權限。');
}

$pdo = pdo();

if ($intent === 'create') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $lat = (float) ($_POST['lat'] ?? 0);
    $lng = (float) ($_POST['lng'] ?? 0);

    if ($name === '') {
        flash('error', '景點名稱為必填。');
        redirect('/editor.php?id=' . $tripId);
    }

    /* 取得下一個 sort_order */
    $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_sort FROM trip_spots WHERE trip_id = ?');
    $maxStmt->execute([$tripId]);
    $nextSort = (int) $maxStmt->fetchColumn();

    $stmt = $pdo->prepare('INSERT INTO trip_spots (trip_id, name, lat, lng, sort_order) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$tripId, $name, $lat, $lng, $nextSort]);
    flash('success', '景點已新增。');

} elseif ($intent === 'update') {
    $spotId = input_int($_POST, 'spot_id');
    $name = trim((string) ($_POST['name'] ?? ''));
    $lat = (float) ($_POST['lat'] ?? 0);
    $lng = (float) ($_POST['lng'] ?? 0);

    if ($spotId === null || $name === '') {
        flash('error', '參數不足，無法更新。');
        redirect('/editor.php?id=' . $tripId);
    }

    $stmt = $pdo->prepare('UPDATE trip_spots SET name = ?, lat = ?, lng = ? WHERE id = ? AND trip_id = ?');
    $stmt->execute([$name, $lat, $lng, $spotId, $tripId]);
    flash('success', '景點已更新。');

} elseif ($intent === 'delete') {
    $spotId = input_int($_POST, 'spot_id');

    if ($spotId === null) {
        flash('error', '缺少景點 ID。');
        redirect('/editor.php?id=' . $tripId);
    }

    $stmt = $pdo->prepare('DELETE FROM trip_spots WHERE id = ? AND trip_id = ?');
    $stmt->execute([$spotId, $tripId]);
    flash('success', '景點已刪除。');
}

redirect('/editor.php?id=' . $tripId);
