<?php
require_once 'session.php';
require_once 'db.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Brak autoryzacji']);
    exit;
}


$image_id = intval($_POST['image_id'] ?? 0);
$owner_id = intval($_POST['owner_id'] ?? 0);
$img_name = $_POST['img_name'] ?? '';

if (!$image_id || !$owner_id || !$img_name) {
    echo json_encode(['success' => false, 'error' => 'Brak danych']);
    exit;
}

$user_id = current_user_id();
$is_admin = is_admin();


if (!$is_admin && $user_id != $owner_id) {
    echo json_encode(['success' => false, 'error' => 'Brak uprawnień']);
    exit;
}

$imgPath = __DIR__ . "/uploads/$owner_id/$img_name";
if (is_file($imgPath)) {
    unlink($imgPath);
}


$stmt = $pdo->prepare("DELETE FROM images WHERE id = ? AND user_id = ?");
$ok = $stmt->execute([$image_id, $owner_id]);

echo json_encode(['success' => $ok]);