<?php
require_once __DIR__.'/../config/constants.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/projects.php';
startSession();requireLogin();
$pdo=getDBConnection();$p=redlabOwnedProject($pdo,(int)$_SESSION['user_id'],(int)($_GET['project'] ?? 0));
if (!$p) {http_response_code(404);exit('Projekti nuk u gjet.');}
$doc=$p['document_json'] ? json_decode($p['document_json'],true) : redlabLegacyDocument($pdo,$p);
$stmt=$pdo->prepare('SELECT result_json,created_at FROM simulation_runs WHERE project_id=? ORDER BY id DESC LIMIT 100');$stmt->execute([$p['id']]);$runs=$stmt->fetchAll();
function h($s) {return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="sq"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Raport RedLab</title><style>body{font:16px system-ui;max-width:850px;margin:35px auto;padding:15px;color:#263238}table{border-collapse:collapse;width:100%}td,th{padding:9px;border:1px solid #bbb;text-align:left}button,a{margin:5px}@media print{.no-print{display:none}}</style></head><body>
<div class="no-print"><a href="<?= BASE_URL ?>/pages/projects.php">Projektet</a><button onclick="window.print()">Printo / Ruaj PDF</button></div>
<h1 data-no-translate><?= h($doc['project']) ?></h1><p>Raport i topologjisë RedLab · <?= h($p['updated_at']) ?></p>
<h2>Pajisjet</h2><table><tr><th>Emri</th><th>Lloji</th><th>IP</th><th>VLAN</th></tr>
<?php foreach($doc['devices'] as $d): ?><tr><td data-no-translate><?= h($d['name']) ?></td><td><?= h($d['type']) ?></td><td><?= h($d['ip']) ?></td><td><?= h($d['vlan'] ?? 1) ?></td></tr><?php endforeach; ?></table>
<h2>Lidhjet</h2><p><?= count($doc['connections']) ?> lidhje</p><h2>Mbrojtjet</h2><p><?= h(implode(', ',$doc['defenses'] ?? [])) ?></p>
<h2>Historia e simulimeve</h2>
<?php if (!$runs): ?><p>Ende pa simulime të ruajtura.</p><?php endif; ?>
<?php foreach($runs as $r): $v=json_decode($r['result_json'],true); ?><p><?= h($r['created_at']) ?> · <?= h($v['message'] ?? $v['kind'] ?? '') ?></p><?php endforeach; ?>
</body></html>
