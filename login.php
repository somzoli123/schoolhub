<?php
require_once __DIR__ . '/config/database.php';

if (!empty($_SESSION['user_id'])) {
    redirect(home_path());
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Add meg a felhasználónevet és a jelszót.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            redirect(home_path());
        } else {
            $error = 'Hibás felhasználónév vagy jelszó.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bejelentkezés – SchoolHub</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-box card">
        <h1 class="logo">School<span>Hub</span></h1>
        <p class="muted">Jelentkezz be a feladataid kezeléséhez.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label for="username">Felhasználónév</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" autofocus required>

            <label for="password">Jelszó</label>
            <input type="password" id="password" name="password" required>

            <button type="submit" class="btn btn-block">Bejelentkezés</button>
        </form>
        <p class="muted small">Demó: <strong>admin</strong> / admin123<br>tanar / tanar123 &middot; diak / diak123</p>
    </div>
</body>
</html>
