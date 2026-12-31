<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/password-recovery.php';

$config = redlabRecoveryMailConfig();
if (!$config) {
    fwrite(STDERR, "Configure REDLAB_PUBLIC_ORIGIN, REDLAB_MAIL_FROM and the PHP mail transport.\n");
    exit(1);
}
[$origin, $from] = $config;
$pdo = getDBConnection();
if (!(int) $pdo->query("SELECT GET_LOCK('redlab_recovery_mail', 0)")->fetchColumn()) {
    exit;
}

$failed = 0;
try {
    $pdo->exec('DELETE FROM recovery_requests WHERE requested_at < NOW() - INTERVAL 30 MINUTE');
    $pdo->exec('DELETE FROM password_reset_tokens WHERE expires_at <= UTC_TIMESTAMP()');
    $requests = $pdo->query('SELECT id,email,language FROM recovery_requests ORDER BY id LIMIT 50')->fetchAll();
    $claim = $pdo->prepare('DELETE FROM recovery_requests WHERE id=?');
    $find = $pdo->prepare('SELECT id,email FROM users WHERE email=? AND is_active=1 FOR UPDATE');
    $issue = $pdo->prepare('INSERT INTO password_reset_tokens (user_id,token_hash,expires_at)
        VALUES (?,?,UTC_TIMESTAMP() + INTERVAL 30 MINUTE)
        ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash), expires_at=VALUES(expires_at)');
    $cleanup = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=? AND token_hash=?');
    foreach ($requests as $request) {
        // Lock the account before the queue row to match token consumption.
        $pdo->beginTransaction();
        try {
            $find->execute([$request['email']]);
            $user = $find->fetch();
            $claim->execute([$request['id']]);
            $token = null;
            if ($claim->rowCount() === 1 && $user && filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
                $token = bin2hex(random_bytes(32));
                $hash = hash('sha256', $token);
                $issue->execute([$user['id'], $hash]);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        if (!$token) {
            continue;
        }
        $link = $origin . BASE_URL . '/auth/reset-password.php?token=' . $token;
        $english = $request['language'] === 'en';
        $subject = $english ? 'Reset your RedLab password' : 'Rikthimi i fjalëkalimit të RedLab';
        $body = $english ? "Use this single-use link within 30 minutes.\n\n"
            : "Përdore këtë lidhje njëpërdorimëshe brenda 30 minutave.\n\n";
        $headers = ['From' => $from, 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8'];
        if (!mail($user['email'], '=?UTF-8?B?' . base64_encode($subject) . '?=', $body . $link . "\n", $headers)) {
            $cleanup->execute([$user['id'], $hash]);
            $failed++;
        }
    }
} finally {
    $pdo->query("SELECT RELEASE_LOCK('redlab_recovery_mail')");
}
if ($failed) {
    fwrite(STDERR, "Recovery emails rejected by the PHP mail transport: $failed\n");
    exit(1);
}
