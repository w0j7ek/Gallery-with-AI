<?php
require_once 'session.php';
require_once 'db.php';
require_once 'config.php';

if (!is_logged_in()) {
    header('Location: auth.php');
    exit;
}

$user_id = current_user_id();
$errors = [];
$success = '';
$generated_img = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prompt = trim($_POST['prompt'] ?? '');
    if (!$prompt) {
        $errors[] = 'Podaj opis (prompt)!';
    } else {
        $payload = json_encode(['inputs' => $prompt]);
        $ch = curl_init('https://api-inference.huggingface.co/models/' . HF_GEN_MODEL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . HF_API_TOKEN,
            'Content-Type: application/json'
        ]);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        file_put_contents('last_response.txt', $response);

        $img_data = false;
        $jsonCheck = json_decode($response, true);
        if (($http_code !== 200) || (is_array($jsonCheck) && isset($jsonCheck['error']))) {
            $err_msg = is_array($jsonCheck) && isset($jsonCheck['error']) ? $jsonCheck['error'] : 'Nieznany błąd API';
            $errors[] = 'Błąd API HuggingFace: ' . $err_msg . ' (HTTP ' . $http_code . ')';
        } else {
            $img_data = $response;
        }

        if ($img_data && empty($errors)) {
            $uploadDir = __DIR__ . "/uploads/$user_id/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $unique = uniqid('ai_', true) . '.png';
            $imgPath = $uploadDir . $unique;
            file_put_contents($imgPath, $img_data);

            $stmt = $pdo->prepare("INSERT INTO images (user_id, image_name, description, is_public, is_avatar) VALUES (?, ?, ?, ?, 0)");
            $stmt->execute([$user_id, $unique, $prompt, 1]);
            $success = 'Obraz wygenerowany i zapisany!';
            $generated_img = "uploads/$user_id/$unique";
        } elseif (empty($errors)) {
            $errors[] = 'Nie udało się wygenerować obrazu. Spróbuj ponownie później.';
        }
    }
}

$avatar = null;
foreach (['jpg','jpeg','png','gif'] as $ext) {
    $path = "uploads/" . current_user_id() . "/avatar.$ext";
    if (file_exists($path)) { $avatar = $path; break; }
}
if (!$avatar) {
    $avatar = "https://ui-avatars.com/api/?name=" . urlencode(current_username()) . "&background=0066cc&color=fff&size=32";
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Generowanie obrazu AI</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.2/dist/vapor/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-dark">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold fs-4" href="#">Galeria</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a href="index.php" class="nav-link"><i class="bi bi-images me-1"></i>Galeria</a>
        </li>
        <li class="nav-item">
          <a href="generate.php" class="nav-link"><i class="bi bi-magic me-1"></i>AI Gen</a>
        </li>
        <li class="nav-item">
          <button class="btn btn-danger btn-sm ms-lg-2" data-bs-toggle="modal" data-bs-target="#uploadModal">
            <i class="bi bi-cloud-upload me-1"></i>Dodaj zdjęcie
          </button>
        </li>
        <li class="nav-item dropdown ms-lg-2">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="<?= $avatar ?>" alt="avatar" class="avatar me-2" style="width:32px;height:32px;">
            <span><?= htmlspecialchars(current_username()) ?></span>
            <?= is_admin() ? ' <span class="badge bg-info ms-1">admin</span>' : '' ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end bg-dark text-light border-primary mt-2" aria-labelledby="userDropdown">
            <li>
              <a class="dropdown-item" href="profile.php">
                <i class="bi bi-person-circle me-2"></i>Mój profil
              </a>
            </li>
            <li>
              <a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Wyloguj</a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-5">
  <div class="card bg-dark text-light border-primary shadow-lg mb-4">
    <div class="card-body">
      <h3 class="mb-4">Generuj obraz AI (SDXL)</h3>
      <?php foreach($errors as $err): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
      <?php endforeach; ?>
      <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <form method="post" autocomplete="off" id="genForm">
        <div class="mb-3">
          <label for="prompt" class="form-label">Opis (prompt):</label>
          <input type="text" name="prompt" id="prompt" class="form-control" required maxlength="200">
        </div>
        <button type="submit" class="btn btn-primary" id="genBtn">Generuj obraz</button>
        <div id="genLoader" class="text-center py-2" style="display:none;">
          <div class="spinner-border text-info" role="status">
            <span class="visually-hidden">Ładowanie...</span>
          </div>
          <div>Generowanie obrazu...</div>
        </div>
      </form>
      <?php if ($generated_img): ?>
        <div class="mt-4 text-center">
          <h5>Wygenerowany obraz:</h5>
          <img src="<?= htmlspecialchars($generated_img) ?>" alt="AI obraz" class="img-fluid rounded border border-primary" style="max-width:400px;">
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const genForm = document.getElementById('genForm');
  if (genForm) {
    genForm.onsubmit = function(e) {
      const btn = genForm.querySelector('#genBtn');
      btn.disabled = true;
      document.getElementById('genLoader').style.display = 'block';
    };
  }
});
</script>
</body>
</html>