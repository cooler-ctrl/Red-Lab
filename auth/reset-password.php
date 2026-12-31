<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/password-recovery.php';

startSession();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    unset($_SESSION['pending_reset_token']);
    if (is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token)) {
        $_SESSION['pending_reset_token'] = $token;
    }
    header('Location: ' . BASE_URL . '/auth/reset-password.php', true, 303);
    exit;
}

$token = $_SESSION['pending_reset_token'] ?? '';
$error = '';
if ($token !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $password = redlabFormInput('password');
    if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Përdor një fjalëkalim prej 10 deri në 72 bajte.';
    } elseif ($password !== redlabFormInput('confirm_password')) {
        $error = 'Fjalëkalimet nuk përputhen.';
    } elseif (redlabConsumeResetToken(getDBConnection(), $token, $password)) {
        $_SESSION = ['password_reset_done' => true];
        session_regenerate_id(true);
        header('Location: ' . BASE_URL . '/auth/login.php', true, 303);
        exit;
    } else {
        unset($_SESSION['pending_reset_token']);
        $token = '';
    }
}

$pageTitle = 'Cakto fjalëkalimin e ri';
require __DIR__ . '/../includes/public-page-start.php';
?>
<section class="auth-card">
    <?php if (!$token): ?>
        <p role="status">Lidhja nuk është e vlefshme ose ka skaduar.</p>
        <a href="<?= BASE_URL ?>/auth/forgot-password.php">Kërko një lidhje të re</a>
    <?php else: ?>
        <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
            <div class="form-group">
                <label for="password">Fjalëkalimi i ri</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmo fjalëkalimin</label>
                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="10" maxlength="72" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Ruaj fjalëkalimin</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/public-page-end.php'; ?>
