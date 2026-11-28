<?php
/**
 * RedLab - Dashboard
 * Faqja kryesore pas hyrjes (e ndarë nga editori vizual)
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

// Merr statistikat nga databaza
$stats = [
    'projects' => 0,
    'devices'  => 0,
    'attacks'  => 0,
    'defenses' => 0,
];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['projects'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM devices d JOIN projects p ON d.project_id = p.id WHERE p.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['devices'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attack_logs a JOIN projects p ON a.project_id = p.id WHERE p.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['attacks'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM defense_rules d JOIN projects p ON d.project_id = p.id WHERE p.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['defenses'] = $stmt->fetchColumn();
} catch (Exception $e) {
    // Statistikat mbeten 0 nëse ka gabim
}

// Merr aktivitetin e fundit
$recentActivity = [];
try {
    $stmt = $pdo->prepare("SELECT action, details, created_at FROM activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
    $stmt->execute([$_SESSION['user_id']]);
    $recentActivity = $stmt->fetchAll();
} catch (Exception $e) {
    // Lista mbetet bosh
}

require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Main Content -->
<main class="main-content">
    <!-- Top Bar -->
    <div class="topbar">
        <div class="topbar-left">
            <h1 class="page-title">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </h1>
        </div>
        <div class="topbar-right">
            <span class="greeting">Përshëndetje, <strong><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></strong></span>
            <a href="<?= BASE_URL ?>/pages/editor.php" class="btn btn-sm btn-primary">
                <i class="fas fa-network-wired"></i> Hap Editorin
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon-cyan">
                <i class="fas fa-project-diagram"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= $stats['projects'] ?></span>
                <span class="stat-label">Projekte</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-green">
                <i class="fas fa-network-wired"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= $stats['devices'] ?></span>
                <span class="stat-label">Pajisje</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-red">
                <i class="fas fa-skull-crossbones"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= $stats['attacks'] ?></span>
                <span class="stat-label">Sulme të Simuluara</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-icon-blue">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= $stats['defenses'] ?></span>
                <span class="stat-label">Rregulla Mbrojtjeje</span>
            </div>
        </div>
    </div>

    <!-- Content Grid -->
    <div class="dashboard-grid">
        <!-- Launch Visual Editor CTA -->
        <div class="card card-cta">
            <div class="card-body">
                <div class="cta-content">
                    <div class="cta-badge">LABORATORI VIZUAL</div>
                    <div class="cta-header">
                        <div class="cta-icon">
                            <i class="fas fa-flask"></i>
                        </div>
                        <div class="cta-text">
                            <h3>Visual Network Editor</h3>
                            <p>Ndërto topologji me routerë, switch-e dhe PC, dhe kalo menjëherë mes modaliteteve <strong>Attack</strong> dhe <strong>Defend</strong> në një hapësirë pune të dedikuar.</p>
                        </div>
                    </div>

                    <div class="cta-modes">
                        <a href="<?= BASE_URL ?>/pages/editor.php?mode=design" class="mode-pill mode-pill-design">
                            <i class="fas fa-draw-polygon"></i> Design Topology
                        </a>
                        <a href="<?= BASE_URL ?>/pages/editor.php?mode=attack" class="mode-pill mode-pill-attack">
                            <i class="fas fa-skull-crossbones"></i> Attack Mode
                        </a>
                        <a href="<?= BASE_URL ?>/pages/editor.php?mode=defend" class="mode-pill mode-pill-defend">
                            <i class="fas fa-shield-alt"></i> Defend Mode
                        </a>
                    </div>

                    <a href="<?= BASE_URL ?>/pages/editor.php" class="btn btn-primary btn-cta">
                        <i class="fas fa-play"></i> Hap Editorin Vizual
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Aktiviteti i Fundit</h3>
            </div>
            <div class="card-body">
                <?php if (empty($recentActivity)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Asnjë aktivitet ende. Hap editorin për të filluar!</p>
                    </div>
                <?php else: ?>
                    <ul class="activity-list">
                        <?php foreach ($recentActivity as $activity): ?>
                            <li class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-circle"></i>
                                </div>
                                <div class="activity-content">
                                    <span class="activity-action"><?= htmlspecialchars($activity['action']) ?></span>
                                    <span class="activity-details"><?= htmlspecialchars($activity['details']) ?></span>
                                    <span class="activity-time"><?= date('d/m/Y H:i', strtotime($activity['created_at'])) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
