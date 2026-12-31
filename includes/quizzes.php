<?php
require_once __DIR__.'/learning.php';
function redlabQuizQuestions(string $kind,string $slug,array $item): array
{
    if (!empty($item['quiz']) && is_array($item['quiz'])) return $item['quiz'];
    if ($kind==='course' && $slug==='cybersecurity-fundamentals') return redlabIntroQuiz();
    $banks=[
        'network-security-fundamentals'=>[
            ['Pse ndahet rrjeti në zona?','Për të kufizuar komunikimin sipas nevojës','Për të hequr autentikimin','Për t’i bërë të gjitha pajisjet publike','Segmentimi vendos kufij dhe politika komunikimi.'],
            ['Çfarë tregon një alarm monitorimi?','Një sinjal që kërkon verifikim','Gjithmonë një incident të konfirmuar','Që rrjeti nuk ka më nevojë për log-e','Konteksti dhe burime të tjera ndihmojnë verifikimin.'],
            ['Pse sinkronizohen orët e log-eve?','Për të lidhur ngjarjet në kohë','Për të ndryshuar adresat IP','Për të çaktivizuar segmentimin','Kohët e sakta ndihmojnë ndërtimin e vijës kohore.']],
        'cloud-security-fundamentals'=>[
            ['Çfarë përshkruan përgjegjësia e përbashkët?','Ndarjen e kontrolleve mes klientit dhe ofruesit','Që klienti nuk menaxhon asnjë leje','Që të gjitha shërbimet kanë të njëjtin model','Ndarja varet nga shërbimi dhe konfigurimi.'],
            ['Si caktohen lejet e një shërbimi?','Sipas privilegjit minimal','Me të drejta administratori për çdo shërbim','Pa rishikim të pronarit','Lejet kufizohen te detyrat dhe burimet e nevojshme.'],
            ['Pse mbahen log-et e auditimit?','Për të shqyrtuar ndryshimet dhe qasjet','Për të zëvendësuar kontrollin e qasjes','Për të publikuar të dhënat','Log-et mbështesin hetimin dhe auditimin.']]
    ];
    $rows=$banks[$slug] ?? [];
    if ($kind==='mission') {
        $rows=[];
        foreach (array_slice($item['evidence'] ?? [],0,5) as $e) {
            $rows[]=['Cili është hapi i përshtatshëm për '.$e['asset'].'?',$e['review'],'Injoro evidencën dhe mbyll shqyrtimin.','Ndrysho sistemet pa miratim.','Rekomandimi lidhet me evidencën e skenarit.'];
        }
    }
    if (!$rows) return [];
    return array_map(static function($r) {return ['question'=>$r[0],'options'=>['a'=>$r[1],'b'=>$r[2],'c'=>$r[3]],'correct'=>'a','explanation'=>$r[4]];},$rows);
}
function redlabQuizPassed(PDO $pdo,int $uid,string $slug): bool
{
    $stmt=$pdo->prepare('SELECT 1 FROM quiz_attempts WHERE user_id=? AND quiz_slug=? AND score * 100 >= total * 70 LIMIT 1');
    $stmt->execute([$uid,$slug]);return (bool)$stmt->fetchColumn();
}

function redlabAcademyTrackStatus(PDO $pdo, int $uid, array $progress, array $track): array
{
    $statuses = [];
    foreach ($track as $slug => $course) {
        $done = 0;
        $firstUnfinished = null;
        foreach ($course['lessons'] as $lesson) {
            if (!empty($progress[$slug][$lesson['slug']])) {
                $done++;
            } else {
                $firstUnfinished ??= $lesson['slug'];
            }
        }

        $previous = $course['prerequisite'];
        $open = $previous === null || $statuses[$previous]['passed'];
        $ready = $open && $firstUnfinished === null;
        $statuses[$slug] = [
            'open' => $open,
            'done' => $done,
            'resume' => $firstUnfinished,
            'ready' => $ready,
            'passed' => $open && redlabQuizPassed($pdo, $uid, 'course:' . $slug),
        ];
    }
    return $statuses;
}

function redlabMakeQuizForm(string $key, array $questions, ?int $limit = null): array
{
    shuffle($questions);
    $questions = array_slice($questions, 0, $limit);
    foreach ($questions as &$question) {
        $keys = array_keys($question['options']);
        shuffle($keys);
        $options = [];
        $correct = $question['correct'];
        foreach ($keys as $optionKey) {
            $token = bin2hex(random_bytes(8));
            $options[$token] = $question['options'][$optionKey];
            if ((string) $optionKey === (string) $correct) {
                $question['correct'] = $token;
            }
        }
        $question['options'] = $options;
    }
    unset($question);

    $nonce = bin2hex(random_bytes(16));
    $forms = $_SESSION['redlab_quiz_forms'] ?? [];
    $forms[$nonce] = ['key' => $key, 'questions' => $questions, 'version' => 2];
    $_SESSION['redlab_quiz_forms'] = array_slice($forms, -12, null, true);
    return [$nonce, $questions];
}

function redlabAcademyPracticeBlocks(array $lessons, array $progress): array
{
    $blocks = array_chunk($lessons, (int) ceil(count($lessons) / 2));
    $result = [];
    foreach ($blocks as $index => $block) {
        $slugs = array_column($block, 'slug');
        $result[$index + 1] = [
            'lessons' => $block,
            'ready' => count(array_intersect_key($progress, array_fill_keys($slugs, true))) === count($slugs),
            'last' => end($slugs),
        ];
    }
    return $result;
}
