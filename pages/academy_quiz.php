<?php
/**
 * RedLab - Introductory Academy quiz
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/learning.php';

startSession();
requireLogin();

$questions = redlabIntroQuiz();
$error = '';
$submittedAnswers = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawAnswers = $_POST['answers'] ?? [];
    $submittedAnswers = is_array($rawAnswers) ? $rawAnswers : [];

    if (!redlabValidCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Sesioni i formularit skadoi. Rifresko faqen dhe provo përsëri.';
    } else {
        $validAnswers = [];
        foreach ($questions as $index => $question) {
            $answer = $submittedAnswers[$index] ?? null;
            if (!is_string($answer) || !array_key_exists($answer, $question['options'])) {
                $error = 'Zgjidh një përgjigje për secilën pyetje.';
                break;
            }
            $validAnswers[$index] = $answer;
        }

        if ($error === '') {
            $score = 0;
            foreach ($questions as $index => $question) {
                if ($validAnswers[$index] === $question['correct']) {
                    $score++;
                }
            }
            $_SESSION['redlab_intro_quiz_result'] = [
                'answers' => $validAnswers,
                'score' => $score,
                'total' => count($questions),
            ];
            header('Location: ' . BASE_URL . '/pages/academy_quiz.php?result=1');
            exit;
        }
    }
}

$showResult = ($_GET['result'] ?? '') === '1' && isset($_SESSION['redlab_intro_quiz_result']);
$result = $showResult ? $_SESSION['redlab_intro_quiz_result'] : null;
$pageTitle = 'Kuiz hyrës';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button>
            <h1 class="page-title">Academy · Kuiz</h1>
        </div>
        <div class="topbar-right"><a href="<?= BASE_URL ?>/pages/academy.php" class="btn btn-sm btn-outline"><i class="fas fa-arrow-left"></i> Kthehu te Academy</a></div>
    </div>

    <div class="dashboard-container module-container quiz-container">
        <a href="<?= BASE_URL ?>/pages/academy.php?course=cybersecurity-fundamentals" class="module-back-link"><i class="fas fa-arrow-left"></i> Cybersecurity Fundamentals</a>
        <header class="module-page-heading">
            <div>
                <div class="module-eyebrow">ACADEMY · NJOHURI HYRËSE</div>
                <h2><?= $showResult ? 'Rezultati yt' : 'Kuiz hyrës: bazat e sigurisë' ?></h2>
                <p><?= $showResult ? 'Shqyrto përgjigjet dhe shpjegimet për secilën pyetje.' : 'Pesë pyetje me katër alternativa. Zgjidh një përgjigje për secilën pyetje.' ?></p>
            </div>
            <?php if (!$showResult): ?><span class="level-badge">5 pyetje</span><?php endif; ?>
        </header>

        <?php if ($error): ?>
            <div class="alert alert-danger module-alert" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($showResult): ?>
            <?php $percent = (int) round(($result['score'] / max(1, $result['total'])) * 100); ?>
            <section class="quiz-result-summary">
                <div class="quiz-score-mark"><i class="fas fa-chart-simple"></i></div>
                <div><span class="module-eyebrow">PËRGJIGJET E SAKTA</span><strong><?= (int) $result['score'] ?> <small>/ <?= (int) $result['total'] ?></small></strong><span class="quiz-percent"><?= $percent ?>%</span></div>
                <div class="quiz-result-bar"><div class="progress-track" role="progressbar" aria-label="Rezultati i kuizit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span style="width: <?= $percent ?>%"></span></div><p>Ky kuiz shërben për vetëvlerësim dhe nuk zhbllokon nivele apo provime.</p></div>
            </section>

            <div class="quiz-review-list">
                <?php foreach ($questions as $index => $question): ?>
                    <?php
                    $selected = $result['answers'][$index] ?? '';
                    $isCorrect = $selected === $question['correct'];
                    ?>
                    <article class="quiz-review-card <?= $isCorrect ? 'is-correct' : 'is-incorrect' ?>">
                        <div class="quiz-review-heading"><span class="quiz-question-number">Pyetja <?= $index + 1 ?></span><span class="quiz-answer-status"><i class="fas <?= $isCorrect ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i> <?= $isCorrect ? 'Saktë' : 'Përgjigje e pasaktë' ?></span></div>
                        <h3><?= htmlspecialchars($question['question']) ?></h3>
                        <p class="quiz-selected-answer"><strong>Përgjigjja jote:</strong> <?= htmlspecialchars($question['options'][$selected] ?? 'Pa përgjigje') ?></p>
                        <?php if (!$isCorrect): ?><p class="quiz-correct-answer"><strong>Përgjigjja e saktë:</strong> <?= htmlspecialchars($question['options'][$question['correct']]) ?></p><?php endif; ?>
                        <p class="quiz-explanation"><?= htmlspecialchars($question['explanation']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="quiz-actions"><a href="<?= BASE_URL ?>/pages/academy_quiz.php" class="btn btn-outline"><i class="fas fa-rotate-right"></i> Provoje përsëri</a><a href="<?= BASE_URL ?>/pages/academy.php" class="btn btn-primary">Vazhdo te Academy <i class="fas fa-arrow-right"></i></a></div>
        <?php else: ?>
            <form method="post" class="academy-quiz-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                <?php foreach ($questions as $index => $question): ?>
                    <fieldset class="quiz-question-card">
                        <legend><span class="quiz-question-number">PYETJA <?= $index + 1 ?> / <?= count($questions) ?></span><?= htmlspecialchars($question['question']) ?></legend>
                        <div class="quiz-options">
                            <?php foreach ($question['options'] as $optionKey => $optionText): ?>
                                <label class="quiz-option">
                                    <input type="radio" name="answers[<?= $index ?>]" value="<?= htmlspecialchars($optionKey) ?>" <?= (($submittedAnswers[$index] ?? '') === $optionKey) ? 'checked' : '' ?> required>
                                    <span class="option-letter"><?= strtoupper($optionKey) ?></span>
                                    <span><?= htmlspecialchars($optionText) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
                <div class="quiz-submit-row"><span>Rezultati dhe shpjegimet shfaqen pas dorëzimit.</span><button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Përfundo kuizin</button></div>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
