<?php
/**
 * RedLab - Dashboard
 * Main landing page after sign-in (separate from the visual editor)
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

// Fetch statistics from database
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
    // Keep zeroed stats on error
}

// Fetch recent activity
$recentActivity = [];
try {
    $stmt = $pdo->prepare("SELECT action, details, created_at FROM activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
    $stmt->execute([$_SESSION['user_id']]);
    $recentActivity = $stmt->fetchAll();
} catch (Exception $e) {
    // Leave activity empty on error
}

require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="page-title">Dashboard</h1>
        </div>
        <div class="topbar-right">
            <span class="greeting">Welcome, <strong><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></strong></span>
            <a href="<?= BASE_URL ?>/pages/editor.php" class="btn btn-sm btn-primary">
                Open Editor
            </a>
        </div>
    </div>

    <div class="dashboard-container">
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Projects</span>
                    <span class="stat-number"><?= $stats['projects'] ?></span>
                </div>
                <div class="stat-icon stat-icon-neutral">
                    <i class="fas fa-folder"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Devices</span>
                    <span class="stat-number"><?= $stats['devices'] ?></span>
                </div>
                <div class="stat-icon stat-icon-green">
                    <i class="fas fa-network-wired"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Attacks</span>
                    <span class="stat-number"><?= $stats['attacks'] ?></span>
                </div>
                <div class="stat-icon stat-icon-red">
                    <i class="fas fa-skull-crossbones"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Defenses</span>
                    <span class="stat-number"><?= $stats['defenses'] ?></span>
                </div>
                <div class="stat-icon stat-icon-blue">
                    <i class="fas fa-shield-alt"></i>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="dashboard-grid">
            <div class="card">
                <div class="card-body">
                    <div class="cta-content">
                        <div class="cta-header">
                            <div class="cta-icon">
                                <i class="fas fa-network-wired"></i>
                            </div>
                            <div class="cta-text">
                                <h3>Network Editor</h3>
                                <p>Build a topology with routers, switches, and PCs. Switch between Design, Attack, and Defend modes to inspect the network from every angle.</p>
                            </div>
                        </div>

                        <div class="cta-modes">
                            <a href="<?= BASE_URL ?>/pages/editor.php?mode=design" class="mode-pill mode-pill-design">
                                <i class="fas fa-draw-polygon"></i> Design
                            </a>
                            <a href="<?= BASE_URL ?>/pages/editor.php?mode=attack" class="mode-pill mode-pill-attack">
                                <i class="fas fa-skull-crossbones"></i> Attack Mode
                            </a>
                            <a href="<?= BASE_URL ?>/pages/editor.php?mode=defend" class="mode-pill mode-pill-defend">
                                <i class="fas fa-shield-alt"></i> Defend Mode
                            </a>
                        </div>

                        <a href="<?= BASE_URL ?>/pages/editor.php" class="btn btn-primary btn-cta">
                            Open Network Editor
                        </a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Recent Activity</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($recentActivity)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No activity yet.</p>
                        </div>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($recentActivity as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-main">
                                        <span class="activity-action"><?= htmlspecialchars($activity['action']) ?></span>
                                        <span class="activity-details"><?= htmlspecialchars($activity['details']) ?></span>
                                    </div>
                                    <span class="activity-time"><?= date('M j, H:i', strtotime($activity['created_at'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
