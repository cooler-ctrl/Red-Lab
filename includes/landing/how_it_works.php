<?php
/**
 * Landing Component: HowItWorksSection
 */

$steps = [
    [
        'num' => '01',
        'title' => 'Build Your Lab',
        'desc' => 'Create a virtual network and configure the devices and connections you need.',
    ],
    [
        'num' => '02',
        'title' => 'Run Experiments',
        'desc' => 'Explore realistic attack scenarios, investigate weaknesses, and test your understanding.',
    ],
    [
        'num' => '03',
        'title' => 'Strengthen Your Defenses',
        'desc' => 'Apply security controls, analyze the results, and learn how to improve the environment.',
    ],
];
?>
<section class="rl-section rl-section-bordered" id="how-it-works">
    <div class="rl-container">
        <div class="rl-section-head rl-reveal">
            <div class="rl-eyebrow">
                <span class="rl-eyebrow-dot" aria-hidden="true"></span>
                <span>WORKFLOW</span>
            </div>
            <h2>How It Works</h2>
            <p>Follow a structured loop from building network infrastructure to testing exposures and reinforcing defenses.</p>
        </div>

        <div class="rl-steps-grid">
            <?php foreach ($steps as $step): ?>
                <article class="rl-step-card rl-reveal">
                    <div class="rl-step-num"><?= htmlspecialchars($step['num']) ?></div>
                    <h3><?= htmlspecialchars($step['num']) ?> — <?= htmlspecialchars($step['title']) ?></h3>
                    <p><?= htmlspecialchars($step['desc']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="rl-lab-note rl-reveal" role="note">
            <?= redlabLucideIcon('lock', 16) ?>
            <span>Controlled virtual learning environment — RedLab runs isolated educational simulations and never provides access to real-world targets.</span>
        </div>
    </div>
</section>
