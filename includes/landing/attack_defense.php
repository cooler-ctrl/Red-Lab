<?php
/**
 * Landing Component: AttackDefenseSection
 */

$redTeamPoints = [
    'Reconnaissance and network discovery.',
    'Vulnerability identification.',
    'Controlled attack simulation.',
    'Understanding attack paths.',
];

$blueTeamPoints = [
    'Network hardening.',
    'Security control configuration.',
    'Threat detection concepts.',
    'Incident analysis and mitigation.',
];
?>
<section class="rl-section rl-section-bordered" id="challenges">
    <div class="rl-container">
        <div class="rl-section-head rl-reveal">
            <div class="rl-eyebrow">
                <span class="rl-eyebrow-dot" aria-hidden="true"></span>
                <span>DUAL PERSPECTIVE</span>
            </div>
            <h2>Attack vs. Defense</h2>
            <p>Practice both sides of cybersecurity in isolated educational labs designed for safe experimentation.</p>
        </div>

        <div class="rl-split-grid">
            <article class="rl-team-card rl-team-red rl-reveal">
                <div class="rl-team-badge">
                    <?= redlabLucideIcon('crosshair', 13) ?>
                    <span>OFFENSIVE SECURITY</span>
                </div>
                <h3>Red Team — Understand the Attack</h3>
                <ul class="rl-team-list">
                    <?php foreach ($redTeamPoints as $point): ?>
                        <li><?= redlabLucideIcon('arrow-right', 15) ?><span><?= htmlspecialchars($point) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </article>

            <div class="rl-split-divider rl-reveal" aria-hidden="true">
                <span class="rl-split-line"></span>
                <span class="rl-split-emblem"><?= redlabLucideIcon('git-branch', 18) ?></span>
                <span class="rl-split-line"></span>
            </div>

            <article class="rl-team-card rl-team-blue rl-reveal">
                <div class="rl-team-badge">
                    <?= redlabLucideIcon('shield-check', 13) ?>
                    <span>DEFENSIVE SECURITY</span>
                </div>
                <h3>Blue Team — Build the Defense</h3>
                <ul class="rl-team-list">
                    <?php foreach ($blueTeamPoints as $point): ?>
                        <li><?= redlabLucideIcon('check', 15) ?><span><?= htmlspecialchars($point) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        </div>

        <div class="rl-split-statement rl-reveal">
            <div>
                <strong>Understand how attacks work. Learn how to defend against them.</strong>
                <span>All activities are strictly intended for authorized, isolated educational labs.</span>
            </div>
            <a href="<?= BASE_URL ?>/pages/mission.php" class="rl-btn rl-btn-sm rl-btn-secondary">
                <span>View Lab Scenarios</span>
                <?= redlabLucideIcon('arrow-right', 14) ?>
            </a>
        </div>
    </div>
</section>
