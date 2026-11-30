<?php
/**
 * Landing Component: LearningPathSection
 * Populates module availability from the current Academy and Mission catalogs.
 */

$academyCourses = function_exists('redlabAcademyCatalog') ? redlabAcademyCatalog() : [];
$missionsList = function_exists('redlabMissionCatalog') ? redlabMissionCatalog() : [];

$netLessons = isset($academyCourses['network-security-fundamentals']['lessons'])
    ? count($academyCourses['network-security-fundamentals']['lessons'])
    : 0;
$secLessons = isset($academyCourses['cybersecurity-fundamentals']['lessons'])
    ? count($academyCourses['cybersecurity-fundamentals']['lessons'])
    : 0;
$missionCount = count($missionsList);

$learningStages = [
    [
        'step' => '01',
        'title' => 'Networking Fundamentals',
        'desc' => 'Learn zones, segmentation, and network traffic visibility through guided introductory lessons.',
        'status' => $netLessons > 0 ? 'Available · ' . $netLessons . ' lessons' : 'Planned',
        'statusClass' => $netLessons > 0 ? 'is-available' : '',
        'href' => BASE_URL . '/pages/academy.php?course=network-security-fundamentals',
        'cta' => 'Open course',
    ],
    [
        'step' => '02',
        'title' => 'Network Configuration',
        'desc' => 'Place routers, switches, servers, and endpoints and define IP addressing inside the topology editor.',
        'status' => 'Available',
        'statusClass' => 'is-available',
        'href' => BASE_URL . '/pages/editor.php?mode=design',
        'cta' => 'Open editor',
    ],
    [
        'step' => '03',
        'title' => 'Cybersecurity Fundamentals',
        'desc' => 'Master confidentiality, integrity, availability, least privilege, and complete the self-assessment quiz.',
        'status' => $secLessons > 0 ? 'Available · ' . $secLessons . ' lessons' : 'Planned',
        'statusClass' => $secLessons > 0 ? 'is-available' : '',
        'href' => BASE_URL . '/pages/academy.php?course=cybersecurity-fundamentals',
        'cta' => 'Open course',
    ],
    [
        'step' => '04',
        'title' => 'Attack Simulation',
        'desc' => 'Explore attack vectors and trace simulated offensive paths across your virtual topology.',
        'status' => 'Interactive Preview',
        'statusClass' => 'is-preview',
        'href' => BASE_URL . '/pages/editor.php?mode=attack',
        'cta' => 'Preview Attack Mode',
    ],
    [
        'step' => '05',
        'title' => 'Defensive Security',
        'desc' => 'Configure firewall, IDS, IPS, ACL, and encryption policies to observe how defenses block threats.',
        'status' => 'Interactive Preview',
        'statusClass' => 'is-preview',
        'href' => BASE_URL . '/pages/editor.php?mode=defend',
        'cta' => 'Preview Defend Mode',
    ],
    [
        'step' => '06',
        'title' => 'Advanced Practical Challenges',
        'desc' => 'Investigate fictional cloud, network, and detection evidence across guided challenge scenarios.',
        'status' => $missionCount > 0 ? 'Available · ' . $missionCount . ' missions' : 'Planned',
        'statusClass' => $missionCount > 0 ? 'is-available' : '',
        'href' => BASE_URL . '/pages/mission.php',
        'cta' => 'Open Missions',
    ],
];
?>
<section class="rl-section rl-section-bordered" id="learning-path">
    <div class="rl-container">
        <div class="rl-section-head rl-reveal">
            <div class="rl-eyebrow">
                <span class="rl-eyebrow-dot" aria-hidden="true"></span>
                <span>CURRICULUM PROGRESSION</span>
            </div>
            <h2>Start with the Fundamentals. Build Toward Advanced Skills.</h2>
            <p>Progress step by step from core networking concepts to scenario analysis, with new modules integrated as the lab expands.</p>
        </div>

        <div class="rl-path-grid">
            <?php foreach ($learningStages as $stage): ?>
                <a href="<?= htmlspecialchars($stage['href']) ?>" class="rl-path-card rl-reveal">
                    <div class="rl-path-top">
                        <span class="rl-path-step"><?= htmlspecialchars($stage['step']) ?></span>
                        <span class="rl-path-status <?= htmlspecialchars($stage['statusClass']) ?>">
                            <?= htmlspecialchars($stage['status']) ?>
                        </span>
                    </div>
                    <h3><?= htmlspecialchars($stage['title']) ?></h3>
                    <p><?= htmlspecialchars($stage['desc']) ?></p>
                    <span class="rl-path-footer">
                        <span><?= htmlspecialchars($stage['cta']) ?></span>
                        <?= redlabLucideIcon('arrow-right', 13) ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
