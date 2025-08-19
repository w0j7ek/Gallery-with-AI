<?php
require_once 'session.php';
require_once 'db.php';

header('Content-Type: application/json');

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) ? max(1, intval($_GET['per_page'])) : 9;

$stmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM images 
    WHERE is_public = 1 AND is_avatar = 0
");
$total_images = $stmt->fetch()['total'] ?? 0;
$total_pages = max(1, ceil($total_images / $per_page));

$offset = ($page - 1) * $per_page;

$stmt = $pdo->prepare("
    SELECT images.*, users.username 
    FROM images 
    JOIN users ON images.user_id = users.id 
    WHERE images.is_public = 1 AND images.is_avatar = 0
    ORDER BY images.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$paginated_images = $stmt->fetchAll();

$images = [];
foreach ($paginated_images as $img) {

    $avatar = null;
    foreach (['jpg','jpeg','png','gif'] as $ext) {
        $path = __DIR__ . "/uploads/{$img['user_id']}/avatar.$ext";
        if (file_exists($path)) {
            $avatar = "uploads/{$img['user_id']}/avatar.$ext";
            break;
        }
    }
    if (!$avatar) {
        $avatar = "https://ui-avatars.com/api/?name=" . urlencode($img['username']) . "&background=0066cc&color=fff&size=64";
    }


    $stmt2 = $pdo->prepare('
        SELECT t.name FROM image_tags it
        JOIN tags t ON it.tag_id = t.id
        WHERE it.image_id = ?
    ');
    $stmt2->execute([$img['id']]);
    $tags = $stmt2->fetchAll(PDO::FETCH_COLUMN);

    $images[] = [
        'url' => "uploads/{$img['user_id']}/{$img['image_name']}",
        'desc' => $img['description'],
        'name' => "{$img['user_id']}/{$img['image_name']}",
        'user_id' => $img['user_id'],
        'username' => $img['username'],
        'avatar' => $avatar,
        'tags' => $tags,
        'image_id' => $img['id']
    ];
}

echo json_encode([
    'images' => $images,
    'total_pages' => $total_pages,
    'current_page' => $page
]);