<?php
/**
 * RedLab - Funksionet e Autentikimit
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Fillo sesionin nëse nuk ka filluar
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Kontrollo nëse përdoruesi është i loguar
 */
function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id']);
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
    $_SESSION['user_id'] = $user['id'];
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

    session_unset();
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
