<?php
require_once 'session.php';
require_once 'db.php';

header('Content-Type: application/json');

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) ? max(1, intval($_GET['per_page'])) : 9;

$is_admin = is_admin();
$is_own_profile = ($user_id == current_user_id());

if ($is_own_profile || $is_admin) {
    $stmt_total = $pdo->prepare("SELECT COUNT(*) as total FROM images WHERE user_id = ? AND is_avatar = 0");
    $stmt_total->execute([$user_id]);
    $total_images = $stmt_total->fetch()['total'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM images WHERE user_id = ? AND is_avatar = 0 ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $per_page, PDO::PARAM_INT);
    $stmt->bindValue(3, ($page - 1) * $per_page, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt_total = $pdo->prepare("SELECT COUNT(*) as total FROM images WHERE user_id = ? AND is_avatar = 0 AND is_public = 1");
    $stmt_total->execute([$user_id]);
    $total_images = $stmt_total->fetch()['total'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM images WHERE user_id = ? AND is_avatar = 0 AND is_public = 1 ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $per_page, PDO::PARAM_INT);
    $stmt->bindValue(3, ($page - 1) * $per_page, PDO::PARAM_INT);
    $stmt->execute();
}

$images_db = $stmt->fetchAll();
$total_pages = max(1, ceil($total_images / $per_page));
$images = [];
foreach ($images_db as $img) {
    $stmt2 = $pdo->prepare('
        SELECT t.name FROM image_tags it
        JOIN tags t ON it.tag_id = t.id
        WHERE it.image_id = ?
    ');
    $stmt2->execute([$img['id']]);
    $tags = $stmt2->fetchAll(PDO::FETCH_COLUMN);
    $images[] = [
        'url' => "uploads/{$user_id}/{$img['image_name']}",
        'desc' => $img['description'],
        'tags' => $tags,
        'image_id' => $img['id']
    ];
}
echo json_encode([
    'images' => $images,
    'total_pages' => $total_pages,
    'current_page' => $page
]);