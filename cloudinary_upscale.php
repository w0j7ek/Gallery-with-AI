<?php
require_once 'config.php';

function cloudinary_upload($file_path) {
    $cloud = CLOUDINARY_CLOUD_NAME;
    $key = CLOUDINARY_API_KEY;
    $secret = CLOUDINARY_API_SECRET;

    $url = "https://api.cloudinary.com/v1_1/$cloud/image/upload";
    $timestamp = time();

    $string_to_sign = "timestamp=$timestamp" . $secret;
    $signature = sha1($string_to_sign);

    $post = [
        "file" => new CURLFile($file_path),
        "timestamp" => $timestamp,
        "api_key" => $key,
        "signature" => $signature,
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $result = curl_exec($ch);
    curl_close($ch);
    $json = json_decode($result, true);
    return $json['public_id'] ?? false;
}

function cloudinary_upscale_url($public_id, $width = 0, $height = 0, $scale = 0, $format = "jpg") {
    $cloud = CLOUDINARY_CLOUD_NAME;


    if ($scale > 1 && $width > 0 && $height > 0) {
        $width *= $scale;
        $height *= $scale;
    }

    $transform = "";
    if ($width > 0 && $height > 0) {
        $transform = "w_$width,h_$height,c_fill,q_auto";
    } elseif ($scale > 1) {
        $transform = "w_$scale.0,h_$scale.0,c_scale,q_auto";
    } else {
        $transform = "q_auto";
    }

    return "https://res.cloudinary.com/$cloud/image/upload/$transform/$public_id.$format";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $img_path = $_POST['image_path'] ?? '';
    $width = intval($_POST['width'] ?? 0);
    $height = intval($_POST['height'] ?? 0);
    $scale = intval($_POST['scale'] ?? 0);

    if (!$img_path) {
        echo json_encode(['success' => false, 'error' => 'Brak ścieżki do pliku']);
        exit;
    }

    $public_id = cloudinary_upload($img_path);
    if (!$public_id) {
        echo json_encode(['success' => false, 'error' => 'Błąd uploadu na Cloudinary']);
        exit;
    }

    $upscale_url = cloudinary_upscale_url($public_id, $width, $height, $scale);
    echo json_encode(['success' => true, 'url' => $upscale_url]);
}
?>