<?php
/**
 * Landing Component: Footer
 */
?>
<footer class="rl-footer" id="about">
    <div class="rl-container">
        <div class="rl-footer-grid">
            <div class="rl-footer-brand">
                <a href="#home" class="rl-brand" aria-label="<?= APP_NAME ?> top">
                    <span class="rl-brand-mark">
                        <img src="<?= APP_ICON ?>" alt="<?= APP_NAME ?> logo" width="26" height="26" loading="lazy">
                    </span>
                    <span><?= APP_NAME ?></span>
                </a>
                <p>A virtual environment for learning networking and cybersecurity through practice.</p>
            </div>

            <div class="rl-footer-col">
                <h4>Platform</h4>
                <ul>
                    <li><a href="#platform">Platform</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/editor.php">Labs</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/mission.php">Challenges</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/academy.php">Learning Paths</a></li>
                </ul>
            </div>

            <div class="rl-footer-col">
                <h4>Resources</h4>
                <ul>
                    <li><a href="#how-it-works">Documentation &amp; Guide</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/academy_quiz.php">Security Quiz</a></li>
                    <li><a href="https://github.com/cooler-ctrl/Red-Lab/tree/redlab-php-main" target="_blank" rel="noopener noreferrer">GitHub</a></li>
                </ul>
            </div>

            <div class="rl-footer-col">
                <h4>Account</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>/auth/login.php">Sign In</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/register.php">Get Started</a></li>
                </ul>
            </div>
        </div>

        <div class="rl-footer-bottom">
            <span>© <?= date('Y') ?> <?= APP_NAME ?>. Controlled virtual network &amp; cybersecurity lab.</span>
            <span>All scenarios use simulated environments for educational use.</span>
        </div>
    </div>
</footer>
