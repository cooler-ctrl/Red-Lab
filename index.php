<?php
/**
 * RedLab - Public Landing Page
 * Assembled from modular components under includes/landing/.
 * Intentionally independent of authentication and database connections.
 */

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/learning.php';
require_once __DIR__ . '/includes/landing/icons.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> — <?= APP_TAGLINE ?></title>
    <meta name="description" content="Master networking and cybersecurity through interactive virtual labs. Simulate attacks, configure defenses, and build practical skills in a safe environment.">
    <link rel="icon" type="image/png" href="<?= APP_ICON ?>">
    <script src="<?= BASE_URL ?>/assets/js/theme.js?v=<?= filemtime(ROOT_PATH . '/assets/js/theme.js') ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/landing.css?v=<?= filemtime(ROOT_PATH . '/assets/css/landing.css') ?>">
</head>
<body class="landing-body">

    <?php require __DIR__ . '/includes/landing/navbar.php'; ?>

    <main>
        <?php require __DIR__ . '/includes/landing/hero.php'; ?>
        <?php require __DIR__ . '/includes/landing/features.php'; ?>
        <?php require __DIR__ . '/includes/landing/how_it_works.php'; ?>
        <?php require __DIR__ . '/includes/landing/platform_preview.php'; ?>
        <?php require __DIR__ . '/includes/landing/attack_defense.php'; ?>
        <?php require __DIR__ . '/includes/landing/learning_path.php'; ?>
        <?php require __DIR__ . '/includes/landing/cta.php'; ?>
    </main>

    <?php require __DIR__ . '/includes/landing/footer.php'; ?>

    <script src="<?= BASE_URL ?>/assets/js/landing.js?v=<?= filemtime(ROOT_PATH . '/assets/js/landing.js') ?>"></script>
</body>
</html>
