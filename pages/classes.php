<?php
require_once __DIR__ . '/../config/database.php';
require_role('admin');

$teachers = $pdo->query("SELECT id, username FROM users WHERE role = 'tanar' ORDER BY username")->fetchAll();
$teacherIds = array_map('intval', array_column($teachers, 'id'));

$errors = [];
$form = ['id' => 0, 'name' => '', 'homeroom' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $form = [
            'id'       => $id,
            'name'     => trim($_POST['name'] ?? ''),
            'homeroom' => (int)($_POST['homeroom'] ?? 0),
        ];

        if ($form['name'] === '') {
            $errors[] = 'Az osztály neve kötelező.';
        } elseif (mb_strlen($form['name']) > 20) {
            $errors[] = 'Az osztály neve legfeljebb 20 karakter lehet.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE name = ? AND id <> ?');
            $stmt->execute([$form['name'], $id]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Ilyen nevű osztály már van.';
            }
        }

        if ($form['homeroom'] !== 0) {
            if (!in_array($form['homeroom'], $teacherIds, true)) {
                $errors[] = 'Az osztályfőnök csak tanár lehet.';
            } else {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE homeroom_teacher_id = ? AND id <> ?');
                $stmt->execute([$form['homeroom'], $id]);
                if ($stmt->fetchColumn() > 0) {
                    $errors[] = 'Ez a tanár már egy másik osztály osztályfőnöke.';
                }
            }
        }

        if (!$errors) {
            $homeroom = $form['homeroom'] ?: null;
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE classes SET name = ?, homeroom_teacher_id = ? WHERE id = ?');
                $stmt->execute([$form['name'], $homeroom, $id]);
                flash('Az osztály módosítva.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO classes (name, homeroom_teacher_id) VALUES (?, ?)');
                $stmt->execute([$form['name'], $homeroom]);
                flash('Új osztály létrehozva.');
            }
            redirect('/pages/classes.php');
        }
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM classes WHERE id = ?');
        $stmt->execute([$id]);
        flash('Az osztály törölve.');
        redirect('/pages/classes.php');
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id, name, homeroom_teacher_id FROM classes WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = ['id' => (int)$row['id'], 'name' => $row['name'], 'homeroom' => (int)$row['homeroom_teacher_id']];
    }
}

$classes = $pdo->query("SELECT c.id, c.name, u.username AS homeroom,
                               (SELECT COUNT(*) FROM users s WHERE s.class_id = c.id) AS students
                        FROM classes c
                        LEFT JOIN users u ON u.id = c.homeroom_teacher_id
                        ORDER BY c.name")->fetchAll();

$pageTitle = 'Osztályok';
$active = 'classes';
include __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h2><?= $form['id'] ? 'Osztály szerkesztése' : 'Új osztály' ?></h2>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="inline-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
        <input type="text" name="name" placeholder="Pl. 9.A" maxlength="20" value="<?= e($form['name']) ?>" required>
        <select name="homeroom">
            <option value="0">Nincs osztályfőnök</option>
            <?php foreach ($teachers as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= $form['homeroom'] === (int)$t['id'] ? 'selected' : '' ?>>
                    <?= e($t['username']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn"><?= $form['id'] ? 'Mentés' : 'Osztály létrehozása' ?></button>
        <?php if ($form['id']): ?>
            <a href="<?= BASE_URL ?>/pages/classes.php" class="btn btn-light">Mégse</a>
        <?php endif; ?>
    </form>
</section>

<section class="card">
    <h2>Osztályok</h2>
    <?php if (!$classes): ?>
        <p class="muted">Még nincs osztály. Hozd létre az elsőt fent!</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Osztály</th><th>Osztályfőnök</th><th>Tanulók</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><strong><?= e($c['name']) ?></strong></td>
                        <td><?= $c['homeroom'] ? e($c['homeroom']) : '<span class="muted">–</span>' ?></td>
                        <td><?= (int)$c['students'] ?> fő</td>
                        <td class="actions">
                            <a href="<?= BASE_URL ?>/pages/class.php?id=<?= (int)$c['id'] ?>" class="btn btn-small">Tanulók és tantárgyak</a>
                            <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-small btn-light">Szerkesztés</a>
                            <form method="post" class="inline" data-confirm="Biztosan törlöd az osztályt? A tanulók megmaradnak, de osztály nélkül maradnak.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
