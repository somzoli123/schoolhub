<?php $role = $_SESSION['role'] ?? ''; ?>
<aside class="sidebar" id="sidebar">
    <div class="logo">School<span>Hub</span></div>

    <nav>
        <?php if ($role === 'diak'): ?>
            <a href="<?= BASE_URL ?>/pages/dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= BASE_URL ?>/pages/tasks.php" class="<?= $active === 'tasks' ? 'active' : '' ?>">Feladatok</a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <a href="<?= BASE_URL ?>/pages/classes.php" class="<?= $active === 'classes' ? 'active' : '' ?>">Osztályok</a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/pages/subjects.php" class="<?= $active === 'subjects' ? 'active' : '' ?>"><?= $role === 'admin' ? 'Tantárgyak' : 'Tantárgyaim' ?></a>

        <?php if ($role === 'admin'): ?>
            <a href="<?= BASE_URL ?>/pages/users.php" class="<?= $active === 'users' ? 'active' : '' ?>">Felhasználók</a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/pages/profile.php" class="<?= $active === 'profile' ? 'active' : '' ?>">Profil</a>
    </nav>

    <div class="sidebar-bottom">
        <div class="small">Bejelentkezve:<br><strong><?= e($_SESSION['username'] ?? '') ?></strong> (<?= e(role_label($role)) ?>)</div>
        <a href="<?= BASE_URL ?>/logout.php" class="logout">Kijelentkezés</a>
    </div>
</aside>
