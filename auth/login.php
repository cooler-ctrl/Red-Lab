<?php
/**
 * RedLab - Faqja e Hyrjes (Login)
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';

// Nëse është i loguar, dërgo te dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
$success = $_GET['registered'] ?? '';

// Proceso formularin e login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Plotëso të gjitha fushat.';
    } else {
        $result = loginUser($username, $password);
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
                    <i class="fas fa-network-wired"></i>
                    <span>Dizajno topologji rrjeti</span>
                </div>
                <div class="feature">
                    <i class="fas fa-skull-crossbones"></i>
                    <span>Simulo sulme kibernetike</span>
                </div>
                <div class="feature">
                    <i class="fas fa-shield-alt"></i>
                    <span>Konfiguro mbrojtje</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel - Login Form -->
    <div class="auth-form-panel">
        <div class="auth-form-wrapper">
            <h2>Mirësevini</h2>
            <p class="auth-subtitle">Hyni në llogarinë tuaj për të vazhduar</p>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    Regjistrimi u krye me sukses! Hyni me kredencialet tuaja.
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Emri i përdoruesit ose Email
                    </label>
                    <input type="text" id="username" name="username"
                           placeholder="p.sh. admin"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Fjalëkalimi
                    </label>
                    <div class="password-input">
                        <input type="password" id="password" name="password"
                               placeholder="Shkruaj fjalëkalimin"
                               required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i> Hyr
                </button>
            </form>

            <div class="auth-footer">
                <p>Nuk ke llogari? <a href="<?= BASE_URL ?>/auth/register.php">Regjistrohu</a></p>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.nextElementSibling?.querySelector('i') || field.parentElement.querySelector('.toggle-password i');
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
