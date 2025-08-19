<?php
require_once 'session.php';
if (!is_logged_in()) { header('Location: auth.php'); exit; }
$user_id = current_user_id();

if (!empty($_FILES['avatar']['tmp_name'])) {
    $uploadDir = __DIR__ . "/uploads/$user_id/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
        header('Location: index.php?avatar_error=1');
        exit;
    }
    $avatarPath = $uploadDir . "avatar.$ext";
    foreach (glob($uploadDir . "avatar.*") as $old) unlink($old);
    move_uploaded_file($_FILES['avatar']['tmp_name'], $avatarPath);
}
header('Location: index.php');
exit;
?>