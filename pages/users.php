<?php
require_once __DIR__ . '/../config/database.php';
require_role('admin');

$roles = ['diak' => 'Diák', 'tanar' => 'Tanár', 'admin' => 'Admin'];
$errors = [];
$form = ['username' => '', 'role' => 'diak'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $form['username'] = trim($_POST['username'] ?? '');
        $form['role'] = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';

        if (mb_strlen($form['username']) < 3 || mb_strlen($form['username']) > 50) {
            $errors[] = 'A felhasználónév 3-50 karakter legyen.';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'A jelszó legalább 6 karakter legyen.';
        }
        if (!isset($roles[$form['role']])) {
            $errors[] = 'Érvénytelen szerepkör.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $stmt->execute([$form['username']]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Ez a felhasználónév már foglalt.';
            }
        }
        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
            $stmt->execute([$form['username'], password_hash($password, PASSWORD_DEFAULT), $form['role']]);
            flash('Új felhasználó létrehozva.');
            redirect('/pages/users.php');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            flash('A saját fiókodat nem törölheted.', 'error');
        } else {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            flash('A felhasználó törölve.');
        }
        redirect('/pages/users.php');
    }
}
$users = $pdo->query("
    SELECT u.id, u.username, u.role, c.name AS class_name
    FROM users u
    LEFT JOIN classes c ON c.id = u.class_id
    ORDER BY
        CASE u.role
            WHEN 'admin' THEN 1
            WHEN 'tanar' THEN 2
            WHEN 'diak' THEN 3
            ELSE 4
        END,
        u.username
")->fetchAll();

$pageTitle = 'Felhasználók';
$active = 'users';
include __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h2>Új felhasználó</h2>
    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div>
                <label for="username">Felhasználónév</label>
                <input type="text" id="username" name="username" maxlength="50" value="<?= e($form['username']) ?>" required>
            </div>
            <div>
                <label for="password">Jelszó</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div>
                <label for="role">Szerepkör</label>
                <select id="role" name="role">
                    <?php foreach ($roles as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $form['role'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn">Létrehozás</button>
    </form>
</section>

<section class="card">
    <h2>Összes felhasználó</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Felhasználónév</th><th>Szerepkör</th><th>Osztály</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['username']) ?></td>
                    <td><span class="badge badge-blue"><?= e($roles[$u['role']]) ?></span></td>
                    <td><?= $u['class_name'] ? e($u['class_name']) : '<span class="muted">–</span>' ?></td>
                    <td class="actions">
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="post" class="inline" data-confirm="Biztosan törlöd? Minden adata is törlődik.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">Törlés</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
