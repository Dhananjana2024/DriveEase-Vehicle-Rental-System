<?php
require __DIR__ . '/config.php';

$query = $db->prepare('SELECT mime, image_data FROM vehicle_photos WHERE vehicle_id = ? AND slot = ?');
$query->execute([(int) ($_GET['vehicle'] ?? 0), (int) ($_GET['slot'] ?? 0)]);
$photo = $query->fetch();

if (!$photo || !in_array($photo['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $photo['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
echo $photo['image_data'];
