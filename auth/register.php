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
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Validime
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
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-container">
    <!-- Left Panel - Branding -->
    <div class="auth-brand">
        <div class="brand-content">
            <div class="brand-logo">
                <i class="fas fa-flask"></i>
            </div>
            <h1><?= APP_NAME ?></h1>
            <p class="brand-tagline"><?= APP_TAGLINE ?></p>
            <div class="brand-features">
                <div class="feature">
                    <i class="fas fa-user-graduate"></i>
                    <span>Mëso rrjete kompjuterike</span>
                </div>
                <div class="feature">
                    <i class="fas fa-laptop-code"></i>
                    <span>Praktiko cybersecurity</span>
                </div>
                <div class="feature">
                    <i class="fas fa-certificate"></i>
                    <span>Zhvillo aftësitë</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel - Register Form -->
    <div class="auth-form-panel">
        <div class="auth-form-wrapper">
            <h2>Krijo Llogari</h2>
            <p class="auth-subtitle">Plotëso të dhënat për të filluar</p>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Emri i përdoruesit *
                        </label>
                        <input type="text" id="username" name="username"
                               placeholder="p.sh. studenti1"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               required>
                    </div>
                    <div class="form-group">
                        <label for="full_name">
                            <i class="fas fa-id-card"></i> Emri i plotë
                        </label>
                        <input type="text" id="full_name" name="full_name"
                               placeholder="p.sh. Filan Fisteku"
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email *
                    </label>
                    <input type="email" id="email" name="email"
                           placeholder="p.sh. email@shembull.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Fjalëkalimi *
                        </label>
                        <div class="password-input">
                            <input type="password" id="password" name="password"
                                   placeholder="Min. 6 karaktere" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Konfirmo *
                        </label>
                        <div class="password-input">
                            <input type="password" id="confirm_password" name="confirm_password"
                                   placeholder="Përsërit fjalëkalimin" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> Regjistrohu
                </button>
            </form>

            <div class="auth-footer">
                <p>Ke llogari? <a href="<?= BASE_URL ?>/auth/login.php">Hyr këtu</a></p>
            </div>
        </div>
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
