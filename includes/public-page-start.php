<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> · <?= APP_NAME ?></title>
    <script src="<?= BASE_URL ?>/assets/js/theme.js"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
</head>
<body class="auth-page">
<main class="auth-shell<?= !empty($widePublicPage) ? ' auth-shell-wide' : '' ?>">
    <header class="auth-header">
        <a class="public-brand-link" href="<?= BASE_URL ?>/">RedLab</a>
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
    </header>
