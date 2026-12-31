<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/password-recovery.php';

startSession();
header('Cache-Control: no-store');
$configured = redlabRecoveryMailConfig() !== null;
$error = '';
$sent = isset($_SESSION['recovery_requested']);
unset($_SESSION['recovery_requested']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $configured) {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $email = strtolower(trim(redlabFormInput('email')));
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresa e email-it nuk është e vlefshme.';
    } else {
        $pdo = getDBConnection();
        if (redlabPublicFormAllowed($pdo, 'recovery-ip', $_SERVER['REMOTE_ADDR'] ?? 'unknown', 5)
            && redlabPublicFormAllowed($pdo, 'recovery-email', $email, 1)) {
            // Queue requests independently of whether an account exists.
            $pdo->prepare('INSERT INTO recovery_requests (email,language) VALUES (?,?)')->execute([$email, redlabLanguage()]);
        }
        $_SESSION['recovery_requested'] = true;
        header('Location: ' . BASE_URL . '/auth/forgot-password.php', true, 303);
        exit;
    }
}

$pageTitle = 'Rikthe fjalëkalimin';
require __DIR__ . '/../includes/public-page-start.php';
?>
<section class="auth-card">
    <?php if (!$configured): ?>
        <p>Rikthimi me email nuk është aktiv në këtë instalim.</p>
        <p><a href="<?= BASE_URL ?>/pages/contact.php">Kontakto mbështetjen</a></p>
    <?php elseif ($sent): ?>
        <p class="alert alert-success" role="status">Nëse emaili i përket një llogarie aktive, do të marrësh një lidhje për rikthim.</p>
    <?php else: ?>
        <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email" maxlength="100" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Dërgo lidhjen</button>
        </form>
    <?php endif; ?>
    <p class="auth-footer"><a href="<?= BASE_URL ?>/auth/login.php">Kthehu te hyrja</a></p>
</section>
<?php require __DIR__ . '/../includes/public-page-end.php'; ?>
