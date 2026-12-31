<?php
/**
 * RedLab - Dashboard
 * Faqja kryesore pas hyrjes (e ndarë nga editori vizual)
 */

$pageTitle = 'Përmbledhje';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/header.php';

$user = getCurrentUser();
require_once __DIR__ . '/../includes/progress.php';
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

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM (
        SELECT project_id FROM attack_logs
        UNION ALL SELECT project_id FROM simulation_runs WHERE JSON_UNQUOTE(JSON_EXTRACT(result_json,'$.kind')) IN ('scenario','port_scan')
    ) a JOIN projects p ON a.project_id = p.id WHERE p.user_id = ?");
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

$progressStats=redlabAchievements($pdo,(int)$_SESSION['user_id']);
$runStmt=$pdo->prepare('SELECT r.result_json,r.created_at,p.name FROM simulation_runs r JOIN projects p ON p.id=r.project_id WHERE p.user_id=? ORDER BY r.id DESC LIMIT 8');
$runStmt->execute([$_SESSION['user_id']]);$runs=$runStmt->fetchAll();
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="main-content overview">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Menu">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="page-title">Përmbledhje</h1>
        </div>
        <div class="topbar-right">
            <span class="greeting">Përshëndetje, <strong data-no-translate><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></strong></span>
            <a href="<?= BASE_URL ?>/pages/editor.php" class="btn btn-sm btn-primary">
                Hap Editorin
            </a>
        </div>
    </div>

    <div class="dashboard-container">

            <div class="card editor-invite">
                <div class="card-body">
                    <div class="cta-content">
                        <div class="cta-header">
                            
                            <div class="cta-text">
                                <h3>Editori i rrjetit</h3>
                                <p>Ndërto një topologji me routerë, switch-e dhe kompjuterë. Kalo mes modaliteteve Design, Attack dhe Defend për ta shqyrtuar rrjetin nga këndvështrime të ndryshme.</p>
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
                            Hap editorin e rrjetit
                        </a>
                        <a href="<?= BASE_URL ?>/pages/editor.php?guide=1" class="btn btn-outline btn-cta">Provo ushtrimin e parë</a>
                    </div>
                </div>
            <div class="network-sketch" aria-hidden="true">
                    <svg viewBox="0 0 320 196" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M160 37V96H54V154 M160 96H266V154 M160 96V154"/>
                        <?php foreach(['router_home','switch8','pc','laptop','server'] as $i=>$model):
                            [$x,$y]=[[160,37],[160,96],[54,154],[160,154],[266,154]][$i]; ?>
                            <image href="<?= BASE_URL ?>/assets/img/devices/<?= $model ?>.svg" x="<?= $x-42 ?>" y="<?= $y-32 ?>" width="84" height="64"/>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </div>
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Projekte</span>
                    <span class="stat-number"><?= $stats['projects'] ?></span>
                </div>
                <div class="stat-icon stat-icon-neutral">
                    <i class="fas fa-folder"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Pajisje</span>
                    <span class="stat-number"><?= $stats['devices'] ?></span>
                </div>
                <div class="stat-icon stat-icon-green">
                    <i class="fas fa-network-wired"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Sulme</span>
                    <span class="stat-number"><?= $stats['attacks'] ?></span>
                </div>
                <div class="stat-icon stat-icon-red">
                    <i class="fas fa-skull-crossbones"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Mbrojtje</span>
                    <span class="stat-number"><?= $stats['defenses'] ?></span>
                </div>
                <div class="stat-icon stat-icon-blue">
                    <i class="fas fa-shield-alt"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <h3>Aktiviteti i Fundit</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($recentActivity)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Asnjë aktivitet ende.</p>
                        </div>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($recentActivity as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-main">
                                        <span class="activity-action"><?= htmlspecialchars($activity['action']) ?></span>
                                        <span class="activity-details"><?= htmlspecialchars($activity['details']) ?></span>
                                    </div>
                                    <span class="activity-time"><?= date('d/m H:i', strtotime($activity['created_at'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <section class="module-panel"><h3>Progresi dhe siguria</h3>
        <p><span>Niveli</span> <?= $progressStats['level'] ?> · <?= $progressStats['xp'] ?> XP</p>
        <?php foreach(['Mësime'=>$progressStats['lessons'],'Misione'=>$progressStats['missions'],'Kuize të kaluara'=>$progressStats['quizzes']] as $label=>$count): ?>
        <div class="progress-chart-row"><span><?= htmlspecialchars($label) ?></span><meter min="0" max="<?= max(1,$progressStats['lessons'],$progressStats['missions'],$progressStats['quizzes']) ?>" value="<?= $count ?>"></meter><b><?= $count ?></b></div>
        <?php endforeach; ?>
        </section>
        </div>
        <section class="module-panel latest-runs"><h3>Simulimet e fundit</h3>
        <?php if(!$runs): ?><p>Ende pa simulime të ruajtura.</p><?php endif; ?>
        <?php foreach($runs as $run): $r=json_decode($run['result_json'],true); ?><p><?= htmlspecialchars($run['name'].' · '.($r['message'] ?? $r['kind'] ?? '').' · '.$run['created_at']) ?></p><?php endforeach; ?>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/projects.php">Raportet e projekteve</a>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
