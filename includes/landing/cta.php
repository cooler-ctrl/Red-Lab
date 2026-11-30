<?php
/**
 * Landing Component: CallToActionSection
 */
?>
<section class="rl-cta-section">
    <div class="rl-container">
        <div class="rl-cta-box rl-reveal">
            <div class="rl-cta-glow" aria-hidden="true">
                <span></span>
                <span></span>
            </div>
            <div class="rl-cta-content">
                <h2>Your Next Skill Starts in the Lab.</h2>
                <p>Practice, experiment, and develop your cybersecurity skills in a virtual environment designed for learning.</p>
                <div class="rl-cta-actions">
                    <a href="<?= BASE_URL ?>/auth/register.php" class="rl-btn rl-btn-primary">
                        <span>Get Started</span>
                        <?= redlabLucideIcon('arrow-right', 16) ?>
                    </a>
                    <a href="<?= BASE_URL ?>/pages/editor.php" class="rl-cta-link">
                        <span>Explore Labs</span>
                        <?= redlabLucideIcon('arrow-up-right', 15) ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
