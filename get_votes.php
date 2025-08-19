<?php
require_once 'db.php';
header('Content-Type: application/json');

$image_id = intval($_GET['image_id'] ?? 0);
$stmt = $pdo->prepare("SELECT SUM(vote = 1) AS likes, SUM(vote = -1) AS dislikes FROM image_votes WHERE image_id = ?");
$stmt->execute([$image_id]);
$data = $stmt->fetch();
echo json_encode([
    'likes' => intval($data['likes'] ?? 0),
    'dislikes' => intval($data['dislikes'] ?? 0)
]);
?>