<?php
require_once __DIR__ . '/../config/database.php';
require_role('diak');
$uid = $_SESSION['user_id'];

// Az osztályom tantárgyai (az űrlap legördülő listájához és az ellenőrzéshez)
$stmt = $pdo->prepare('SELECT DISTINCT s.id, s.name
                       FROM subjects s
                       JOIN teaching th ON th.subject_id = s.id
                       JOIN users u ON u.class_id = th.class_id
                       WHERE u.id = ? ORDER BY s.name');
$stmt->execute([$uid]);
$subjects = $stmt->fetchAll();
$subjectIds = array_map('intval', array_column($subjects, 'id'));

$errors = [];
$form = ['id' => 0, 'title' => '', 'description' => '', 'deadline' => '', 'subject_id' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $form = [
            'id'          => $id,
            'title'       => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'deadline'    => trim($_POST['deadline'] ?? ''),
            'subject_id'  => (int)($_POST['subject_id'] ?? 0),
        ];

        // Szerveroldali ellenőrzés
        if ($form['title'] === '') {
            $errors[] = 'A feladat címe kötelező.';
        } elseif (mb_strlen($form['title']) > 100) {
            $errors[] = 'A cím legfeljebb 100 karakter lehet.';
        }
        if (mb_strlen($form['description']) > 1000) {
            $errors[] = 'A leírás legfeljebb 1000 karakter lehet.';
        }
        if (!valid_date($form['deadline'])) {
            $errors[] = 'Adj meg érvényes határidőt.';
        }
        if (!in_array($form['subject_id'], $subjectIds, true)) {
            $errors[] = 'Válassz tantárgyat a listából.';
        }

        if (!$errors) {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE tasks SET title = ?, description = ?, deadline = ?, subject_id = ?
                                       WHERE id = ? AND user_id = ?');
                $stmt->execute([$form['title'], $form['description'], $form['deadline'], $form['subject_id'], $id, $uid]);
                flash('A feladat módosítva.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO tasks (title, description, deadline, subject_id, user_id)
                                       VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$form['title'], $form['description'], $form['deadline'], $form['subject_id'], $uid]);
                flash('Új feladat létrehozva.');
            }
            redirect('/pages/tasks.php');
        }
    } elseif ($action === 'toggle') {
        $stmt = $pdo->prepare("UPDATE tasks SET status = IF(status = 'kesz', 'folyamatban', 'kesz')
                               WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $uid]);
        redirect('/pages/tasks.php');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $uid]);
        flash('A feladat törölve.');
        redirect('/pages/tasks.php');
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id, title, description, deadline, subject_id FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([(int)$_GET['edit'], $uid]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    }
}

// Szűrés állapot szerint
$filter = $_GET['status'] ?? 'mind';
if (!in_array($filter, ['mind', 'folyamatban', 'kesz'], true)) {
    $filter = 'mind';
}

$sql = 'SELECT t.id, t.title, t.description, t.deadline, t.status, s.name AS subject
        FROM tasks t JOIN subjects s ON s.id = t.subject_id
        WHERE t.user_id = ?';
$params = [$uid];
if ($filter !== 'mind') {
    $sql .= ' AND t.status = ?';
    $params[] = $filter;
}
$sql .= " ORDER BY (t.status = 'kesz'), t.deadline ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$today = date('Y-m-d');
$pageTitle = 'Feladatok';
$active = 'tasks';
include __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h2><?= $form['id'] ? 'Feladat szerkesztése' : 'Új feladat' ?></h2>

    <?php if (!$subjects): ?>
        <p class="muted">Feladat felvételéhez az adminnak előbb be kell állítania az osztályodat és a tantárgyaidat.</p>
    <?php else: ?>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <div class="form-row">
                <div>
                    <label for="title">Cím</label>
                    <input type="text" id="title" name="title" maxlength="100" value="<?= e($form['title']) ?>" required>
                </div>
                <div>
                    <label for="subject_id">Tantárgy</label>
                    <select id="subject_id" name="subject_id" required>
                        <option value="">Válassz...</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= (int)$form['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                <?= e($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="deadline">Határidő</label>
                    <input type="date" id="deadline" name="deadline" value="<?= e($form['deadline']) ?>" required>
                </div>
            </div>

            <label for="description">Leírás (nem kötelező)</label>
            <textarea id="description" name="description" rows="3" maxlength="1000"><?= e($form['description']) ?></textarea>

            <button type="submit" class="btn"><?= $form['id'] ? 'Mentés' : 'Feladat létrehozása' ?></button>
            <?php if ($form['id']): ?>
                <a href="<?= BASE_URL ?>/pages/tasks.php" class="btn btn-light">Mégse</a>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head">
        <h2>Feladataim</h2>
        <div class="filters">
            <a href="?status=mind" class="<?= $filter === 'mind' ? 'active' : '' ?>">Mind</a>
            <a href="?status=folyamatban" class="<?= $filter === 'folyamatban' ? 'active' : '' ?>">Folyamatban</a>
            <a href="?status=kesz" class="<?= $filter === 'kesz' ? 'active' : '' ?>">Kész</a>
        </div>
    </div>

    <?php if (!$tasks): ?>
        <p class="muted">Nincs megjeleníthető feladat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Feladat</th><th>Tantárgy</th><th>Határidő</th><th>Állapot</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($tasks as $t): ?>
                    <?php $overdue = $t['status'] !== 'kesz' && $t['deadline'] < $today; ?>
                    <tr class="<?= $t['status'] === 'kesz' ? 'done' : '' ?>">
                        <td>
                            <strong><?= e($t['title']) ?></strong>
                            <?php if ($t['description'] !== null && $t['description'] !== ''): ?>
                                <br><span class="muted small"><?= e($t['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($t['subject']) ?></td>
                        <td>
                            <?= format_date($t['deadline']) ?>
                            <?php if ($overdue): ?><br><span class="badge badge-red">Lejárt</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($t['status'] === 'kesz'): ?>
                                <span class="badge badge-green">Kész</span>
                            <?php else: ?>
                                <span class="badge badge-orange">Folyamatban</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button type="submit" class="btn btn-small">
                                    <?= $t['status'] === 'kesz' ? 'Visszanyitás' : 'Kész' ?>
                                </button>
                            </form>
                            <a href="?edit=<?= (int)$t['id'] ?>" class="btn btn-small btn-light">Szerkesztés</a>
                            <form method="post" class="inline" data-confirm="Biztosan törlöd ezt a feladatot?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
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
