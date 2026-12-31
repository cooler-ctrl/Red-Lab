<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/projects.php';
startSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond(array $data, int $status=200): void { if (isset($data['error']) && is_string($data['error'])) $data['error']=redlabTranslate($data['error']); http_response_code($status); echo json_encode($data); exit; }
if (!isLoggedIn()) respond(['error'=>'Hyr në llogari.'],401);
$userId = (int)$_SESSION['user_id'];
$pdo = getDBConnection();
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $p = redlabOwnedProject($pdo,$userId,$id);
            if (!$p) respond(['error'=>'Projekti nuk u gjet.'],404);
            $doc=$p['document_json'] ? json_decode($p['document_json'],true) : redlabLegacyDocument($pdo,$p);
            respond(['id'=>$id,'revision'=>(int)$p['revision'],'document'=>$doc]);
        }
        $stmt=$pdo->prepare('SELECT p.id,p.name,p.status,p.updated_at,d.revision FROM projects p LEFT JOIN project_documents d ON d.project_id=p.id WHERE p.user_id=? ORDER BY p.updated_at DESC');
        $stmt->execute([$userId]); respond(['projects'=>$stmt->fetchAll()]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(['error'=>'Metodë e pavlefshme.'],405);
    if (!redlabValidCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) respond(['error'=>'Sesioni skadoi. Rifresko faqen.'],403);
    $body = file_get_contents('php://input',false,null,0,2000001);
    if (strlen($body)>2000000) respond(['error'=>'Dokumenti është tepër i madh.'],413);
    $input=json_decode($body,true,512,JSON_THROW_ON_ERROR);
    $action=$input['action'] ?? ''; $id=(int)($input['id'] ?? 0);
    if ($action === 'save') {
        $doc=redlabProjectDocument($input['document'] ?? null);
        respond(redlabWriteProject($pdo,$userId,$doc,$id,isset($input['revision']) ? (int)$input['revision'] : null));
    }
    if (!$id || !($p=redlabOwnedProject($pdo,$userId,$id))) respond(['error'=>'Projekti nuk u gjet.'],404);
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM projects WHERE id=? AND user_id=?')->execute([$id,$userId]); respond(['ok'=>true]);
    }
    if ($action === 'duplicate') {
        $doc=redlabProjectDocument($p['document_json'] ? json_decode($p['document_json'],true) : redlabLegacyDocument($pdo,$p)); $doc['project']=substr($doc['project'],0,94).' (kopje)';
        respond(redlabWriteProject($pdo,$userId,$doc));
    }
    if ($action === 'rename') {
        $name=trim((string)($input['name'] ?? ''));
        if ($name === '' || strlen($name)>100) respond(['error'=>'Emër i pavlefshëm.'],400);
        $pdo->beginTransaction();
        $p=redlabOwnedProject($pdo,$userId,$id,true);
        if (!$p) { $pdo->rollBack(); respond(['error'=>'Projekti nuk u gjet.'],404); }
        $pdo->prepare('UPDATE projects SET name=? WHERE id=? AND user_id=?')->execute([$name,$id,$userId]);
        if ($p['document_json']) {
            $doc=json_decode($p['document_json'],true); $doc['project']=$name;
            $pdo->prepare('UPDATE project_documents SET document_json=?,revision=revision+1 WHERE project_id=?')->execute([json_encode($doc,JSON_THROW_ON_ERROR),$id]);
        }
        $pdo->commit(); respond(['ok'=>true]);
    }
    if ($action === 'simulation') {
        $result=$input['result'] ?? null;
        if (!is_array($result) || strlen(json_encode($result))>16000) respond(['error'=>'Rezultat i pavlefshëm.'],400);
        $pdo->prepare('INSERT INTO simulation_runs (project_id,result_json) VALUES (?,?)')->execute([$id,json_encode($result,JSON_THROW_ON_ERROR)]);
        respond(['ok'=>true]);
    }
    respond(['error'=>'Veprim i panjohur.'],400);
} catch (InvalidArgumentException|JsonException $e) { respond(['error'=>$e->getMessage()],400);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (in_array($e->getCode(),[404,409],true)) respond(['error'=>$e->getMessage()],$e->getCode());
    error_log($e->getMessage()); respond(['error'=>'Ruajtja dështoi. Kontrollo migrimin e databazës.'],500);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage()); respond(['error'=>'Gabim në databazë. Kontrollo migrimin e workspace.'],500);
}
