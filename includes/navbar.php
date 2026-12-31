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
        <a href="<?= BASE_URL ?>/" class="sidebar-brand" aria-label="RedLab, faqja kryesore">
            <span class="logo-icon"><i class="fas fa-flask" aria-hidden="true"></i></span>
            <span class="logo-text"><?= APP_NAME ?></span>
        </a>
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
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <li><a class="nav-link <?= $currentPage === 'admin' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin.php"><i class="fas fa-user-cog"></i><span>Administrimi</span></a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="sidebar-user">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <span
                    class="user-name" data-no-translate><?= htmlspecialchars($user['full_name'] ?: ($user['username'] ?? 'User')) ?></span>
                <span class="user-role"><?= htmlspecialchars(ucfirst($user['role'] ?? 'user')) ?></span>
            </div>
        </div>
        <form method="post" action="<?= BASE_URL ?>/auth/logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
            <button type="submit" class="logout-btn" title="Dil" aria-label="Dil"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</aside>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
