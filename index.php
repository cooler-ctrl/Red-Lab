<?php
/**
 * RedLab - Entry Point
 * Ridrejton te dashboard ose login
 */

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/auth/login.php');
}
exit;
