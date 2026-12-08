<?php
// Használat: az oldal beállítja a $pageTitle és $active változókat, majd betölti ezt a fájlt.
$pageTitle = $pageTitle ?? 'SchoolHub';
$active = $active ?? '';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> – SchoolHub</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Menü">☰</button>
            <span class="logo-small">School<span>Hub</span></span>
        </div>

        <main class="content">
            <h1 class="page-title"><?= e($pageTitle) ?></h1>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
