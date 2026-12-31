<?php
require_once __DIR__.'/../config/constants.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/quizzes.php';
require_once __DIR__.'/../includes/academy-track.php';
startSession();requireLogin();$uid=(int)$_SESSION['user_id'];$slug=(string)($_GET['course'] ?? '');
$track=redlabAcademyTrack();
$courses=$track + redlabAcademyCatalog();$course=$courses[$slug] ?? null;
if(!$course){http_response_code(404);exit('Kursi nuk u gjet.');}
$pdo=getDBConnection();$progress=redlabLoadAcademyProgress($pdo,$uid);
$complete=true;foreach($course['lessons'] as $l) if(empty($progress[$slug][$l['slug']]))$complete=false;
if (!(isset($track[$slug]) ? redlabAcademyTrackStatus($pdo,$uid,$progress,$track)[$slug]['passed'] : ($complete && redlabQuizPassed($pdo,$uid,'course:'.$slug)))) {http_response_code(403);exit('Përfundo të gjitha mësimet dhe kalo kuizin me të paktën 70%.');}
$user=getCurrentUser();
?>
<!doctype html><html lang="sq"><head><meta charset="utf-8"><title>Certifikatë RedLab</title><style>body{font:18px system-ui;text-align:center;padding:40px;color:#203544}.certificate{border:5px double #3388a8;padding:65px 25px;max-width:850px;margin:20px auto}h1{font-size:42px}h2{font-size:32px}@media print{button,a{display:none}}</style></head><body>
<div class="certificate"><p>REDLAB ACADEMY</p><h1>Certifikatë përfundimi</h1><p>Vërtetojmë se</p><h2><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h2><p>përfundoi kursin</p><h2><?= htmlspecialchars($course['title']) ?></h2><p>Data e gjenerimit <?= date('d.m.Y') ?></p></div>
<a href="<?= BASE_URL ?>/pages/academy.php">Kthehu</a><button onclick="window.print()">Printo / PDF</button></body></html>
