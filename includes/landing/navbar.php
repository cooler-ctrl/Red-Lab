<?php
/**
 * Landing Component: Navbar
 */

$navItems = [
    ['id' => 'home', 'label' => 'Home'],
    ['id' => 'platform', 'label' => 'Platform'],
    ['id' => 'labs', 'label' => 'Labs'],
    ['id' => 'challenges', 'label' => 'Challenges'],
    ['id' => 'how-it-works', 'label' => 'How It Works'],
    ['id' => 'about', 'label' => 'About'],
];
?>
<header class="rl-navbar" id="rlNavbar">
    <div class="rl-container rl-navbar-inner">
        <a href="#home" class="rl-brand" aria-label="<?= APP_NAME ?> home">
            <span class="rl-brand-mark">
                <img src="<?= APP_ICON ?>" alt="<?= APP_NAME ?> logo" width="26" height="26">
            </span>
            <span><?= APP_NAME ?></span>
        </a>

        <nav aria-label="Primary navigation">
            <ul class="rl-nav-links">
                <?php foreach ($navItems as $item): ?>
                    <li>
                        <a href="#<?= $item['id'] ?>" class="rl-nav-link<?= $item['id'] === 'home' ? ' is-active' : '' ?>">
                            <?= htmlspecialchars($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="rl-nav-actions">
            <button type="button" class="theme-toggle" data-icon-style="lucide" aria-label="Switch to light theme" title="Switch to light theme">
                <?= redlabLucideIcon('sun', 16) ?>
            </button>
            <a href="<?= BASE_URL ?>/auth/login.php" class="rl-btn rl-btn-sm rl-btn-ghost">Sign In</a>
            <a href="<?= BASE_URL ?>/auth/register.php" class="rl-btn rl-btn-sm rl-btn-primary">Get Started</a>
            <button type="button" class="rl-menu-btn" id="rlMenuBtn" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="rlMobileMenu">
                <?= redlabLucideIcon('menu', 18) ?>
            </button>
        </div>
    </div>
</header>

<div class="rl-mobile-menu" id="rlMobileMenu" aria-hidden="true">
    <ul class="rl-mobile-links">
        <?php foreach ($navItems as $item): ?>
            <li><a href="#<?= $item['id'] ?>"><?= htmlspecialchars($item['label']) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="rl-mobile-ctas">
        <a href="<?= BASE_URL ?>/auth/login.php" class="rl-btn rl-btn-secondary">Sign In</a>
        <a href="<?= BASE_URL ?>/auth/register.php" class="rl-btn rl-btn-primary">Get Started</a>
    </div>
</div>
