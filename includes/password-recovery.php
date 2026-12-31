<?php

require_once __DIR__ . '/public-forms.php';

function redlabRecoveryMailConfig(): ?array
{
    $origin = rtrim((string) getenv('REDLAB_PUBLIC_ORIGIN'), '/');
    $from = (string) getenv('REDLAB_MAIL_FROM');
    $parts = parse_url($origin);
    if (!filter_var($origin, FILTER_VALIDATE_URL) || !$parts || !filter_var($from, FILTER_VALIDATE_EMAIL)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['path'])
        || isset($parts['query']) || isset($parts['fragment'])
        || !(($parts['scheme'] ?? '') === 'https'
            || (($parts['scheme'] ?? '') === 'http' && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1'], true)))) {
        return null;
    }
    return [$origin, $from];
}

function redlabConsumeResetToken(PDO $pdo, string $token, string $password): bool
{
    if (!preg_match('/^[0-9a-f]{64}$/D', $token)) {
        return false;
    }
    $tokenHash = hash('sha256', $token);
    $lookup = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash=? AND expires_at>UTC_TIMESTAMP()');
    $lookup->execute([$tokenHash]);
    $uid = $lookup->fetchColumn();
    if (!$uid) {
        return false;
    }
    $newPassword = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id FROM users WHERE id=? AND is_active=1 FOR UPDATE');
        $lock->execute([$uid]);
        $claim = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=? AND token_hash=? AND expires_at>UTC_TIMESTAMP()');
        $claim->execute([$uid, $tokenHash]);
        if (!$lock->fetchColumn() || $claim->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$newPassword, $uid]);
        $pdo->prepare('DELETE FROM recovery_requests WHERE email=(SELECT email FROM users WHERE id=?)')->execute([$uid]);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
