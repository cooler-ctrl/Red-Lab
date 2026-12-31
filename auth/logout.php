<?php
/**
 * RedLab - Logout
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';

startSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Përdor formularin e daljes.');
}
redlabRequireCsrf($_POST['csrf_token'] ?? null);
logoutUser();
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
