<?php
require_once __DIR__.'/../config/constants.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/quizzes.php';
require_once __DIR__.'/../includes/academy-track.php';
require_once __DIR__.'/../includes/academy-practice.php';

startSession();
requireLogin();
$kind = $_GET['kind'] ?? 'course';
if (!in_array($kind, ['course', 'lesson', 'mission', 'practice'], true)) {
    $kind = 'course';
}
$slug = (string) ($_GET['slug'] ?? 'cybersecurity-fundamentals');
$lessonSlug = (string) ($_GET['lesson'] ?? '');
$track = redlabAcademyTrack();
$catalog = $kind === 'mission' ? redlabMissionCatalog() : $track + redlabAcademyCatalog();
$item = $catalog[$slug] ?? null;
if (!$item) {
    http_response_code(404);
    exit('Përmbajtja nuk u gjet.');
}

$pdo = getDBConnection();
$uid = (int) $_SESSION['user_id'];
$academyUrl = BASE_URL . '/pages/academy.php?course=' . rawurlencode($slug);
$quizUrl = BASE_URL . '/pages/academy_quiz.php?kind=' . $kind . '&slug=' . rawurlencode($slug);
$back = $kind === 'mission' ? BASE_URL . '/pages/mission.php?mission=' . rawurlencode($slug) : $academyUrl;
$quizKey = $kind . ':' . $slug;
$passPercent = 70;
$locked = '';
$questions = [];
$lesson = null;
$practice = $kind === 'practice';
$blockNumber = 0;
$isTrack = $kind !== 'mission' && isset($track[$slug]);
if ($isTrack) {
    $progress = redlabLoadAcademyProgress($pdo, $uid);
    $status = redlabAcademyTrackStatus($pdo, $uid, $progress, $track)[$slug];
    if (!$status['open']) {
        $locked = 'Kalo kuizin final të nivelit paraprak për të vazhduar.';
    }
    if ($kind === 'lesson') {
        foreach ($item['lessons'] as $entry) {
            if ($entry['slug'] === $lessonSlug) {
                $lesson = $entry;
                break;
            }
        }
        if (!$lesson) {
            http_response_code(404);
            exit('Mësimi nuk u gjet.');
        }
        $quizKey .= ':' . $lessonSlug;
        $quizUrl .= '&lesson=' . rawurlencode($lessonSlug);
        $back .= '&lesson=' . rawurlencode($lessonSlug);
        $questions = $lesson['questions'];
        $passPercent = 100;
    } elseif ($practice) {
        $blocks = redlabAcademyPracticeBlocks($item['lessons'], $progress[$slug] ?? []);
        $blockNumber = (int) ($_GET['block'] ?? 0);
        $block = $blocks[$blockNumber] ?? null;
        if (!$block) {
            http_response_code(404);
            exit('Përmbajtja nuk u gjet.');
        }
        $quizKey .= ':' . $blockNumber;
        $quizUrl .= '&block=' . $blockNumber;
        if (!$locked && !$block['ready']) {
            $locked = 'Përfundo mësimet e këtij blloku për të hapur testin praktik.';
        }
        if (!$locked) {
            $questions[] = redlabAcademyPracticeQuestion($slug, $blockNumber);
            foreach ($block['lessons'] as $entry) {
                $bank = $entry['questions'];
                shuffle($bank);
                array_push($questions, ...array_slice($bank, 0, 2));
            }
        }
    } elseif (!$locked && !$status['ready'] && ($_SERVER['REQUEST_METHOD'] === 'POST' || !isset($_GET['result']))) {
        $locked = 'Përfundo kuizet e ligjëratave për të hapur kuizin final.';
    } elseif (!$locked) {
        foreach ($item['lessons'] as $entry) {
            $bank = $entry['questions'];
            shuffle($bank);
            array_push($questions, ...array_slice($bank, 0, 2));
        }
    }
} elseif ($kind === 'course' || $kind === 'mission') {
    $questions = redlabQuizQuestions($kind, $slug, $item);
}

