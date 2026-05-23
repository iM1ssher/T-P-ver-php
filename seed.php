<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/reviews.php';

$db = pdo();

$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['reviews', 'favorite_planners', 'favorite_trips', 'trip_participations', 'trips', 'users'] as $table) {
    $db->exec("TRUNCATE TABLE {$table}");
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');

$password = password_hash('password123', PASSWORD_DEFAULT);

$users = [
    ['admin@example.com', $password, '平台管理員', null, 'admin'],
    ['traveler@example.com', $password, '小旅人 Jason', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?q=80&w=400&auto=format&fit=crop', 'traveler'],
    ['planner@example.com', $password, 'Sarah 京都規劃師', 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?q=80&w=400&auto=format&fit=crop', 'planner'],
    ['planner2@example.com', $password, 'Leo 極地探險顧問', 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?q=80&w=400&auto=format&fit=crop', 'planner'],
];

$insertUser = $db->prepare('INSERT INTO users (email, password, name, avatar_url, role) VALUES (?, ?, ?, ?, ?)');
$userIds = [];
foreach ($users as $user) {
    $insertUser->execute($user);
    $userIds[$user[0]] = (int) $db->lastInsertId();
}

$trips = [
    [
        '京都楓葉季：5天4夜深度遊',
        'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?q=80&w=1200&auto=format&fit=crop',
        '走訪清水寺、嵐山與祇園小巷，安排茶道體驗與懷石料理。',
        1,
        $userIds['planner@example.com'],
    ],
    [
        '峇里島海景 Villa 放空假期',
        'https://images.unsplash.com/photo-1537996194471-e657df975ab4?q=80&w=1200&auto=format&fit=crop',
        '精選海景住宿、SPA、瑜珈與慢節奏島嶼探索。',
        1,
        $userIds['planner@example.com'],
    ],
    [
        '紐約曼哈頓城市漫步',
        'https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?q=80&w=1200&auto=format&fit=crop',
        '中央公園、博物館、百老匯與深夜餐館路線規劃。',
        0,
        $userIds['planner@example.com'],
    ],
    [
        '冰島極光環島探索',
        'https://images.unsplash.com/photo-1521127264627-72ce893e32b4?q=80&w=1200&auto=format&fit=crop',
        '10 天自駕環島，追尋北極光、冰川健行與火山地貌。',
        1,
        $userIds['planner2@example.com'],
    ],
    [
        '瑞士冰河列車與山城巡禮',
        'https://images.unsplash.com/photo-1530122037265-a5f1f91d3b99?q=80&w=1200&auto=format&fit=crop',
        '搭乘景觀列車穿越阿爾卑斯山，停留策馬特與格林德瓦。',
        1,
        $userIds['planner2@example.com'],
    ],
];

$insertTrip = $db->prepare('INSERT INTO trips (title, cover_image, summary, is_published, author_id) VALUES (?, ?, ?, ?, ?)');
$tripIds = [];
foreach ($trips as $trip) {
    $insertTrip->execute($trip);
    $tripIds[] = (int) $db->lastInsertId();
}

$travelerId = $userIds['traveler@example.com'];
$kyotoTripId = $tripIds[0];
$baliTripId = $tripIds[1];
$icelandTripId = $tripIds[3];

$db->prepare('INSERT INTO trip_participations (user_id, trip_id, status) VALUES (?, ?, ?)')->execute([$travelerId, $kyotoTripId, 'active']);
$db->prepare('INSERT INTO trip_participations (user_id, trip_id, status) VALUES (?, ?, ?)')->execute([$travelerId, $icelandTripId, 'active']);

$db->prepare('INSERT INTO favorite_trips (user_id, trip_id) VALUES (?, ?)')->execute([$travelerId, $baliTripId]);
$db->prepare('INSERT INTO favorite_trips (user_id, trip_id) VALUES (?, ?)')->execute([$userIds['planner@example.com'], $icelandTripId]);
$db->prepare('INSERT INTO favorite_planners (traveler_id, planner_id) VALUES (?, ?)')->execute([$travelerId, $userIds['planner@example.com']]);

$insertReview = $db->prepare('INSERT INTO reviews (reviewer_id, trip_id, rating, comment) VALUES (?, ?, ?, ?)');
$insertReview->execute([$travelerId, $kyotoTripId, 5, '節奏安排剛好，餐廳與散步路線都很有記憶點。']);
$insertReview->execute([$travelerId, $icelandTripId, 4, '自駕資訊完整，天氣備案可以再更詳細。']);

recalculate_trip_rating($kyotoTripId);
recalculate_trip_rating($icelandTripId);

echo "Seed completed.\n";
echo "Accounts:\n";
echo "- admin@example.com / password123 / admin\n";
echo "- traveler@example.com / password123 / traveler\n";
echo "- planner@example.com / password123 / planner\n";
echo "- planner2@example.com / password123 / planner\n";
