<?php
require_once 'session.php';
require_once 'db.php';

header('Content-Type: application/json');
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Brak autoryzacji']);
    exit;
}
$image_id = intval($_POST['image_id'] ?? 0);
$tagsText = $_POST['tags'] ?? '';
if(!$image_id || !$tagsText) {
    echo json_encode(['success' => false, 'error' => 'Brak danych']);
    exit;
}
$tags = array_filter(array_map(function($t) {
    return trim(strtolower($t));
}, explode(',', $tagsText)));

foreach ($tags as $tag) {
    if ($tag == '') continue;
    $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
    $stmt->execute([$tag]);
    $tag_id = $stmt->fetchColumn();
    if (!$tag_id) {
        $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
        $stmt->execute([$tag]);
        $tag_id = $pdo->lastInsertId();
    }
    $stmt = $pdo->prepare("INSERT IGNORE INTO image_tags (image_id, tag_id) VALUES (?, ?)");
    $stmt->execute([$image_id, $tag_id]);
}
echo json_encode(['success' => true]);