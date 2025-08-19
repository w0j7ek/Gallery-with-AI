<?php
require_once 'session.php';
require_once 'db.php';
require_once 'config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Brak autoryzacji']);
    exit;
}

$user_id = current_user_id();
$desc = trim($_POST['desc'] ?? '');
$is_public = isset($_POST['is_public']) ? 1 : 0;

if (empty($desc) || empty($_FILES['image'])) {
    echo json_encode(['success' => false, 'error' => 'Brak opisu lub pliku']);
    exit;
}

$uploadDir = __DIR__ . "/uploads/$user_id/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$img = $_FILES['image'];
$ext = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','gif'];
if (!in_array($ext, $allowed)) {
    echo json_encode(['success' => false, 'error' => 'Nieprawidłowy format']);
    exit;
}

$is_avatar = 0;
if (strpos($img['name'], 'avatar') !== false) $is_avatar = 1;

$unique = uniqid('', true) . '.' . $ext;
$imgPath = $uploadDir . $unique;

if (move_uploaded_file($img['tmp_name'], $imgPath)) {

    $stmt = $pdo->prepare("INSERT INTO images (user_id, image_name, description, is_public, is_avatar) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $unique, $desc, $is_public, $is_avatar]);
    $image_id = $pdo->lastInsertId();

    $imageData = file_get_contents($imgPath);
    $ch = curl_init("https://api-inference.huggingface.co/models/" . HF_TAG_MODEL);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $imageData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . HF_API_TOKEN,
        "Content-Type: application/octet-stream"
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $tags = [];
    if ($response !== false && $http_code == 200 && strlen($response) > 0) {
        $result = json_decode($response, true);
        if (is_array($result)) {
            foreach($result as $tag) {
                if (isset($tag['label']) && isset($tag['score']) && $tag['score'] > 0.1) {
                    $tags[] = $tag['label'];
                }
            }
            $tags = array_slice($tags, 0, 5);
        }
    }

    echo json_encode([
        'success' => true,
        'tags' => $tags,
        'image_id' => $image_id
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Błąd uploadu']);
}