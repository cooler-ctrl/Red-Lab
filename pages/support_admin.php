<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';

startSession();
requireLogin();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Qasje e ndaluar.');
}
header('Cache-Control: no-store');
$pdo = getDBConnection();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $pdo->prepare('UPDATE support_messages SET resolved_at=NOW() WHERE id=? AND resolved_at IS NULL')
        ->execute([(int) ($_POST['id'] ?? 0)]);
    header('Location: ' . BASE_URL . '/pages/support_admin.php', true, 303);
    exit;
}

$showResolved = ($_GET['resolved'] ?? '') === '1';
$before = max(0, (int) ($_GET['before'] ?? 0));
$sql = 'SELECT id,email,subject,body,created_at FROM support_messages WHERE resolved_at ' .
    ($showResolved ? 'IS NOT NULL' : 'IS NULL') . ($before ? ' AND id < ?' : '') . ' ORDER BY id DESC LIMIT 51';
$stmt = $pdo->prepare($sql);
$stmt->execute($before ? [$before] : []);
$messages = $stmt->fetchAll();
$hasMore = count($messages) > 50;
$messages = array_slice($messages, 0, 50);
$pageTitle = 'Mesazhet e mbështetjes';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button>
            <h1 class="page-title">Mesazhet e mbështetjes</h1>
        </div>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/admin.php">Administrimi</a>
    </div>
    <div class="dashboard-container module-container">
        <nav class="module-filter-row" aria-label="Mesazhet e mbështetjes">
            <a class="filter-chip <?= !$showResolved ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/support_admin.php">Të hapura</a>
            <a class="filter-chip <?= $showResolved ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/support_admin.php?resolved=1">Të trajtuara</a>
        </nav>
        <?php if (!$messages): ?><p class="module-panel">Nuk ka mesazhe këtu.</p><?php endif; ?>
        <?php foreach ($messages as $message): ?>
            <?php $emailLink = str_replace('%40', '@', rawurlencode($message['email'])); ?>
            <article class="module-panel support-message">
                <h2 data-no-translate><?= htmlspecialchars($message['subject']) ?></h2>
                <p><a href="mailto:<?= htmlspecialchars($emailLink) ?>" data-no-translate><?= htmlspecialchars($message['email']) ?></a> · <?= htmlspecialchars($message['created_at']) ?></p>
                <p class="support-message-body" data-no-translate><?= htmlspecialchars($message['body']) ?></p>
                <?php if (!$showResolved): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                        <button class="btn btn-outline" type="submit">Shëno si të trajtuar</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if ($hasMore): ?>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/support_admin.php?resolved=<?= (int) $showResolved ?>&amp;before=<?= (int) end($messages)['id'] ?>">Mesazhe më të vjetra</a>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
