<?php
require_once 'session.php';
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_logged_in()) {
        echo json_encode(['success' => false, 'error' => 'Brak autoryzacji']);
        exit;
    }
    $image_id = intval($_POST['image_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    $user_id = current_user_id();
    if (!$image_id || !$content) {
        echo json_encode(['success' => false, 'error' => 'Brak danych']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO comments (image_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$image_id, $user_id, $content]);
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $image_id = intval($_GET['image_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.image_id = ? ORDER BY c.created_at DESC");
    $stmt->execute([$image_id]);
    $comments = $stmt->fetchAll();
    echo json_encode(['comments' => $comments]);
    exit;
}
?>