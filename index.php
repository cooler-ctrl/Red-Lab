<?php
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/auth.php';

header('Location: ' . BASE_URL . (isLoggedIn() ? '/pages/dashboard.php' : '/auth/login.php'));
exit;
