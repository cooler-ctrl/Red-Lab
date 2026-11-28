<?php
/**
 * RedLab - Logout
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';

logoutUser();
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