if ($locked) {
    http_response_code(403);
} elseif (!$questions) {
    http_response_code(404);
    exit('Ky kurs ende nuk ka kuiz.');
}
$error = '';
$result = null;
$nonce = '';
if (!$locked && $_SERVER['REQUEST_METHOD']==='POST') {
    redlabRequireCsrf($_POST['csrf_token'] ?? null);
    $nonce=(string)($_POST['nonce'] ?? '');
    $ordered=$_SESSION['redlab_quiz_forms'][$nonce] ?? null;
    if (($ordered['version'] ?? null) !== 2 || $ordered['key'] !== $quizKey) {
        $ordered = null;
        $error = 'Kuizi skadoi. Hape përsëri.';
    }
    else {
        $answers=$_POST['answers'] ?? [];
        if (!is_array($answers)) $answers = [];
        $score = 0;
        $total = count($ordered['questions']);
        foreach ($ordered['questions'] as $i=>$q) {
            $answer=$answers[$i] ?? null;
            if (!is_string($answer) || !array_key_exists($answer,$q['options'])) {$error='Plotëso çdo pyetje.';break;}
            $score += (int) ($answer === $q['correct']);
        }
        if (!$error) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO quiz_attempts (user_id,quiz_slug,score,total,answers_json) VALUES (?,?,?,?,?)')
                    ->execute([$uid, $quizKey, $score, $total, '[]']);
                $attempt = (int) $pdo->lastInsertId();
                if ($lesson && $score === $total) {
                    redlabSetLessonComplete($pdo, $uid, $slug, $lessonSlug, true);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                $pdo->rollBack();
                throw $exception;
            }
            unset($_SESSION['redlab_quiz_forms'][$nonce]);
            header('Location: ' . $quizUrl . '&result=' . $attempt);
            exit;
        }
    }
}
if (!$locked && isset($_GET['result'])) {
    $stmt=$pdo->prepare('SELECT score,total FROM quiz_attempts WHERE id=? AND user_id=? AND quiz_slug=?');
    $stmt->execute([(int)$_GET['result'],$uid,$quizKey]);$result=$stmt->fetch();
    if (!$result && $isTrack && $kind === 'course' && !$status['ready']) {
        $locked = 'Përfundo kuizet e ligjëratave për të hapur kuizin final.';
        http_response_code(403);
    }
}
if (!$locked && !$result) {
    if ($error && isset($ordered) && $ordered['key'] === $quizKey) {
        $questions = $ordered['questions'];
    } else {
        [$nonce, $questions] = redlabMakeQuizForm($quizKey, $questions, $lesson ? 2 : null);
    }
}
$continueUrl = $back;
$continueLabel = 'Vazhdo';
if ($result && $isTrack && !$practice) {
    if ($lesson && $status['resume'] !== null) {
        $continueUrl = $academyUrl . '&lesson=' . rawurlencode($status['resume']);
        $continueLabel = 'Vazhdo kursin';
    } elseif ($lesson) {
        $continueUrl = BASE_URL . '/pages/academy_quiz.php?kind=course&slug=' . rawurlencode($slug);
        $continueLabel = 'Fillo kuizin final';
    } else {
        foreach ($track as $nextSlug => $level) {
            if ($level['prerequisite'] === $slug) {
                $continueUrl = BASE_URL . '/pages/academy.php?course=' . rawurlencode($nextSlug);
                $continueLabel = 'Vazhdo te niveli tjetër';
                break;
            }
        }
    }
}
$quizTitle = $lesson['title'] ?? $item['title'];
$quizLabel = $lesson ? 'Mini-kuiz' : ($practice ? 'Test praktik' : ($isTrack ? 'Kuizi final' : 'Vlerësim'));
$pageTitle='Kuiz';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<main class="main-content"><div class="topbar"><div class="topbar-left"><button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button><h1 class="page-title">Kuiz</h1></div><div class="topbar-right"><a class="btn btn-outline" href="<?= htmlspecialchars($back) ?>">Kthehu</a></div></div>
<div class="dashboard-container module-container"><header class="module-page-heading"><div><div class="module-eyebrow"><?= htmlspecialchars($quizLabel) ?><?= $practice ? ' · ' . $blockNumber : '' ?></div><h2><?= htmlspecialchars($quizTitle) ?></h2></div></header>
<?php if($error): ?><p class="alert alert-danger"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if ($locked): ?>
<section class="module-panel"><p><?= htmlspecialchars($locked) ?></p></section>
<?php elseif ($result): ?>
    <?php
    $score = (int) $result['score'];
    $total = (int) $result['total'];
    $percent = $total ? (int) floor($score * 100 / $total) : 0;
    $passed = $total > 0 && $percent >= $passPercent;
    ?>
    <section class="quiz-result-card module-panel <?= $passed ? 'is-passed' : 'is-failed' ?>" aria-labelledby="quiz-result-title">
        <div class="quiz-result-summary">
            <div class="quiz-result-symbol" aria-hidden="true"><i class="fas <?= $passed ? 'fa-check' : 'fa-xmark' ?>"></i></div>
            <div>
                <div class="module-eyebrow">Rezultati i kuizit</div>
                <h2 id="quiz-result-title"><?= $passed ? 'E kalove kuizin' : 'Nuk e kalove kuizin' ?></h2>
                <p><?= $passed
                    ? ($lesson ? 'Mësimi u shënua i përfunduar.' : ($isTrack && !$practice ? 'Përfundove këtë nivel.' : 'E arrite pragun e kalimit.'))
                    : 'Rishiko mësimet dhe provo përsëri.' ?></p>
            </div>
        </div>
        <div class="quiz-result-score">
            <div><span>Rezultati</span><strong><?= $percent ?>%</strong></div>
            <div><span>Pikët</span><strong><?= $score ?> / <?= $total ?></strong></div>
            <div><span>Pragu i kalimit</span><strong><?= $passPercent ?>%</strong></div>
        </div>
        <div class="quiz-result-meter">
            <progress max="100" value="<?= $percent ?>" aria-label="Rezultati"></progress>
            <span class="quiz-result-threshold" style="--threshold:<?= $passPercent ?>%" aria-hidden="true"></span>
        </div>
        <div class="workspace-page-actions">
            <?php if ($passed): ?><a class="btn btn-primary" href="<?= htmlspecialchars($continueUrl) ?>"><?= htmlspecialchars($continueLabel) ?> <i class="fas fa-arrow-right" aria-hidden="true"></i></a><?php endif; ?>
            <a class="btn <?= $passed ? 'btn-outline' : 'btn-primary' ?>" href="<?= htmlspecialchars($lesson ? $back . '#mini-quiz' : $quizUrl) ?>"><i class="fas fa-rotate-right" aria-hidden="true"></i> Provoje përsëri</a>
            <?php if (!$passed): ?><a class="btn btn-outline" href="<?= htmlspecialchars($back) ?>">Rishiko mësimet</a><?php endif; ?>
        </div>
    </section>
<?php else: ?>
<?php require __DIR__.'/../includes/academy-quiz-form.php'; ?>
<?php endif; ?></div></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
