<?php
/**
 * RedLab - Page Header
 * Included at the top of authenticated pages
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

startSession();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= APP_ICON ?>">

    <!-- Apply the saved appearance before the page styles load. -->
    <script src="<?= BASE_URL ?>/assets/js/theme.js?v=<?= filemtime(ROOT_PATH . '/assets/js/theme.js') ?>"></script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- RedLab CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
</head>

<body class="<?= isLoggedIn() ? 'has-sidebar' : '' ?>">