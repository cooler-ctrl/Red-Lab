<?php
require_once __DIR__.'/../config/constants.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/progress.php';
startSession();requireLogin();$pdo=getDBConnection();$uid=(int)$_SESSION['user_id'];$message='';$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $action=$_POST['action'] ?? '';
    if ($action==='profile') {
        $name=trim($_POST['full_name'] ?? '');$theme=($_POST['theme'] ?? '')==='dark'?'dark':'light';$opt=isset($_POST['opt_in'])?1:0;
        if(strlen($name)>100) $error='Emri është tepër i gjatë.';
        else {
            $pdo->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$name,$uid]);
            $pdo->prepare('INSERT INTO user_preferences (user_id,leaderboard_opt_in,theme) VALUES (?,?,?) ON DUPLICATE KEY UPDATE leaderboard_opt_in=VALUES(leaderboard_opt_in),theme=VALUES(theme)')->execute([$uid,$opt,$theme]);
            $_SESSION['profile_theme_apply']=$theme;$message='Profili u ruajt.';
        }
    } elseif ($action==='password') {
        $stmt=$pdo->prepare('SELECT password FROM users WHERE id=?');$stmt->execute([$uid]);$hash=$stmt->fetchColumn();
        $new=$_POST['new_password'] ?? '';
        if(!password_verify($_POST['current_password'] ?? '',$hash)) $error='Fjalëkalimi aktual është gabim.';
        elseif(strlen($new)<10 || $new!==($_POST['confirm_password'] ?? '')) $error='Përdor të paktën 10 karaktere dhe konfirmo fjalëkalimin.';
        else {$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$uid]);session_regenerate_id(true);$message='Fjalëkalimi u ndryshua.';}
    }
}
$user=getCurrentUser();$stats=redlabAchievements($pdo,$uid);
$stmt=$pdo->prepare('SELECT * FROM user_preferences WHERE user_id=?');$stmt->execute([$uid]);$prefs=$stmt->fetch() ?: ['leaderboard_opt_in'=>0,'theme'=>'light'];
$leaders=[];
foreach($pdo->query('SELECT u.id,u.username FROM users u JOIN user_preferences p ON p.user_id=u.id WHERE p.leaderboard_opt_in=1 AND u.is_active=1') as $u) {
    $a=redlabAchievements($pdo,(int)$u['id']);$leaders[]=['name'=>$u['username'],'xp'=>$a['xp']];
}
usort($leaders,static fn($a,$b)=>$b['xp']<=>$a['xp']);
$stmt=$pdo->prepare('SELECT quiz_slug,score,total,created_at FROM quiz_attempts WHERE user_id=? ORDER BY id DESC LIMIT 30');$stmt->execute([$uid]);$attempts=$stmt->fetchAll();
$themeApply=$_SESSION['profile_theme_apply'] ?? '';unset($_SESSION['profile_theme_apply']);
$pageTitle='Profili';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<main class="main-content"><div class="topbar"><div class="topbar-left"><button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button><h1 class="page-title">Profili</h1></div><div class="topbar-right"></div></div>
<div class="dashboard-container module-container profile-layout">
<?php if($message): ?><p class="alert alert-success"><?= htmlspecialchars($message) ?></p><?php endif; ?>
<?php if($error): ?><p class="alert alert-danger"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<section class="module-panel"><h2 data-no-translate><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h2>
<p>Niveli <?= $stats['level'] ?> · <?= $stats['xp'] ?> XP</p>
<p><?= $stats['lessons'] ?> mësime · <?= $stats['missions'] ?> misione · <?= $stats['quizzes'] ?> kuize të kaluara · <?= $stats['projects'] ?> projekte</p>
<h3>Badges</h3><p><?= htmlspecialchars(implode(' · ',$stats['badges']) ?: 'Ende pa arritje') ?></p></section>
<section class="module-panel"><h2>Preferencat</h2>
<form method="post" class="profile-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>"><input type="hidden" name="action" value="profile">
<label>Emri i plotë <input name="full_name" maxlength="100" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>"></label>
<label>Tema <select name="theme"><option value="light" <?= $prefs['theme']==='light'?'selected':'' ?>>E çelët</option><option value="dark" <?= $prefs['theme']==='dark'?'selected':'' ?>>E errët</option></select></label>
<label><span><input type="checkbox" name="opt_in" <?= $prefs['leaderboard_opt_in']?'checked':'' ?>> Merr pjesë në leaderboard me username</span></label>
<button class="btn btn-primary">Ruaj profilin</button></form></section>
<section class="module-panel"><h2>Ndrysho fjalëkalimin</h2>
<form method="post" class="profile-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>"><input type="hidden" name="action" value="password">
<label>Aktuali <input type="password" name="current_password" autocomplete="current-password" required></label>
<label>I ri <input type="password" name="new_password" minlength="10" autocomplete="new-password" required></label>
<label>Konfirmo <input type="password" name="confirm_password" minlength="10" autocomplete="new-password" required></label>
<button class="btn btn-primary">Ndrysho</button></form></section>
<section class="module-panel"><h2>Historia e kuizeve</h2>
<?php if(!$attempts): ?><p>Ende pa rezultate.</p><?php endif; ?>
<?php foreach($attempts as $a): ?><p><?= htmlspecialchars($a['quiz_slug'].' · '.$a['score'].' / '.$a['total'].' · '.$a['created_at']) ?></p><?php endforeach; ?></section>
<section class="module-panel"><h2>Leaderboard</h2>
<?php if(!$leaders): ?><p>Ende nuk ka pjesëmarrës.</p><?php endif; ?>
<ol><?php foreach(array_slice($leaders,0,20) as $l): ?><li><?= htmlspecialchars($l['name']) ?> · <?= $l['xp'] ?> XP</li><?php endforeach; ?></ol></section>
</div></main>
<?php if($themeApply): ?><script>try{localStorage.setItem('redlab-theme',<?= json_encode($themeApply) ?>);document.documentElement.dataset.theme=<?= json_encode($themeApply) ?>;}catch(e){}</script><?php endif; ?>
<?php require __DIR__.'/../includes/footer.php'; ?>
