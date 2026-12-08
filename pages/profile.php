<?php
require_once __DIR__ . '/../config/database.php';
require_login();
$uid = $_SESSION['user_id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$uid]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $errors[] = 'A jelenlegi jelszó nem helyes.';
    }
    if (mb_strlen($new) < 6) {
        $errors[] = 'Az új jelszó legalább 6 karakter legyen.';
    }
    if ($new !== $confirm) {
        $errors[] = 'A két új jelszó nem egyezik.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        flash('A jelszavad megváltozott.');
        redirect('/pages/profile.php');
    }
}

$pageTitle = 'Profil';
$active = 'profile';
include __DIR__ . '/../includes/header.php';
?>

<section class="card narrow">
    <h2>Fiókadatok</h2>
    <p class="muted small">Felhasználónév</p>
    <p><strong><?= e($_SESSION['username']) ?></strong></p>
    <p class="muted small">Szerepkör</p>
    <p><strong><?= e(role_label($_SESSION['role'] ?? '')) ?></strong></p>
</section>

<section class="card narrow">
    <h2>Jelszó módosítása</h2>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label for="current_password">Jelenlegi jelszó</label>
        <input type="password" id="current_password" name="current_password" required>

        <label for="new_password">Új jelszó (min. 6 karakter)</label>
        <input type="password" id="new_password" name="new_password" required>

        <label for="confirm_password">Új jelszó még egyszer</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <button type="submit" class="btn">Jelszó mentése</button>
    </form>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
