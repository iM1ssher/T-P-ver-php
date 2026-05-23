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
$title = trim((string) ($_POST['title'] ?? ''));
$summary = trim_or_null($_POST['summary'] ?? null);
$coverImage = trim_or_null($_POST['cover_image'] ?? null);
$intent = (string) ($_POST['intent'] ?? 'draft');
$isPublished = $intent === 'publish' ? 1 : 0;

if ($title === '') {
    flash('error', '行程標題為必填欄位。');
    redirect($tripId ? '/editor.php?id=' . $tripId : '/editor.php');
}

if ($tripId !== null) {
    $trip = find_trip($tripId);
    if (!$trip || (int) $trip['author_id'] !== (int) $user['id']) {
        abort_page(404, '找不到資料', '找不到這個行程，或你沒有編輯權限。');
    }

    $stmt = pdo()->prepare('UPDATE trips SET title = ?, summary = ?, cover_image = ?, is_published = ? WHERE id = ? AND author_id = ?');
    $stmt->execute([$title, $summary, $coverImage, $isPublished, $tripId, $user['id']]);
    flash('success', $isPublished ? '行程已發布。' : '草稿已儲存。');
    redirect('/editor.php?id=' . $tripId);
}

$stmt = pdo()->prepare('INSERT INTO trips (title, summary, cover_image, is_published, author_id) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$title, $summary, $coverImage, $isPublished, $user['id']]);
$newTripId = (int) pdo()->lastInsertId();

flash('success', $isPublished ? '行程已建立並發布。' : '行程草稿已建立。');
redirect('/editor.php?id=' . $newTripId);
