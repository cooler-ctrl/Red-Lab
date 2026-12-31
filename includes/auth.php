<?php
/**
 * RedLab - Funksionet e Autentikimit
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';

/**
 * Fillo sesionin nëse nuk ka filluar
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/']);
        session_start();
    }
}

/**
 * Kontrollo nëse përdoruesi është i loguar
 */
function isLoggedIn(): bool
{
    startSession();
    static $checked = null;
    if ($checked !== null) return $checked;
    if (!isset($_SESSION['user_id'])) return $checked = false;
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
        unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['username']);
        return $checked = false;
    }
    $stmt = getDBConnection()->prepare('SELECT role,password FROM users WHERE id=? AND is_active=1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !hash_equals(hash('sha256', $user['password']), $_SESSION['credential_version'] ?? '')) {
        unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['username'], $_SESSION['credential_version']);
        return $checked = false;
    }
    $_SESSION['role'] = $user['role']; $_SESSION['last_activity'] = time();
    return $checked = true;
}

/**
 * Merr të dhënat e përdoruesit aktual
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, email, full_name, role, avatar, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Login i përdoruesit
 */
function loginUser(string $username, string $password): array
{
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Emri i përdoruesit ose fjalëkalimi janë gabim.'];
    }

    // Fillo sesionin
    startSession();
    session_regenerate_id(true);
    $_SESSION['redlab_learning_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['last_activity'] = time();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['credential_version'] = hash('sha256', $user['password']);
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    // Përditëso kohën e hyrjes së fundit
    $update = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $update->execute([$user['id']]);

    // Regjistro aktivitetin
    logActivity($user['id'], 'login', 'Hyrje e suksesshme');

    return ['success' => true, 'message' => 'Hyrja u krye me sukses!'];
}

/**
 * Regjistro përdorues të ri
 */
function registerUser(string $username, string $email, string $password, string $fullName = ''): array
{
    $pdo = getDBConnection();

    // Kontrollo nëse ekziston
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Ky emër përdoruesi ose email është i zënë.'];
    }

    // Krijo përdoruesin
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $email, $hashedPassword, $fullName]);

    return ['success' => true, 'message' => 'Regjistrimi u krye me sukses! Mund të hyni tani.'];
}

/**
 * Logout
 */
function logoutUser(): void
{
    startSession();

    if (isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'logout', 'Dalja nga sistemi');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Kërko autentikim - ridrejto në login nëse nuk je i loguar
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Regjistro aktivitetin e përdoruesit
 */
function logActivity(int $userId, string $action, string $details = ''): void
{
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
    } catch (Exception $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

function redlabLoginBucket(): string { return hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown'); }
function redlabLoginBlocked(): bool
{
    $stmt=getDBConnection()->prepare('SELECT failures,window_start FROM login_rate_limits WHERE bucket=?');
    $stmt->execute([redlabLoginBucket()]);$row=$stmt->fetch();
    return $row && time()-(int)$row['window_start']<900 && (int)$row['failures']>=10;
}
function redlabLoginFailure(): void
{
    $now=time();$stmt=getDBConnection()->prepare('INSERT INTO login_rate_limits (bucket,failures,window_start) VALUES (?,1,?) ON DUPLICATE KEY UPDATE failures=IF(window_start < ?,1,failures+1), window_start=IF(window_start < ?,VALUES(window_start),window_start)');
    $stmt->execute([redlabLoginBucket(),$now,$now-900,$now-900]);
    if(random_int(1,100)===1) getDBConnection()->prepare('DELETE FROM login_rate_limits WHERE window_start < ?')->execute([$now-86400]);
}
function redlabLoginSuccess(): void
{
    getDBConnection()->prepare('DELETE FROM login_rate_limits WHERE bucket=?')->execute([redlabLoginBucket()]);
}
