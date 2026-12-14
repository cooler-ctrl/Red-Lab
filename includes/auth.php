<?php
/**
 * RedLab - Authentication Helpers
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Start the PHP session if not already active
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if a user is currently signed in
 */
function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id']);
}

/**
 * Sign in a user by username or email
 */
function loginUser(string $username, string $password): array
{
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    startSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];

    return ['success' => true, 'message' => 'Signed in successfully!'];
}

/**
 * Register a new user account
 */
function registerUser(string $username, string $email, string $password, string $fullName = ''): array
{
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'That username or email is already taken.'];
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $email, $hashedPassword, $fullName]);

    return ['success' => true, 'message' => 'Registration successful! You can now sign in.'];
}

/**
 * Sign out the current user
 */
function logoutUser(): void
{
    startSession();


    session_unset();
    session_destroy();
}

/**
 * Require authentication; redirect to login if unauthenticated
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}
