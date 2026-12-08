<?php
require_once __DIR__ . '/../config/database.php';
require_role('admin');

$classId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT c.id, c.name, u.username AS homeroom
                       FROM classes c LEFT JOIN users u ON u.id = c.homeroom_teacher_id
                       WHERE c.id = ?');
$stmt->execute([$classId]);
$class = $stmt->fetch();

if (!$class) {
    flash('Az osztály nem található.', 'error');
    redirect('/pages/classes.php');
}

$back = '/pages/class.php?id=' . $classId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_student') {
        $stmt = $pdo->prepare("UPDATE users SET class_id = ? WHERE id = ? AND role = 'diak'");
        $stmt->execute([$classId, (int)($_POST['student_id'] ?? 0)]);
        flash($stmt->rowCount() ? 'A tanuló az osztályba került.' : 'Válassz egy tanulót a listából.', $stmt->rowCount() ? 'success' : 'error');
    } elseif ($action === 'remove_student') {
        $stmt = $pdo->prepare("UPDATE users SET class_id = NULL WHERE id = ? AND class_id = ? AND role = 'diak'");
        $stmt->execute([(int)($_POST['student_id'] ?? 0), $classId]);
        flash('A tanuló kikerült az osztályból.');
    } elseif ($action === 'add_teaching') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $teacherId = (int)($_POST['teacher_id'] ?? 0);

        $s = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE id = ?');
        $s->execute([$subjectId]);
        $t = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'tanar'");
        $t->execute([$teacherId]);

        if (!$s->fetchColumn() || !$t->fetchColumn()) {
            flash('Válassz tantárgyat és tanárt a listából.', 'error');
        } else {
            // Ha az osztálynak már van ilyen tantárgya, a tanár cserélődik
            $stmt = $pdo->prepare('INSERT INTO teaching (teacher_id, subject_id, class_id) VALUES (?, ?, ?)
                                   ON DUPLICATE KEY UPDATE teacher_id = ?');
            $stmt->execute([$teacherId, $subjectId, $classId, $teacherId]);
            flash('A tantárgy hozzárendelve az osztályhoz.');
        }
    } elseif ($action === 'remove_teaching') {
        $stmt = $pdo->prepare('DELETE FROM teaching WHERE id = ? AND class_id = ?');
        $stmt->execute([(int)($_POST['teaching_id'] ?? 0), $classId]);
        flash('A hozzárendelés törölve.');
    }
    redirect($back);
}

// Az osztály tanulói
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE role = 'diak' AND class_id = ? ORDER BY username");
$stmt->execute([$classId]);
$students = $stmt->fetchAll();

// Felvehető tanulók (osztály nélküliek és más osztályban lévők)
$stmt = $pdo->prepare("SELECT u.id, u.username, c.name AS class_name
                       FROM users u LEFT JOIN classes c ON c.id = u.class_id
                       WHERE u.role = 'diak' AND (u.class_id IS NULL OR u.class_id <> ?)
                       ORDER BY u.username");
$stmt->execute([$classId]);
$available = $stmt->fetchAll();

// Tantárgy – tanár hozzárendelések
$stmt = $pdo->prepare('SELECT th.id, s.name AS subject, u.username AS teacher
                       FROM teaching th
                       JOIN subjects s ON s.id = th.subject_id
                       JOIN users u ON u.id = th.teacher_id
                       WHERE th.class_id = ? ORDER BY s.name');
$stmt->execute([$classId]);
$teaching = $stmt->fetchAll();

$subjects = $pdo->query('SELECT id, name FROM subjects ORDER BY name')->fetchAll();
$teachers = $pdo->query("SELECT id, username FROM users WHERE role = 'tanar' ORDER BY username")->fetchAll();

$pageTitle = 'Osztály: ' . $class['name'];
$active = 'classes';
include __DIR__ . '/../includes/header.php';
?>

<p><a href="<?= BASE_URL ?>/pages/classes.php">&larr; Vissza az osztályokhoz</a></p>
<p class="muted">Osztályfőnök: <strong><?= $class['homeroom'] ? e($class['homeroom']) : 'nincs megadva' ?></strong></p>

<div class="two-col">
    <section class="card">
        <h2>Tanulók (<?= count($students) ?>)</h2>

        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_student">
            <select name="student_id" required>
                <option value="">Tanuló kiválasztása...</option>
                <?php foreach ($available as $a): ?>
                    <option value="<?= (int)$a['id'] ?>">
                        <?= e($a['username']) ?><?= $a['class_name'] ? ' (jelenleg: ' . e($a['class_name']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Hozzáadás</button>
        </form>

        <?php if (!$students): ?>
            <p class="muted">Még nincs tanuló az osztályban.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($students as $st): ?>
                    <li>
                        <strong><?= e($st['username']) ?></strong>
                        <form method="post" class="inline" data-confirm="Kiveszed a tanulót az osztályból?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove_student">
                            <input type="hidden" name="student_id" value="<?= (int)$st['id'] ?>">
                            <button type="submit" class="btn btn-small btn-danger">Kivétel</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="muted small">Új tanulói fiókot a Felhasználók oldalon lehet létrehozni.</p>
    </section>

    <section class="card">
        <h2>Tantárgyak és tanárok</h2>

        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_teaching">
            <select name="subject_id" required>
                <option value="">Tantárgy...</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="teacher_id" required>
                <option value="">Tanár...</option>
                <?php foreach ($teachers as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e($t['username']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Kiadás</button>
        </form>

        <?php if (!$teaching): ?>
            <p class="muted">Ennek az osztálynak még nincs tantárgya.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($teaching as $th): ?>
                    <li>
                        <div>
                            <strong><?= e($th['subject']) ?></strong><br>
                            <span class="muted small">Tanár: <?= e($th['teacher']) ?></span>
                        </div>
                        <form method="post" class="inline" data-confirm="Törlöd ezt a hozzárendelést?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove_teaching">
                            <input type="hidden" name="teaching_id" value="<?= (int)$th['id'] ?>">
                            <button type="submit" class="btn btn-small btn-danger">Törlés</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="muted small">Ha egy tantárgyat másik tanárnak adsz ki ugyanennél az osztálynál, a tanár lecserélődik.</p>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
