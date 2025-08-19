<?php
require_once 'db.php';
session_start();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $username = trim($_POST['login_username'] ?? '');
        $password = $_POST['login_password'] ?? '';

        if (!$username || !$password) {
            $errors['login'] = 'Podaj login i hasło!';
        } else {
            $stmt = $pdo->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = ($user['is_admin'] == 1);
                header('Location: index.php');
                exit;
            } else {
                $errors['login'] = 'Nieprawidłowy login lub hasło!';
            }
        }
    }

    if ($action === 'register') {
        $username = trim($_POST['reg_username'] ?? '');
        $email    = trim($_POST['reg_email'] ?? '');
        $password = $_POST['reg_password'] ?? '';

        if (!$username || !$email || !$password) {
            $errors['register'] = 'Wszystkie pola są wymagane!';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $errors['register'] = 'Użytkownik o takim loginie lub emailu już istnieje!';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, is_admin) VALUES (?, ?, ?, 0)");
                $stmt->execute([$username, $email, $hash]);
                $success = 'Rejestracja zakończona sukcesem! Zaloguj się.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Logowanie / Rejestracja</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.2/dist/vapor/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-dark">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card bg-dark text-light border-primary shadow-lg">
          <div class="card-body">
            <ul class="nav nav-tabs mb-4 border-0" id="authTabs" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-pane" type="button" role="tab">Logowanie</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-pane" type="button" role="tab">Rejestracja</button>
              </li>
            </ul>
            <?php if ($success): ?>
              <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <div class="tab-content">
              <div class="tab-pane fade show active" id="login-pane" role="tabpanel">
                <?php if (!empty($errors['login'])): ?>
                  <div class="alert alert-danger"><?= htmlspecialchars($errors['login']) ?></div>
                <?php endif; ?>
                <form method="post" autocomplete="off">
                  <input type="hidden" name="action" value="login">
                  <div class="mb-3">
                    <label for="login_username" class="form-label">Nazwa użytkownika</label>
                    <input type="text" name="login_username" id="login_username" class="form-control" required maxlength="64">
                  </div>
                  <div class="mb-3">
                    <label for="login_password" class="form-label">Hasło</label>
                    <input type="password" name="login_password" id="login_password" class="form-control">
                  </div>
                  <button type="submit" class="btn btn-primary w-100">Zaloguj się</button>
                </form>
              </div>
              <div class="tab-pane fade" id="register-pane" role="tabpanel">
                <?php if (!empty($errors['register'])): ?>
                  <div class="alert alert-danger"><?= htmlspecialchars($errors['register']) ?></div>
                <?php endif; ?>
                <form method="post" autocomplete="off">
                  <input type="hidden" name="action" value="register">
                  <div class="mb-3">
                    <label for="reg_username" class="form-label">Nazwa użytkownika</label>
                    <input type="text" name="reg_username" id="reg_username" class="form-control" required maxlength="64">
                  </div>
                  <div class="mb-3">
                    <label for="reg_email" class="form-label">Adres e-mail</label>
                    <input type="email" name="reg_email" id="reg_email" class="form-control" required maxlength="128">
                  </div>
                  <div class="mb-3">
                    <label for="reg_password" class="form-label">Hasło</label>
                    <input type="password" name="reg_password" id="reg_password" class="form-control">
                  </div>
                  <button type="submit" class="btn btn-primary w-100">Zarejestruj się</button>
                </form>
              </div>
            </div>
            <div class="text-center mt-3">
              <a href="index.php" class="text-secondary">Powrót do strony głównej</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    <?php if (!empty($errors['register'])): ?>
      var tabTrigger = new bootstrap.Tab(document.getElementById('register-tab'));
      tabTrigger.show();
    <?php endif; ?>
  </script>
</body>
</html>