<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/public-forms.php';

startSession();
header('Cache-Control: no-store');
$error = '';
$sent = !empty($_SESSION['support_message_sent']);
unset($_SESSION['support_message_sent']);
$user = getCurrentUser();
$email = $user['email'] ?? '';
$subject = $body = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $email = trim(redlabFormInput('email'));
    $subject = trim(redlabFormInput('subject'));
    $body = trim(redlabFormInput('message'));
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !mb_check_encoding($subject, 'UTF-8') || !mb_check_encoding($body, 'UTF-8')
        || $subject === '' || mb_strlen($subject, 'UTF-8') > 120
        || $body === '' || mb_strlen($body, 'UTF-8') > 3000) {
        $error = 'Kontrollo emailin, subjektin dhe mesazhin.';
    } elseif (!redlabPublicFormAllowed(getDBConnection(), 'support', $_SERVER['REMOTE_ADDR'] ?? 'unknown', 5)) {
        http_response_code(429);
        $error = 'Ke dërguar shumë mesazhe. Provo përsëri më vonë.';
    } else {
        getDBConnection()->prepare('INSERT INTO support_messages (email,subject,body) VALUES (?,?,?)')
            ->execute([$email, $subject, $body]);
        $_SESSION['support_message_sent'] = true;
        header('Location: ' . BASE_URL . '/pages/contact.php', true, 303);
        exit;
    }
}
$pageTitle = 'Kontakt';
require __DIR__ . '/../includes/public-page-start.php';
?>
<section class="auth-card">
    <p class="public-page-intro">Na shkruaj nëse ke pyetje ose has një problem. Mos përfshi fjalëkalime në mesazh.</p>
    <?php if ($sent): ?><p class="alert alert-success" role="status">Mesazhi u dërgua te mbështetja.</p><?php endif; ?>
    <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" maxlength="100" value="<?= htmlspecialchars($email) ?>" required>
        </div>
        <div class="form-group">
            <label for="subject">Subjekti</label>
            <input id="subject" name="subject" maxlength="120" value="<?= htmlspecialchars($subject) ?>" required>
        </div>
        <div class="form-group">
            <label for="message">Mesazhi</label>
            <textarea id="message" name="message" rows="6" maxlength="3000" required><?= htmlspecialchars($body) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Dërgo mesazhin</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/public-page-end.php'; ?>
