<?php
/**
 * RedLab - Faqja e Hyrjes (Login)
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
$success = $_GET['registered'] ?? '';
$resetDone = !empty($_SESSION['password_reset_done']);
unset($_SESSION['password_reset_done']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Plotëso të gjitha fushat.';
    } else {
        if (redlabLoginBlocked()) {
            $result = ['success' => false, 'message' => 'Shumë tentativa. Provo përsëri pas 15 minutash.'];
        } else {
            $result = loginUser($username, $password);
            if ($result['success']) redlabLoginSuccess();
            else redlabLoginFailure();
        }
        if ($result['success']) {
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Hyrja';
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> — <?= APP_NAME ?></title>
    <script src="<?= BASE_URL ?>/assets/js/theme.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
</head>
<body class="auth-page">

<div class="auth-shell">
    <div class="auth-header">
        <div class="auth-mark">
            <i class="fas fa-flask"></i>
        </div>
        <h1>Hyr në <?= APP_NAME ?></h1>
        <p class="auth-subtitle"><?= APP_TAGLINE ?></p>
    </div>

    <div class="auth-card">
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($resetDone): ?>
            <p class="alert alert-success" role="status">Fjalëkalimi u ndryshua. Hyr me fjalëkalimin e ri.</p>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Regjistrimi u krye me sukses. Hyni më poshtë.</span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
            <div class="form-group">
                <label for="username">Emri i përdoruesit ose Email</label>
                <input type="text" id="username" name="username"
                       placeholder="p.sh. admin"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Fjalëkalimi</label>
                <div class="password-input">
                    <input type="password" id="password" name="password"
                           placeholder="Shkruaj fjalëkalimin"
                           required>
                    <button type="button" class="toggle-password" onclick="togglePassword('password')" aria-label="Shfaq fjalëkalimin">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="auth-recovery-link"><a href="<?= BASE_URL ?>/auth/forgot-password.php">Ke harruar fjalëkalimin?</a></div>
            <button type="submit" class="btn btn-primary btn-block">Vazhdo</button>
        </form>
    </div>

    <div class="auth-footer">
        Nuk ke llogari? <a href="<?= BASE_URL ?>/auth/register.php">Krijo një llogari</a> <span aria-hidden="true">·</span> <a href="<?= BASE_URL ?>/pages/contact.php">Kontakt</a>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.parentElement.querySelector('.toggle-password i');
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>
