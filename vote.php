<?php
require_once 'session.php';
require_once 'db.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Brak autoryzacji']);
    exit;
}
$image_id = intval($_POST['image_id'] ?? 0);
$vote = intval($_POST['vote'] ?? 0); // 1 = like, -1 = dislike
$user_id = current_user_id();
if (!$image_id || !in_array($vote, [1, -1])) {
    echo json_encode(['success' => false, 'error' => 'Brak danych']);
    exit;
}
$stmt = $pdo->prepare("INSERT INTO image_votes (image_id, user_id, vote) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE vote = VALUES(vote)");
$stmt->execute([$image_id, $user_id, $vote]);
echo json_encode(['success' => true]);
?>