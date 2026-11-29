<?php
/**
 * RedLab - Sidebar Navigation
 * Navigimi anësor për faqet kryesore
 */

$user = getCurrentUser();
?>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="fas fa-flask"></i>
        </div>
        <span class="logo-text"><?= APP_NAME ?></span>
        <button class="sidebar-toggle" id="sidebarToggle" title="Mbyll/Hap menunë">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <?php foreach (NAV_ITEMS as $key => $item): ?>
                <li>
                    <?php $isCurrent = $currentPage === $key || ($key === 'academy' && $currentPage === 'academy_quiz'); ?>
                    <a href="<?= $item['url'] ?>" class="nav-link <?= $isCurrent ? 'active' : '' ?>"
                        title="<?= $item['title'] ?>">
                        <i class="<?= $item['icon'] ?>"></i>
                        <span><?= $item['title'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="sidebar-user">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <span
                    class="user-name"><?= htmlspecialchars($user['full_name'] ?: ($user['username'] ?? 'User')) ?></span>
                <span class="user-role"><?= htmlspecialchars(ucfirst($user['role'] ?? 'user')) ?></span>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" title="Dil">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
