<?php
/**
 * Landing Component: HeroSection
 */
?>
<section class="rl-hero" id="home">
    <div class="rl-container rl-hero-grid">
        <div class="rl-hero-copy">
            <div class="rl-eyebrow">
                <span class="rl-eyebrow-dot" aria-hidden="true"></span>
                <span>HANDS-ON CYBERSECURITY PLATFORM</span>
            </div>

            <h1 class="rl-hero-title">
                Simulate. Learn. <span class="is-red">Defend.</span>
            </h1>

            <p class="rl-hero-lead">
                Master networking and cybersecurity through interactive virtual labs. Simulate attacks, configure defenses, and build practical skills in a safe environment.
            </p>

            <div class="rl-hero-actions">
                <a href="<?= BASE_URL ?>/pages/editor.php" class="rl-btn rl-btn-primary">
                    <span>Start a Lab</span>
                    <?= redlabLucideIcon('arrow-right', 16) ?>
                </a>
                <a href="#challenges" class="rl-btn rl-btn-secondary">
                    Explore Challenges
                </a>
            </div>

            <ul class="rl-hero-benefits">
                <li><?= redlabLucideIcon('check-circle-2', 15) ?><span>Virtual Network Simulations</span></li>
                <li><?= redlabLucideIcon('check-circle-2', 15) ?><span>Attack &amp; Defense Scenarios</span></li>
                <li><?= redlabLucideIcon('check-circle-2', 15) ?><span>Hands-On Learning</span></li>
            </ul>
        </div>

        <div class="rl-hero-visual">
            <div class="rl-hero-ambient" aria-hidden="true">
                <span class="rl-ambient-red"></span>
                <span class="rl-ambient-blue"></span>
            </div>
            <picture class="rl-hero-picture">
                <source srcset="<?= BASE_URL ?>/assets/img/hero-attack-defense.webp" type="image/webp">
                <img
                    src="<?= BASE_URL ?>/assets/img/Neon%20Cybersecurity%20Shield_%20Attack%20vs%20Defense.png"
                    alt="Virtual network topology showing Red Team attack simulation on the left, a central firewall shield boundary, and Blue Team defensive monitoring on the right"
                    width="1672"
                    height="941"
                    class="rl-hero-img"
                    decoding="async"
                >
            </picture>
        </div>
    </div>
</section>
