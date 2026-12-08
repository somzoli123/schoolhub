<?php
require_once __DIR__ . '/../config/database.php';
require_role('diak');
$uid = $_SESSION['user_id'];

// Számlálók
$stmt = $pdo->prepare("SELECT COUNT(*) AS total,
                              COALESCE(SUM(status = 'kesz'), 0) AS done,
                              COALESCE(SUM(status = 'folyamatban'), 0) AS pending
                       FROM tasks WHERE user_id = ?");
$stmt->execute([$uid]);
$stats = $stmt->fetch();

// Közelgő határidők (még nem kész, mai naptól kezdve)
$stmt = $pdo->prepare("SELECT t.id, t.title, t.deadline, s.name AS subject
                       FROM tasks t JOIN subjects s ON s.id = t.subject_id
                       WHERE t.user_id = ? AND t.status = 'folyamatban' AND t.deadline >= CURDATE()
                       ORDER BY t.deadline ASC LIMIT 5");
$stmt->execute([$uid]);
$upcoming = $stmt->fetchAll();

// Legutóbbi feladatok
$stmt = $pdo->prepare("SELECT t.id, t.title, t.status, s.name AS subject
                       FROM tasks t JOIN subjects s ON s.id = t.subject_id
                       WHERE t.user_id = ?
                       ORDER BY t.id DESC LIMIT 5");
$stmt->execute([$uid]);
$recent = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$active = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="stats">
    <div class="card stat">
        <div class="stat-number"><?= (int)$stats['total'] ?></div>
        <div class="muted">Összes feladat</div>
    </div>
    <div class="card stat">
        <div class="stat-number"><?= (int)$stats['pending'] ?></div>
        <div class="muted">Folyamatban</div>
    </div>
    <div class="card stat">
        <div class="stat-number"><?= (int)$stats['done'] ?></div>
        <div class="muted">Befejezett</div>
    </div>
</div>

<div class="two-col">
    <section class="card">
        <h2>Közelgő határidők</h2>
        <?php if (!$upcoming): ?>
            <p class="muted">Nincs közelgő határidő. Pihenhetsz egy kicsit.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($upcoming as $t): ?>
                    <li>
                        <div>
                            <strong><?= e($t['title']) ?></strong><br>
                            <span class="muted small"><?= e($t['subject']) ?></span>
                        </div>
                        <span class="badge badge-blue"><?= format_date($t['deadline']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Legutóbbi feladatok</h2>
        <?php if (!$recent): ?>
            <p class="muted">Még nincs feladatod. <a href="<?= BASE_URL ?>/pages/tasks.php">Vegyél fel egyet!</a></p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($recent as $t): ?>
                    <li>
                        <div>
                            <strong><?= e($t['title']) ?></strong><br>
                            <span class="muted small"><?= e($t['subject']) ?></span>
                        </div>
                        <?php if ($t['status'] === 'kesz'): ?>
                            <span class="badge badge-green">Kész</span>
                        <?php else: ?>
                            <span class="badge badge-orange">Folyamatban</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
