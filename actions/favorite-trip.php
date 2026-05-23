<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/trips.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

verify_csrf();
$user = require_login();

if (!in_array($user['role'], ['traveler', 'planner'], true)) {
    abort_page(403, '無權限', '只有旅人與規劃師可以收藏行程。');
}

$tripId = input_int($_POST, 'trip_id');
if ($tripId === null) {
    flash('error', '無效的行程 ID。');
    redirect('/index.php');
}

$trip = find_trip($tripId);
if (!$trip || (int) $trip['is_published'] !== 1) {
    flash('error', '找不到可收藏的公開行程。');
    redirect('/index.php');
}

$intent = (string) ($_POST['intent'] ?? 'toggle');

if ($intent === 'remove' || user_favorited_trip((int) $user['id'], $tripId)) {
    $stmt = pdo()->prepare('DELETE FROM favorite_trips WHERE user_id = ? AND trip_id = ?');
    $stmt->execute([$user['id'], $tripId]);
    flash('success', '已取消收藏行程。');
} else {
    $stmt = pdo()->prepare('INSERT IGNORE INTO favorite_trips (user_id, trip_id) VALUES (?, ?)');
    $stmt->execute([$user['id'], $tripId]);
    flash('success', '已收藏行程。');
}

redirect('/trip.php?id=' . $tripId);
