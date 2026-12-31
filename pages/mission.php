<?php
/**
 * RedLab - Mission dashboard and fictional learning scenarios
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/learning.php';

startSession();
requireLogin();

$pdo = getDBConnection();
$userId = (int) $_SESSION['user_id'];
$missions = redlabMissionCatalog();
$missionSlug = trim((string) ($_GET['mission'] ?? ''));
$selectedMission = $missions[$missionSlug] ?? null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedSlug = trim((string) ($_POST['mission_slug'] ?? ''));
    $postedMission = $missions[$postedSlug] ?? null;
    $action = (string) ($_POST['action'] ?? '');

    if (!redlabValidCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Sesioni i formularit skadoi. Rifresko faqen dhe provo përsëri.';
    } elseif (!$postedMission) {
        http_response_code(404);
        $error = 'Misioni nuk u gjet.';
    } else {
        $progress = redlabLoadMissionProgress($pdo, $userId);
        $current = $progress[$postedSlug] ?? ['status' => 'not_started', 'completed_steps' => []];

        if ($action === 'start') {
            if ($current['status'] !== 'completed') {
                redlabSaveMissionProgress($pdo, $userId, $postedSlug, 'in_progress', $current['completed_steps']);
            }
            $_SESSION['redlab_learning_flash'] = ['type' => 'success', 'message' => 'Misioni u nis. Mund të plotësosh hapat kur të jesh gati.'];
        } elseif ($action === 'save_steps') {
            $allowedSteps = array_column($postedMission['steps'], 'id');
            $submitted = $_POST['completed_steps'] ?? [];
            $submitted = is_array($submitted) ? $submitted : [];
            $submitted = array_filter($submitted, 'is_string');
            $completedSteps = array_values(array_unique(array_intersect($allowedSteps, $submitted)));
            $status = count($completedSteps) === count($allowedSteps) ? 'completed' : 'in_progress';
            redlabSaveMissionProgress($pdo, $userId, $postedSlug, $status, $completedSteps);
            $_SESSION['redlab_learning_flash'] = [
                'type' => 'success',
                'message' => $status === 'completed' ? 'Skenari u shënua i përfunduar.' : 'Përparimi i misionit u ruajt.',
            ];
        } else {
            $error = 'Veprimi nuk u njoh.';
        }

        if ($error === '') {
            header('Location: ' . BASE_URL . '/pages/mission.php?mission=' . rawurlencode($postedSlug));
            exit;
        }
    }
}

$flash = $_SESSION['redlab_learning_flash'] ?? null;
unset($_SESSION['redlab_learning_flash']);
$progressByMission = redlabLoadMissionProgress($pdo, $userId);
$pageTitle = 'Mission';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$categories = [];
foreach ($missions as $mission) {
    $categories[$mission['category_slug']] = $mission['category'];
}
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$filteredMissions = $missions;
if ($selectedCategory !== '') {
    $filteredMissions = array_filter($missions, static function ($mission) use ($selectedCategory) {
        return $mission['category_slug'] === $selectedCategory;
    });
}
?>

<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button>
            <h1 class="page-title"><?= $selectedMission ? 'Mission Details' : 'Mission' ?></h1>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_URL ?>/pages/academy.php" class="btn btn-sm btn-outline"><i class="fas fa-graduation-cap"></i> Academy</a>
        </div>
    </div>

    <div class="dashboard-container module-container">
        <?php if ($error): ?>
            <div class="alert alert-danger module-alert" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (is_array($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> module-alert" role="status"><?= htmlspecialchars($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($selectedMission): ?>
            <?php
            $missionProgress = $progressByMission[$missionSlug] ?? ['status' => 'not_started', 'completed_steps' => []];
            $allowedStepIds = array_column($selectedMission['steps'], 'id');
            $completedStepIds = array_values(array_intersect($allowedStepIds, $missionProgress['completed_steps']));
            $completedCount = count($completedStepIds);
            $totalSteps = count($selectedMission['steps']);
            $percent = $totalSteps > 0 ? (int) round(($completedCount / $totalSteps) * 100) : 0;
            $statusLabels = ['not_started' => 'Nuk ka nisur', 'in_progress' => 'Në vazhdim', 'completed' => 'Përfunduar'];
            ?>
            <a href="<?= BASE_URL ?>/pages/mission.php" class="module-back-link"><i class="fas fa-arrow-left"></i> Të gjitha misionet</a>
            <header class="module-page-heading detail-heading">
                <div>
                    <div class="module-eyebrow">MISSION · <?= htmlspecialchars(strtoupper($selectedMission['category'])) ?></div>
                    <h2><?= htmlspecialchars($selectedMission['title']) ?></h2>
                    <p><?= htmlspecialchars($selectedMission['summary']) ?></p>
                </div>
                <div class="module-heading-meta">
                    <span class="level-badge"><?= htmlspecialchars($selectedMission['difficulty']) ?></span>
                    <span class="meta-inline"><i class="far fa-clock"></i> <?= htmlspecialchars($selectedMission['duration']) ?></span>
                </div>
            </header>

            <div class="mission-simulation-note" role="note">
                <i class="fas fa-circle-info"></i>
                <span>Skenar edukativ me infrastrukturë dhe evidencë fiktive. Nuk kryhen skanime apo veprime mbi sisteme reale.</span>
            </div>

            <div class="workspace-page-actions"><a class="btn btn-outline" href="<?= BASE_URL ?>/pages/academy_quiz.php?kind=mission&amp;slug=<?= rawurlencode($missionSlug) ?>">Vlerëso njohuritë</a></div>
            <div class="module-detail-grid">
                <div class="module-detail-main">
                    <section class="module-panel">
                        <div class="module-section-heading"><span class="section-index">01</span><div><h3>Skenari</h3><p>Konteksti dhe evidenca e parapërgatitur</p></div></div>
                        <p class="body-copy"><?= htmlspecialchars($selectedMission['scenario']) ?></p>
                        <div class="table-scroll">
                            <table class="evidence-table">
                                <thead><tr><th>Aset fiktiv</th><th>Vëzhgim i simuluar</th><th>Pikë për shqyrtim</th></tr></thead>
                                <tbody>
                                    <?php foreach ($selectedMission['evidence'] as $row): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($row['asset']) ?></code></td>
                                            <td><?= htmlspecialchars($row['signal']) ?></td>
                                            <td><?= htmlspecialchars($row['review']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="module-panel">
                        <div class="module-section-heading"><span class="section-index">02</span><div><h3>Objektivat e të nxënit</h3><p>Aftësitë që ky skenar praktikson</p></div></div>
                        <ul class="objective-list">
                            <?php foreach ($selectedMission['objectives'] as $objective): ?>
                                <li><i class="fas fa-check"></i><span><?= htmlspecialchars($objective) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>

                    <section class="module-panel">
                        <div class="module-section-heading"><span class="section-index">03</span><div><h3>Hapat e misionit</h3><p>Shqyrto evidencën dhe regjistro detyrat edukative</p></div></div>
                        <?php if ($missionProgress['status'] === 'not_started'): ?>
                            <p class="body-copy">Nise misionin për të shënuar hapat e përfunduar. Përgjigjet mbështeten vetëm në skenarin fiktiv më sipër.</p>
                            <form method="post" class="module-form-action">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                                <input type="hidden" name="mission_slug" value="<?= htmlspecialchars($missionSlug) ?>">
                                <input type="hidden" name="action" value="start">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-play"></i> Nise misionin</button>
                            </form>
                        <?php else: ?>
                            <form method="post" class="mission-steps-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                                <input type="hidden" name="mission_slug" value="<?= htmlspecialchars($missionSlug) ?>">
                                <input type="hidden" name="action" value="save_steps">
                                <div class="mission-step-list">
                                    <?php foreach ($selectedMission['steps'] as $index => $step): ?>
                                        <label class="mission-step <?= in_array($step['id'], $completedStepIds, true) ? 'is-complete' : '' ?>">
                                            <input type="checkbox" name="completed_steps[]" value="<?= htmlspecialchars($step['id']) ?>" <?= in_array($step['id'], $completedStepIds, true) ? 'checked' : '' ?>>
                                            <span class="step-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                            <span class="step-copy"><strong><?= htmlspecialchars($step['title']) ?></strong><small><?= htmlspecialchars($step['detail']) ?></small></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Ruaj përparimin</button>
                            </form>
                        <?php endif; ?>
                    </section>
                </div>

                <aside class="module-detail-side">
                    <section class="module-panel progress-panel">
                        <div class="module-section-heading"><div><h3>Përparimi</h3><p>Statusi i këtij misioni</p></div><span class="status-badge status-<?= htmlspecialchars($missionProgress['status']) ?>"><?= htmlspecialchars($statusLabels[$missionProgress['status']] ?? 'Nuk ka nisur') ?></span></div>
                        <div class="progress-copy"><strong><?= $percent ?>%</strong><span><?= $completedCount ?> nga <?= $totalSteps ?> hapa</span></div>
                        <div class="progress-track" role="progressbar" aria-label="Përparimi i misionit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span style="width: <?= $percent ?>%"></span></div>
                        <div class="mission-meta-list">
                            <div><span>Kategoria</span><strong><?= htmlspecialchars($selectedMission['category']) ?></strong></div>
                            <div><span>Niveli</span><strong><?= htmlspecialchars($selectedMission['difficulty']) ?></strong></div>
                            <div><span>Kohëzgjatja</span><strong><?= htmlspecialchars($selectedMission['duration']) ?></strong></div>
                        </div>
                    </section>
                    <section class="module-panel related-panel">
                        <div class="module-section-heading"><div><h3>Vazhdo të mësosh</h3><p>Materialet e Academy lidhen me këtë temë</p></div></div>
                        <a class="text-link" href="<?= BASE_URL ?>/pages/academy.php"><span>Hap Academy</span><i class="fas fa-arrow-right"></i></a>
                    </section>
                </aside>
            </div>
        <?php else: ?>
            <header class="module-page-heading">
                <div>
                    <div class="module-eyebrow">REDLAB · PRAKTIKË E KONTROLLUAR</div>
                    <h2>Missions</h2>
                    <p>Shqyrto skenarë të sigurt, analizo evidencën fiktive dhe regjistro përparimin tënd.</p>
                </div>
                <div class="module-heading-meta"><span class="module-summary-count"><strong><?= count($missions) ?></strong> skenarë mësimorë</span></div>
            </header>

            <section class="learning-path-strip">
                <div class="path-icon"><i class="fas fa-shield-halved"></i></div>
                <div class="path-copy"><span class="module-eyebrow">LABORATOR EDUKATIV</span><h3>Analizo. Vlerëso. Rekomando.</h3><p>Rezultatet janë të simuluara dhe infrastruktura është tërësisht fiktive.</p></div>
                <a href="<?= BASE_URL ?>/pages/academy.php" class="btn btn-outline">Shko te Academy <i class="fas fa-arrow-right"></i></a>
            </section>

            <div class="module-filter-row" aria-label="Filtro sipas kategorisë">
                <a class="filter-chip <?= $selectedCategory === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mission.php">Të gjitha</a>
                <?php foreach ($categories as $categorySlug => $categoryName): ?>
                    <a class="filter-chip <?= $selectedCategory === $categorySlug ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mission.php?category=<?= rawurlencode($categorySlug) ?>"><?= htmlspecialchars($categoryName) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if (!$filteredMissions): ?>
                <div class="module-panel empty-module-state"><i class="fas fa-filter-circle-xmark"></i><p>Nuk ka misione në këtë kategori.</p></div>
            <?php else: ?>
                <div class="learning-card-grid">
                    <?php foreach ($filteredMissions as $slug => $mission): ?>
                        <?php
                        $missionProgress = $progressByMission[$slug] ?? ['status' => 'not_started', 'completed_steps' => []];
                        $validSteps = array_column($mission['steps'], 'id');
                        $done = count(array_intersect($validSteps, $missionProgress['completed_steps']));
                        $total = count($validSteps);
                        $cardPercent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
                        $statusText = ['not_started' => 'Nuk ka nisur', 'in_progress' => 'Në vazhdim', 'completed' => 'Përfunduar'][$missionProgress['status']] ?? 'Nuk ka nisur';
                        ?>
                        <article class="learning-card">
                            <div class="learning-card-top"><span class="card-icon"><i class="<?= htmlspecialchars($mission['icon']) ?>"></i></span><span class="status-badge status-<?= htmlspecialchars($missionProgress['status']) ?>"><?= htmlspecialchars($statusText) ?></span></div>
                            <div class="learning-card-meta"><span><?= htmlspecialchars($mission['category']) ?></span><span><?= htmlspecialchars($mission['difficulty']) ?></span></div>
                            <h3><?= htmlspecialchars($mission['title']) ?></h3>
                            <p><?= htmlspecialchars($mission['summary']) ?></p>
                            <div class="card-progress-meta"><span><?= $done ?> / <?= $total ?> hapa</span><span><?= $cardPercent ?>%</span></div>
                            <div class="progress-track" role="progressbar" aria-label="Përparimi: <?= htmlspecialchars($mission['title']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $cardPercent ?>"><span style="width: <?= $cardPercent ?>%"></span></div>
                            <div class="learning-card-footer"><span><i class="far fa-clock"></i> <?= htmlspecialchars($mission['duration']) ?></span><a href="<?= BASE_URL ?>/pages/mission.php?mission=<?= rawurlencode($slug) ?>" class="text-link"><span>Hap misionin</span><i class="fas fa-arrow-right"></i></a></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
