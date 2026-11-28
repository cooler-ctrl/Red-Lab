<?php
/**
 * RedLab - Sidebar Navigation
 * Navigimi anësor për faqet kryesore
 */

$user = getCurrentUser();
?>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="fas fa-flask"></i>
        </div>
        <span class="logo-text"><?= APP_NAME ?></span>
        <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="sidebar-nav">
        <ul>
            <?php foreach (NAV_ITEMS as $key => $item): ?>
                <li>
                    <a href="<?= $item['url'] ?>"
                       class="nav-link <?= $currentPage === $key ? 'active' : '' ?>"
                       title="<?= $item['title'] ?>">
                        <i class="<?= $item['icon'] ?>"></i>
                        <span><?= $item['title'] ?></span>
                        <?php if ($key === 'editor'): ?>
                            <span class="nav-badge badge-cyan">LAB</span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- User Section -->
    <div class="sidebar-user">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <span class="user-name"><?= htmlspecialchars($user['full_name'] ?? $user['username'] ?? 'User') ?></span>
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
