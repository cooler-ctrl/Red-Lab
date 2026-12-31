<?php
require_once __DIR__.'/../config/constants.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/learning.php';
require_once __DIR__.'/../includes/content-validation.php';
startSession();requireLogin();
$user=getCurrentUser();
if (($user['role'] ?? '')!=='admin') {http_response_code(403);exit('Qasje e ndaluar.');}
$pdo=getDBConnection();$message='';$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    try {
        $action=$_POST['action'] ?? '';
        if ($action==='user') {
            $id=(int)($_POST['id'] ?? 0);$role=$_POST['role'] ?? ''; $active=isset($_POST['active'])?1:0;
            if ($id===(int)$_SESSION['user_id'] || !in_array($role,['admin','user','student'],true)) throw new InvalidArgumentException('Nuk mund të ndryshosh llogarinë tënde këtu.');
            $pdo->prepare('UPDATE users SET role=?,is_active=? WHERE id=?')->execute([$role,$active,$id]);$message='Përdoruesi u përditësua.';
        } elseif ($action==='content') {
            $kind=$_POST['kind'] ?? ''; $slug=trim($_POST['slug'] ?? '');
            if (!in_array($kind,['course','mission'],true) || !preg_match('/^[a-z0-9][a-z0-9-]{0,79}$/D',$slug)) throw new InvalidArgumentException('Lloj ose slug i pavlefshëm.');
            $data=json_decode($_POST['content'] ?? '',true,512,JSON_THROW_ON_ERROR);
            if (!is_array($data)) throw new InvalidArgumentException('JSON i pavlefshëm.');
            $data=redlabValidateContent($kind,$data);
            $english=trim($_POST['content_en'] ?? '');
            if ($english!=='') {
                $translation=json_decode($english,true,512,JSON_THROW_ON_ERROR);
                if (!is_array($translation)) throw new InvalidArgumentException('JSON i pavlefshëm.');
                $data['translations']['en']=redlabValidateTranslation($kind,$data,$translation);
            }
            $published=isset($_POST['published'])?1:0;
            $pdo->prepare('INSERT INTO learning_content (kind,slug,content_json,published) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE content_json=VALUES(content_json),published=VALUES(published)')
                ->execute([$kind,$slug,json_encode($data,JSON_THROW_ON_ERROR),$published]);$message='Përmbajtja u ruajt.';
        } else throw new InvalidArgumentException('Veprim i pavlefshëm.');
    } catch (InvalidArgumentException|JsonException $e) {$error=$e->getMessage();}
}
$courses=redlabAcademyCatalog(false);$missions=redlabMissionCatalog(false);
$stored=$pdo->query('SELECT * FROM learning_content')->fetchAll();
$catalog=['course'=>$courses,'mission'=>$missions];
foreach($stored as $row) $catalog[$row['kind']][$row['slug']]=json_decode($row['content_json'],true);
$users=$pdo->query('SELECT id,username,email,role,is_active FROM users ORDER BY id')->fetchAll();
$pageTitle='Administrimi';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<main class="main-content"><div class="topbar"><div class="topbar-left"><button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button><h1 class="page-title">Administrimi</h1></div><div class="topbar-right"><a class="btn btn-outline" href="<?= BASE_URL ?>/pages/support_admin.php">Mesazhet e mbështetjes</a></div></div>
<div class="dashboard-container module-container">
<?php if($message): ?><p class="alert alert-success"><?= htmlspecialchars($message) ?></p><?php endif; ?>
<?php if($error): ?><p class="alert alert-danger"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<section class="module-panel"><h2>Përdoruesit</h2>
<?php foreach($users as $u): ?>
<form method="post" class="admin-user-row">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>"><input type="hidden" name="action" value="user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
<span><?= htmlspecialchars($u['username'].' · '.$u['email']) ?></span>
<select name="role"><?php foreach(['user','student','admin'] as $role): ?><option <?= $u['role']===$role?'selected':'' ?>><?= $role ?></option><?php endforeach; ?></select>
<label><input type="checkbox" name="active" <?= $u['is_active']?'checked':'' ?>> Aktiv</label>
<button class="btn btn-outline" <?= (int)$u['id']===(int)$_SESSION['user_id']?'disabled':'' ?>>Ruaj</button>
</form><?php endforeach; ?></section>
<section class="module-panel"><h2>Ndërtuesi i kurseve dhe misioneve</h2>
<p>Zgjidh një element për ta redaktuar ose krijo një të ri. Përmbajtja përdor formatin JSON të shfaqur.</p>
<form method="post" id="contentBuilder">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>"><input type="hidden" name="action" value="content">
<label>Lloji <select name="kind" id="builderKind"><option value="course">Kurs</option><option value="mission">Mision</option></select></label>
<label>Elementi <select id="builderItem"></select></label>
<label>Slug <input name="slug" id="builderSlug" required pattern="[a-z0-9][a-z0-9-]{0,79}"></label>
<label>Përmbajtja në shqip <textarea name="content" id="builderJson" rows="18" required data-no-translate></textarea></label>
<button type="button" class="btn btn-outline" id="copyEnglishStructure">Kopjo strukturën për English</button>
<label>Përmbajtja në English <textarea name="content_en" id="builderEnglish" rows="12" data-no-translate></textarea></label>
<small>Ruaj të njëjtët slug, identifikues të hapave dhe çelësa të kuizit në të dyja gjuhët.</small>
<label><input name="published" type="checkbox" checked> Publikuar</label>
<button class="btn btn-primary">Ruaj përmbajtjen</button>
</form></section></div></main>
<script type="application/json" id="builderData"><?= json_encode($catalog,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<?php $extraScripts=['admin.js'];require __DIR__.'/../includes/footer.php'; ?>
