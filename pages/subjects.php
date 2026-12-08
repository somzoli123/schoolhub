<?php
require_once __DIR__ . '/../config/database.php';
require_login();
$uid  = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

$errors = [];
$form = ['id' => 0, 'name' => ''];
$rows = [];

if ($role === 'admin') {
    // ---------- Admin: közös tantárgyak kezelése ----------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);

        if ($action === 'save') {
            $name = trim($_POST['name'] ?? '');
            $form = ['id' => $id, 'name' => $name];

            if ($name === '') {
                $errors[] = 'A tantárgy neve kötelező.';
            } elseif (mb_strlen($name) > 50) {
                $errors[] = 'A tantárgy neve legfeljebb 50 karakter lehet.';
            } else {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE name = ? AND id <> ?');
                $stmt->execute([$name, $id]);
                if ($stmt->fetchColumn() > 0) {
                    $errors[] = 'Ilyen nevű tantárgy már van.';
                }
            }

            if (!$errors) {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE subjects SET name = ? WHERE id = ?');
                    $stmt->execute([$name, $id]);
                    flash('A tantárgy módosítva.');
                } else {
                    $stmt = $pdo->prepare('INSERT INTO subjects (name) VALUES (?)');
                    $stmt->execute([$name]);
                    flash('Új tantárgy hozzáadva.');
                }
                redirect('/pages/subjects.php');
            }
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM subjects WHERE id = ?');
            $stmt->execute([$id]);
            flash('A tantárgy törölve.');
            redirect('/pages/subjects.php');
        }
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT id, name FROM subjects WHERE id = ?');
        $stmt->execute([(int)$_GET['edit']]);
        $row = $stmt->fetch();
        if ($row) {
            $form = $row;
        }
    }

    $rows = $pdo->query('SELECT s.id, s.name, COUNT(th.id) AS class_count
                         FROM subjects s LEFT JOIN teaching th ON th.subject_id = s.id
                         GROUP BY s.id, s.name ORDER BY s.name')->fetchAll();
} elseif ($role === 'tanar') {
    // ---------- Tanár: amit tanít ----------
    $stmt = $pdo->prepare('SELECT s.name AS subject, c.name AS class_name
                           FROM teaching th
                           JOIN subjects s ON s.id = th.subject_id
                           JOIN classes c ON c.id = th.class_id
                           WHERE th.teacher_id = ?
                           ORDER BY s.name, c.name');
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
} else {
    // ---------- Diák: az osztálya tantárgyai ----------
    $stmt = $pdo->prepare('SELECT s.name AS subject, u.username AS teacher
                           FROM users me
                           JOIN teaching th ON th.class_id = me.class_id
                           JOIN subjects s ON s.id = th.subject_id
                           JOIN users u ON u.id = th.teacher_id
                           WHERE me.id = ?
                           ORDER BY s.name');
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
}

$pageTitle = $role === 'admin' ? 'Tantárgyak' : 'Tantárgyaim';
$active = 'subjects';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($role === 'admin'): ?>

<section class="card">
    <h2><?= $form['id'] ? 'Tantárgy szerkesztése' : 'Új tantárgy' ?></h2>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="inline-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
        <input type="text" name="name" placeholder="Pl. Történelem" maxlength="50" value="<?= e($form['name']) ?>" required>
        <button type="submit" class="btn"><?= $form['id'] ? 'Mentés' : 'Hozzáadás' ?></button>
        <?php if ($form['id']): ?>
            <a href="<?= BASE_URL ?>/pages/subjects.php" class="btn btn-light">Mégse</a>
        <?php endif; ?>
    </form>
    <p class="muted small">A tantárgyakat az <a href="<?= BASE_URL ?>/pages/classes.php">Osztályok</a> oldalon lehet tanárhoz és osztályhoz rendelni.</p>
</section>

<section class="card">
    <h2>Összes tantárgy</h2>
    <?php if (!$rows): ?>
        <p class="muted">Még nincs tantárgy. Add hozzá az elsőt fent!</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Név</th><th>Osztályok, ahol tanítják</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $s): ?>
                    <tr>
                        <td><?= e($s['name']) ?></td>
                        <td><?= (int)$s['class_count'] ?> db</td>
                        <td class="actions">
                            <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-small btn-light">Szerkesztés</a>
                            <form method="post" class="inline" data-confirm="Biztosan törlöd? A hozzárendelések és a diákok ehhez tartozó feladatai is törlődnek.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">Törlés</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php elseif ($role === 'tanar'): ?>

<section class="card">
    <h2>Amit tanítasz</h2>
    <?php if (!$rows): ?>
        <p class="muted">Az admin még nem rendelt hozzád tantárgyat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tantárgy</th><th>Osztály</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr><td><?= e($r['subject']) ?></td><td><?= e($r['class_name']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php else: ?>

<section class="card">
    <h2>Az osztályod tantárgyai</h2>
    <?php if (!$rows): ?>
        <p class="muted">Még nincs osztályod vagy tantárgyad beállítva. Szólj az adminnak!</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tantárgy</th><th>Tanár</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr><td><?= e($r['subject']) ?></td><td><?= e($r['teacher']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
