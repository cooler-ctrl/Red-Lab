<?php
require_once __DIR__.'/../config/constants.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/projects.php';
startSession(); requireLogin();
$stmt=getDBConnection()->prepare('SELECT p.*,d.revision FROM projects p LEFT JOIN project_documents d ON d.project_id=p.id WHERE p.user_id=? ORDER BY p.updated_at DESC');
$stmt->execute([$_SESSION['user_id']]); $projects=$stmt->fetchAll();
$pageTitle='Projektet'; require __DIR__.'/../includes/header.php'; require __DIR__.'/../includes/navbar.php';
?>
<main class="main-content">
<div class="topbar"><div class="topbar-left"><button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button><h1 class="page-title">Projektet e mia</h1></div><div class="topbar-right"><?php if ($projects): ?><a class="btn btn-primary" href="<?= BASE_URL ?>/pages/editor.php">Projekt i ri</a><?php endif; ?></div></div>
<div class="dashboard-container module-container" data-project-manager data-base="<?= BASE_URL ?>" data-csrf="<?= htmlspecialchars(redlabCsrfToken()) ?>">
<p id="projectMessage" role="status"></p>
<?php if (!$projects): ?><section class="module-panel project-empty"><i class="fas fa-folder-open" aria-hidden="true"></i><h2>Ende nuk ke projekte</h2><p>Hap editorin dhe ruaj topologjinë tënde të parë.</p><a class="btn btn-primary" href="<?= BASE_URL ?>/pages/editor.php"><i class="fas fa-plus"></i> Projekt i ri</a></section><?php endif; ?>
<div class="project-grid">
<?php foreach ($projects as $p): ?>
<article class="module-panel project-card"><i class="fas fa-folder-open" aria-hidden="true"></i><h2 data-no-translate><?= htmlspecialchars($p['name']) ?></h2><p><span>Ndryshuar më</span> <?= htmlspecialchars($p['updated_at']) ?></p>
<p><?= htmlspecialchars($p['status']) ?></p><div class="workspace-page-actions">
<a class="btn btn-primary" href="<?= BASE_URL ?>/pages/editor.php?project=<?= (int)$p['id'] ?>">Hap</a>
<button class="btn btn-outline" data-action="rename" data-id="<?= (int)$p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Riemërto</button>
<button class="btn btn-outline" data-action="duplicate" data-id="<?= (int)$p['id'] ?>">Kopjo</button>
<button class="btn btn-outline" data-action="delete" data-id="<?= (int)$p['id'] ?>">Fshi</button>
<a class="btn btn-outline" href="<?= BASE_URL ?>/pages/report.php?project=<?= (int)$p['id'] ?>">Raport</a>
</div></article>
<?php endforeach; ?>
</div></div></main>
<?php $extraScripts=['workspace-pages.js']; require __DIR__.'/../includes/footer.php'; ?>
