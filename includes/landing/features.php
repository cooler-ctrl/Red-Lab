<?php
/**
 * Landing Component: FeaturesSection
 */

$features = [
    [
        'title' => 'Network Topology',
        'icon' => 'network',
        'tone' => '',
        'desc' => 'Build and explore virtual network topologies using routers, switches, hosts, and configurable connections.',
        'href' => BASE_URL . '/pages/editor.php?mode=design',
        'cta' => 'Open topology editor',
    ],
    [
        'title' => 'Attack Simulation',
        'icon' => 'crosshair',
        'tone' => 'is-red',
        'desc' => 'Explore controlled attack scenarios, identify weaknesses, and understand how vulnerabilities can be exploited.',
        'href' => BASE_URL . '/pages/editor.php?mode=attack',
        'cta' => 'View Attack Mode',
    ],
    [
        'title' => 'Defensive Security',
        'icon' => 'shield-check',
        'tone' => 'is-blue',
        'desc' => 'Configure defensive measures, strengthen network security, and learn how to detect and mitigate threats.',
        'href' => BASE_URL . '/pages/editor.php?mode=defend',
        'cta' => 'View Defend Mode',
    ],
    [
        'title' => 'Learning Progress',
        'icon' => 'trophy',
        'tone' => '',
        'desc' => 'Track completed labs, challenge results, and learning progress as you develop your cybersecurity skills.',
        'href' => BASE_URL . '/pages/academy.php',
        'cta' => 'Explore Academy',
    ],
];
?>
<section class="rl-section rl-section-bordered" id="platform">
    <div class="rl-container">
        <div class="rl-section-head rl-reveal">
            <div class="rl-eyebrow">
                <span class="rl-eyebrow-dot" aria-hidden="true"></span>
                <span>CORE PLATFORM</span>
            </div>
            <h2>Everything You Need to Practice Cybersecurity</h2>
            <p>Move beyond theory with an interactive environment built for experimentation, learning, and practical skill development.</p>
        </div>

        <div class="rl-features-grid">
            <?php foreach ($features as $feature): ?>
                <a href="<?= htmlspecialchars($feature['href']) ?>" class="rl-feature-card rl-reveal <?= htmlspecialchars($feature['tone']) ?>">
                    <span class="rl-feature-icon">
                        <?= redlabLucideIcon($feature['icon'], 20) ?>
                    </span>
                    <h3><?= htmlspecialchars($feature['title']) ?></h3>
                    <p><?= htmlspecialchars($feature['desc']) ?></p>
                    <span class="rl-card-link">
                        <span><?= htmlspecialchars($feature['cta']) ?></span>
                        <?= redlabLucideIcon('arrow-right', 14) ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
