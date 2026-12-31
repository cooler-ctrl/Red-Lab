<?php
/**
 * RedLab - Faqja e Regjistrimit
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Plotëso të gjitha fushat e detyrueshme.';
    } elseif (strlen($username) < 3) {
        $error = 'Emri i përdoruesit duhet të ketë të paktën 3 karaktere.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresa e email-it nuk është e vlefshme.';
    } elseif (strlen($password) < 6) {
        $error = 'Fjalëkalimi duhet të ketë të paktën 6 karaktere.';
    } elseif ($password !== $confirm) {
        $error = 'Fjalëkalimet nuk përputhen.';
    } else {
        $result = registerUser($username, $email, $password, $fullName);
        if ($result['success']) {
            header('Location: ' . BASE_URL . '/auth/login.php?registered=1');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Regjistrimi';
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

    <div class="auth-shell auth-shell-wide">
        <div class="auth-header">
            <div class="auth-mark">
                <i class="fas fa-flask"></i>
            </div>
            <h1>Krijo llogarinë <?= APP_NAME ?></h1>
            <p class="auth-subtitle">Plotëso të dhënat për të filluar</p>
        </div>

        <div class="auth-card">
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
                <?php endif; ?>

            <form method="POST" action="" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Emri i përdoruesit *</label>
                        <input type="text" id="username" name="username" placeholder="p.sh. studenti1"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Emri i plotë</label>
                        <input type="text" id="full_name" name="full_name" placeholder="p.sh. Filan Fisteku"
                            value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" placeholder="email@shembull.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Fjalëkalimi *</label>
                        <div class="password-input">
                            <input type="password" id="password" name="password" placeholder="Min. 6 karaktere"
                                required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password')"
                                aria-label="Shfaq fjalëkalimin">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Konfirmo *</label>
                        <div class="password-input">
                            <input type="password" id="confirm_password" name="confirm_password"
                                placeholder="Përsërit fjalëkalimin" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')"
                                aria-label="Shfaq fjalëkalimin">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Krijo Llogari</button>
            </form>
        </div>

        <div class="auth-footer">
            Ke llogari? <a href="<?= BASE_URL ?>/auth/login.php">Hyr këtu</a>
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
