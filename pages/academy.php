<?php
/**
 * RedLab - Academy learning paths, courses and lessons
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/quizzes.php';
require_once __DIR__ . '/../includes/academy-track.php';

startSession();
requireLogin();

$pdo = getDBConnection();
$userId = (int) $_SESSION['user_id'];
$track = redlabAcademyTrack();
$standaloneCourses = array_diff_key(redlabAcademyCatalog(), $track);
$courses = $track + $standaloneCourses;
$lessonProgress = redlabLoadAcademyProgress($pdo, $userId);
$trackStatus = redlabAcademyTrackStatus($pdo, $userId, $lessonProgress, $track);
$courseSlug = trim((string) ($_GET['course'] ?? ''));
$course = $courses[$courseSlug] ?? null;
$lessonSlug = trim((string) ($_GET['lesson'] ?? ''));
$lesson = null;
$lessonIndex = -1;
$error = '';
$isTrack = isset($track[$courseSlug]);
$status = $trackStatus[$courseSlug] ?? null;
$practiceBlocks = $isTrack ? redlabAcademyPracticeBlocks($course['lessons'], $lessonProgress[$courseSlug] ?? []) : [];
$practiceUrl = BASE_URL . '/pages/academy_quiz.php?kind=practice&slug=' . rawurlencode($courseSlug) . '&block=';
$locked = $isTrack && !$status['open'];
if ($locked) {
    http_response_code(403);
}
$finalUrl = BASE_URL . '/pages/academy_quiz.php?kind=course&slug=' . rawurlencode($courseSlug);
$certificateUrl = BASE_URL . '/pages/certificate.php?course=' . rawurlencode($courseSlug);

if ($course && $lessonSlug !== '') {
    foreach ($course['lessons'] as $index => $courseLesson) {
        if ($courseLesson['slug'] === $lessonSlug) {
            $lesson = $courseLesson;
            $lessonIndex = $index;
            break;
        }
    }
    if (!$lesson) {
        $error = 'Mësimi nuk u gjet në këtë kurs.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedCourseSlug = trim((string) ($_POST['course_slug'] ?? ''));
    $postedLessonSlug = trim((string) ($_POST['lesson_slug'] ?? ''));
    $postedCourse = $courses[$postedCourseSlug] ?? null;
    $postedLesson = null;

    if ($postedCourse) {
        foreach ($postedCourse['lessons'] as $courseLesson) {
            if ($courseLesson['slug'] === $postedLessonSlug) {
                $postedLesson = $courseLesson;
                break;
            }
        }
    }

    if (!redlabValidCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Sesioni i formularit skadoi. Rifresko faqen dhe provo përsëri.';
    } elseif (!$postedCourse || !$postedLesson) {
        http_response_code(404);
        $error = 'Mësimi nuk u gjet.';
    } elseif (isset($track[$postedCourseSlug])) {
        http_response_code(403);
        $error = 'Kalo mini-kuizin për të përfunduar ligjëratën.';
    } else {
        $isComplete = ($_POST['completed'] ?? '') === '1';
        redlabSetLessonComplete($pdo, $userId, $postedCourseSlug, $postedLessonSlug, $isComplete);
        $_SESSION['redlab_learning_flash'] = [
            'type' => 'success',
            'message' => $isComplete ? 'Mësimi u shënua i përfunduar.' : 'Statusi i mësimit u përditësua.',
        ];
        header('Location: ' . BASE_URL . '/pages/academy.php?course=' . rawurlencode($postedCourseSlug) . '&lesson=' . rawurlencode($postedLessonSlug));
        exit;
    }
}

$flash = $_SESSION['redlab_learning_flash'] ?? null;
unset($_SESSION['redlab_learning_flash']);
$allLessonCount = 0;
$allCompletedCount = 0;
foreach ($track as $slug => $item) {
    $allLessonCount += count($item['lessons']);
    foreach ($item['lessons'] as $itemLesson) {
        if (!empty($lessonProgress[$slug][$itemLesson['slug']])) {
            $allCompletedCount++;
        }
    }
}
$overallPercent = $allLessonCount > 0 ? (int) round(($allCompletedCount / $allLessonCount) * 100) : 0;
$pageTitle = 'Academy';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$categories = [];
foreach ($standaloneCourses as $item) {
    $categories[$item['category_slug']] = $item['category'];
}
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$filteredCourses = $standaloneCourses;
if ($selectedCategory !== '') {
    $filteredCourses = array_filter($standaloneCourses, static function ($item) use ($selectedCategory) {
        return $item['category_slug'] === $selectedCategory;
    });
}
?>

<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Hap menunë"><i class="fas fa-bars"></i></button>
            <h1 class="page-title">Academy</h1>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_URL ?>/pages/mission.php" class="btn btn-sm btn-outline"><i class="fas fa-crosshairs"></i> Mission</a>
        </div>
    </div>

    <div class="dashboard-container module-container">
        <?php if ($error): ?>
            <div class="alert alert-danger module-alert" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (is_array($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> module-alert" role="status"><?= htmlspecialchars($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($locked): ?>
            <a href="<?= BASE_URL ?>/pages/academy.php" class="module-back-link"><i class="fas fa-arrow-left"></i> Të gjitha nivelet</a>
            <section class="module-panel">
                <h2><?= htmlspecialchars($course['difficulty']) ?> · <?= htmlspecialchars($course['title']) ?></h2>
                <p>Kalo kuizin final të nivelit paraprak për të vazhduar.</p>
            </section>
        <?php elseif ($course && $lesson): ?>
            <?php
            $courseTotal = count($course['lessons']);
            $courseDone = 0;
            foreach ($course['lessons'] as $courseLesson) {
                if (!empty($lessonProgress[$courseSlug][$courseLesson['slug']])) {
                    $courseDone++;
                }
            }
            $coursePercent = $courseTotal > 0 ? (int) round(($courseDone / $courseTotal) * 100) : 0;
            $isLessonComplete = !empty($lessonProgress[$courseSlug][$lessonSlug]);
            $previousLesson = $course['lessons'][$lessonIndex - 1] ?? null;
            $nextLesson = $course['lessons'][$lessonIndex + 1] ?? null;
            ?>
            <a href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>" class="module-back-link"><i class="fas fa-arrow-left"></i> <?= htmlspecialchars($course['title']) ?></a>
            <header class="module-page-heading detail-heading academy-lesson-heading">
                <div>
                    <div class="module-eyebrow">ACADEMY · <?= htmlspecialchars(strtoupper($course['category'])) ?></div>
                    <h2><?= htmlspecialchars($lesson['title']) ?></h2>
                    <p><?= htmlspecialchars($course['title']) ?> <span class="heading-dot">·</span> Mësimi <?= $lessonIndex + 1 ?> nga <?= $courseTotal ?></p>
                </div>
                <span class="level-badge"><?= htmlspecialchars($course['difficulty']) ?></span>
            </header>

            <?php if (!$isTrack): ?>
            <div class="workspace-page-actions">
                <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/academy_quiz.php?kind=course&amp;slug=<?= rawurlencode($courseSlug) ?>">Kuizi i kursit</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/certificate.php?course=<?= rawurlencode($courseSlug) ?>">Certifikata</a>
            </div>
            <?php endif; ?>
            <div class="academy-lesson-layout">
                <div class="module-detail-main">
                    <section class="module-panel lesson-objectives-panel">
                        <div class="module-section-heading"><span class="section-index">01</span><div><h3>Objektivat e të nxënit</h3><p>Në fund të këtij mësimi do të mundesh të:</p></div></div>
                        <ul class="objective-list">
                            <?php foreach ($lesson['objectives'] as $objective): ?>
                                <li><i class="fas fa-check"></i><span><?= htmlspecialchars($objective) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>

                    <?php foreach ($lesson['sections'] as $index => $section): ?>
                        <section class="module-panel lesson-content-panel">
                            <div class="module-section-heading"><span class="section-index"><?= str_pad((string) ($index + 2), 2, '0', STR_PAD_LEFT) ?></span><div><h3><?= htmlspecialchars($section['heading']) ?></h3></div></div>
                            <p class="body-copy"><?= htmlspecialchars($section['body']) ?></p>
                        </section>
                    <?php endforeach; ?>

                    <section class="lesson-example">
                        <div class="example-label"><i class="fas fa-lightbulb"></i> Shembull praktik</div>
                        <h3><?= htmlspecialchars($lesson['example']['title']) ?></h3>
                        <p><?= htmlspecialchars($lesson['example']['body']) ?></p>
                    </section>

                    <?php if ($isTrack): ?>
                        <?php
                        $quizUrl = BASE_URL . '/pages/academy_quiz.php?kind=lesson&slug=' . rawurlencode($courseSlug) . '&lesson=' . rawurlencode($lessonSlug);
                        [$nonce, $questions] = redlabMakeQuizForm('lesson:' . $courseSlug . ':' . $lessonSlug, $lesson['questions'], 2);
                        ?>
                        <section id="mini-quiz" class="academy-lesson-check">
                            <h3>Mini-kuiz</h3>
                            <p><?= $isLessonComplete ? 'Ligjëratën e ke përfunduar. Mund ta përsëritësh kuizin.' : 'Përgjigju saktë në të dyja pyetjet për të përfunduar ligjëratën.' ?></p>
                            <?php require __DIR__ . '/../includes/academy-quiz-form.php'; ?>
                        </section>
                    <?php else: ?>
                    <section class="lesson-completion-bar">
                        <div><strong><?= $isLessonComplete ? 'Mësimi u përfundua' : 'Përfundove me këtë mësim?' ?></strong><span><?= $isLessonComplete ? 'Përparimi yt u ruajt në profil.' : 'Shënoje për të përditësuar progresin e kursit.' ?></span></div>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                            <input type="hidden" name="course_slug" value="<?= htmlspecialchars($courseSlug) ?>">
                            <input type="hidden" name="lesson_slug" value="<?= htmlspecialchars($lessonSlug) ?>">
                            <input type="hidden" name="completed" value="<?= $isLessonComplete ? '0' : '1' ?>">
                            <button type="submit" class="btn <?= $isLessonComplete ? 'btn-outline' : 'btn-primary' ?>"><i class="fas <?= $isLessonComplete ? 'fa-rotate-left' : 'fa-check' ?>"></i> <?= $isLessonComplete ? 'Rikthe statusin' : 'Shëno si të përfunduar' ?></button>
                        </form>
                    </section>

                    <?php endif; ?>

                    <?php foreach ($practiceBlocks as $blockNumber => $block): ?>
                        <?php if ($block['last'] === $lessonSlug): ?>
                            <section class="module-panel academy-practice-card">
                                <h3><span>Test praktik</span> <?= $blockNumber ?></h3>
                                <?php if ($block['ready']): ?>
                                    <a class="btn btn-outline" href="<?= htmlspecialchars($practiceUrl . $blockNumber) ?>">Fillo testin praktik</a>
                                <?php else: ?>
                                    <p>Përfundo mësimet e këtij blloku për të hapur testin praktik.</p>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <nav class="lesson-navigation" aria-label="Navigimi i mësimeve">
                        <?php if ($previousLesson): ?>
                            <a class="lesson-nav-link previous" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($previousLesson['slug']) ?>"><i class="fas fa-arrow-left"></i><span><small>Mësimi i kaluar</small><strong><?= htmlspecialchars($previousLesson['title']) ?></strong></span></a>
                        <?php else: ?>
                            <span class="lesson-nav-link previous is-disabled"><i class="fas fa-arrow-left"></i><span><small>Këtu nis kursi</small><strong>Mësimi i parë</strong></span></span>
                        <?php endif; ?>
                        <?php if ($nextLesson): ?>
                            <a class="lesson-nav-link next" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($nextLesson['slug']) ?>"><span><small>Mësimi i ardhshëm</small><strong><?= htmlspecialchars($nextLesson['title']) ?></strong></span><i class="fas fa-arrow-right"></i></a>
                        <?php else: ?>
                            <a class="lesson-nav-link next" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>"><span><small>Kursi u shqyrtua</small><strong><?= $isTrack ? 'Shiko kuizin final' : 'Kthehu te përmbledhja' ?></strong></span><i class="fas fa-arrow-right"></i></a>
                        <?php endif; ?>
                    </nav>
                </div>

                <aside class="module-detail-side">
                    <section class="module-panel course-progress-panel">
                        <div class="module-section-heading"><div><h3>Përparimi i kursit</h3><p><?= htmlspecialchars($course['title']) ?></p></div></div>
                        <div class="progress-copy"><strong><?= $coursePercent ?>%</strong><span><?= $courseDone ?> nga <?= $courseTotal ?> mësime</span></div>
                        <div class="progress-track" role="progressbar" aria-label="Përparimi i kursit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $coursePercent ?>"><span style="width: <?= $coursePercent ?>%"></span></div>
                    </section>
                    <section class="module-panel lesson-outline-panel">
                        <div class="module-section-heading"><div><h3>Përmbajtja</h3><p>Mësimet në këtë kurs</p></div></div>
                        <ol class="lesson-outline-list">
                            <?php foreach ($course['lessons'] as $index => $outlineLesson): ?>
                                <?php $outlineDone = !empty($lessonProgress[$courseSlug][$outlineLesson['slug']]); ?>
                                <li class="<?= $outlineLesson['slug'] === $lessonSlug ? 'current' : '' ?> <?= $outlineDone ? 'complete' : '' ?>">
                                    <a href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($outlineLesson['slug']) ?>">
                                        <span class="outline-index"><?= $outlineDone ? '<i class="fas fa-check"></i>' : str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                        <span><?= htmlspecialchars($outlineLesson['title']) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                </aside>
            </div>

        <?php elseif ($course): ?>
            <?php if (!$isTrack): ?>
            <div class="workspace-page-actions">
                <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/academy_quiz.php?kind=course&amp;slug=<?= rawurlencode($courseSlug) ?>">Kuizi i kursit</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/certificate.php?course=<?= rawurlencode($courseSlug) ?>">Certifikata</a>
            </div>
            <?php endif; ?>
            <?php
            $courseTotal = count($course['lessons']);
            $courseDone = 0;
            foreach ($course['lessons'] as $courseLesson) {
                if (!empty($lessonProgress[$courseSlug][$courseLesson['slug']])) {
                    $courseDone++;
                }
            }
            $coursePercent = $courseTotal > 0 ? (int) round(($courseDone / $courseTotal) * 100) : 0;
            ?>
            <a href="<?= BASE_URL ?>/pages/academy.php" class="module-back-link"><i class="fas fa-arrow-left"></i> Të gjitha kurset</a>
            <header class="module-page-heading detail-heading">
                <div>
                    <div class="module-eyebrow">LEARNING PATH · <?= htmlspecialchars(strtoupper($course['category'])) ?></div>
                    <h2><?= htmlspecialchars($course['title']) ?></h2>
                    <p><?= htmlspecialchars($course['description']) ?></p>
                </div>
                <span class="level-badge"><?= htmlspecialchars($course['difficulty']) ?></span>
            </header>

            <div class="course-summary-grid">
                <?php if ($isTrack): ?>
                <section class="module-panel course-intro-panel">
                    <div class="module-section-heading"><div><h3>Kuizi final</h3><p>Pyetje nga secila ligjëratë · Pragu 70%</p></div></div>
                    <?php if ($status['passed']): ?>
                        <p class="body-copy">E kalove këtë nivel.</p>
                        <a class="btn btn-primary" href="<?= htmlspecialchars($certificateUrl) ?>">Certifikata</a>
                        <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/academy.php">Shiko nivelet</a>
                    <?php elseif ($status['ready']): ?>
                        <a class="btn btn-primary" href="<?= htmlspecialchars($finalUrl) ?>">Fillo kuizin final</a>
                    <?php else: ?>
                        <p class="body-copy">Përfundo kuizet e ligjëratave për të hapur kuizin final.</p>
                        <a class="btn btn-primary" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&amp;lesson=<?= rawurlencode($status['resume']) ?>"><?= $courseDone ? 'Vazhdo kursin' : 'Fillo kursin' ?></a>
                    <?php endif; ?>
                </section>
                <?php else: ?>
                <section class="module-panel course-intro-panel">
                    <div class="module-section-heading"><span class="section-index">PATH</span><div><h3>Bazat e Sigurisë Kibernetike</h3><p>Learning path · Hyrje në tema praktike të sigurisë</p></div></div>
                    <p class="body-copy">Ndiq kursin sipas rendit të propozuar, puno me shembujt dhe ruaj mësimet që përfundon. Të tre kurset hyrëse janë të hapura për mësim të pavarur.</p>
                    <?php if ($courseSlug === 'cybersecurity-fundamentals'): ?>
                        <a href="<?= BASE_URL ?>/pages/academy_quiz.php?slug=cybersecurity-fundamentals" class="btn btn-outline"><i class="fas fa-list-check"></i> Hape kuizin hyrës</a>
                    <?php endif; ?>
                </section>
                <?php endif; ?>
                <section class="module-panel course-progress-panel">
                    <div class="module-section-heading"><div><h3>Përparimi yt</h3><p>Ruhet në profilin tënd</p></div></div>
                    <div class="progress-copy"><strong><?= $coursePercent ?>%</strong><span><?= $courseDone ?> nga <?= $courseTotal ?> mësime</span></div>
                    <div class="progress-track" role="progressbar" aria-label="Përparimi i kursit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $coursePercent ?>"><span style="width: <?= $coursePercent ?>%"></span></div>
                    <div class="course-meta-line"><span class="level-badge"><?= htmlspecialchars($course['difficulty']) ?></span><?php if (!$isTrack): ?><span><i class="far fa-clock"></i> <?= htmlspecialchars($course['duration']) ?></span><?php endif; ?></div>
                </section>
            </div>

            <div class="module-section-heading course-lessons-heading"><div><h3>Mësimet e kursit</h3><p><?= $courseTotal ?> mësime</p></div></div>
            <div class="course-lesson-list">
                <?php foreach ($course['lessons'] as $index => $courseLesson): ?>
                    <?php $lessonDone = !empty($lessonProgress[$courseSlug][$courseLesson['slug']]); ?>
                    <article class="course-lesson-row">
                        <span class="lesson-row-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div class="lesson-row-copy"><span class="lesson-row-label">MËSIM <?= $index + 1 ?> · <span><?= $lessonDone ? 'PËRFUNDUAR' : ($isTrack ? 'MINI-KUIZ' : 'RRETH 10 MINUTA') ?></span></span><h4><?= htmlspecialchars($courseLesson['title']) ?></h4><p><?= htmlspecialchars($courseLesson['objectives'][0]) ?></p></div>
                        <a href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($courseLesson['slug']) ?>" class="btn btn-sm <?= $lessonDone ? 'btn-outline' : 'btn-primary' ?>"><?= $lessonDone ? 'Rishiko' : 'Hape mësimin' ?> <i class="fas fa-arrow-right"></i></a>
                    </article>
                    <?php foreach ($practiceBlocks as $blockNumber => $block): ?>
                        <?php if ($block['last'] === $courseLesson['slug']): ?>
                            <article class="course-lesson-row academy-practice-card">
                                <span class="lesson-row-number"><i class="fas fa-list-check" aria-hidden="true"></i></span>
                                <div class="lesson-row-copy">
                                    <h4><span>Test praktik</span> <?= $blockNumber ?></h4>
                                    <p><?= $block['ready'] ? 'Përsërit temat e këtij blloku me pyetje të përziera.' : 'Përfundo mësimet e këtij blloku për të hapur testin praktik.' ?></p>
                                </div>
                                <?php if ($block['ready']): ?>
                                    <a class="btn btn-sm btn-outline" href="<?= htmlspecialchars($practiceUrl . $blockNumber) ?>">Fillo testin praktik</a>
                                <?php endif; ?>
                            </article>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <?php
            $pathPercent = $overallPercent;
            $courseIcons = [
                'cybersecurity-fundamentals' => 'fas fa-shield-halved',
                'network-security-fundamentals' => 'fas fa-network-wired',
                'cloud-security-fundamentals' => 'fas fa-cloud',
            ];
            ?>
            <header class="module-page-heading">
                <div>
                    <div class="module-eyebrow">REDLAB · LEARNING PATHS</div>
                    <h2>Academy</h2>
                    <p>Nis me Beginner dhe përparoji nivelet me ligjërata, shembuj praktikë dhe kuize.</p>
                </div>
                <div class="module-heading-meta"><span class="module-summary-count"><strong><?= $allCompletedCount ?></strong> / <?= $allLessonCount ?> mësime</span></div>
            </header>

            <section class="learning-path-strip academy-path-strip">
                <div class="path-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="path-copy"><span class="module-eyebrow">PROGRAMI I ACADEMY</span><h3>Bazat e Sigurisë Kibernetike</h3><p>Katër nivele me ligjërata, mini-kuize, teste praktike dhe provime finale.</p></div>
                <div class="path-progress-summary"><strong><?= $pathPercent ?>%</strong><span>përfunduar</span><div class="progress-track" role="progressbar" aria-label="Përparimi i learning path" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pathPercent ?>"><span style="width: <?= $pathPercent ?>%"></span></div></div>
            </section>

            <div class="learning-card-grid academy-track-grid">
                <?php foreach ($track as $slug => $level): ?>
                    <?php $levelStatus = $trackStatus[$slug]; ?>
                    <article class="learning-card academy-course-card">
                        <div class="learning-card-top">
                            <span class="card-icon"><i class="fas <?= $levelStatus['passed'] ? 'fa-check' : ($levelStatus['open'] ? 'fa-book-open' : 'fa-lock') ?>" aria-hidden="true"></i></span>
                            <span class="level-badge"><?= htmlspecialchars($level['difficulty']) ?></span>
                        </div>
                        <h3><?= htmlspecialchars($level['title']) ?></h3>
                        <p><?= htmlspecialchars($level['description']) ?></p>
                        <div class="card-progress-meta">
                            <span><?= $levelStatus['done'] ?> / <?= count($level['lessons']) ?> mësime</span>
                        </div>
                        <div class="learning-card-footer">
                            <?php if ($levelStatus['open']): ?>
                                <a class="text-link" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($slug) ?>"><?= $levelStatus['passed'] ? 'Përfunduar · Rishiko' : ($levelStatus['ready'] ? 'Shiko kuizin final' : ($levelStatus['done'] ? 'Vazhdo kursin' : 'Fillo kursin')) ?> <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                            <?php else: ?>
                                <span><?= htmlspecialchars($track[$level['prerequisite']]['difficulty']) ?> · <span>Kërkohet kuizi final</span></span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <details class="module-panel academy-extra-materials" id="materiale-shtese" <?= isset($_GET['category']) ? 'open' : '' ?>>
                <summary>Materiale shtesë</summary>
                <div class="module-section-heading course-lessons-heading"><div><h3>Kurset e pavarura</h3></div></div>
            <div class="module-filter-row" aria-label="Filtro sipas kategorisë">
                <a class="filter-chip <?= $selectedCategory === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/academy.php?category=#materiale-shtese">Të gjitha</a>
                <?php foreach ($categories as $categorySlug => $categoryName): ?>
                    <a class="filter-chip <?= $selectedCategory === $categorySlug ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/academy.php?category=<?= rawurlencode($categorySlug) ?>#materiale-shtese"><?= htmlspecialchars($categoryName) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="learning-card-grid">
                <?php foreach ($filteredCourses as $slug => $item): ?>
                    <?php
                    $done = 0;
                    foreach ($item['lessons'] as $itemLesson) {
                        if (!empty($lessonProgress[$slug][$itemLesson['slug']])) {
                            $done++;
                        }
                    }
                    $total = count($item['lessons']);
                    $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
                    ?>
                    <article class="learning-card academy-course-card">
                        <div class="learning-card-top"><span class="card-icon"><i class="<?= htmlspecialchars($courseIcons[$slug] ?? 'fas fa-book-open') ?>"></i></span><span class="level-badge"><?= htmlspecialchars($item['difficulty']) ?></span></div>
                        <div class="learning-card-meta"><span><?= htmlspecialchars($item['category']) ?></span><span><?= $total ?> mësime</span></div>
                        <h3><?= htmlspecialchars($item['title']) ?></h3>
                        <p><?= htmlspecialchars($item['description']) ?></p>
                        <div class="card-progress-meta"><span><?= $done ?> / <?= $total ?> mësime</span><span><?= $percent ?>%</span></div>
                        <div class="progress-track" role="progressbar" aria-label="Përparimi: <?= htmlspecialchars($item['title']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span style="width: <?= $percent ?>%"></span></div>
                        <div class="learning-card-footer"><span><i class="far fa-clock"></i> <?= htmlspecialchars($item['duration']) ?></span><a href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($slug) ?>" class="text-link"><span>Shiko kursin</span><i class="fas fa-arrow-right"></i></a></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <section class="academy-quiz-teaser">
                <div><span class="module-eyebrow">KONTROLL I SHKURTËR I NJOHURIVE</span><h3>Kuiz hyrës: bazat e sigurisë</h3><p>Pesë pyetje me alternativa për të kontrolluar njohuritë bazë.</p></div>
                <a href="<?= BASE_URL ?>/pages/academy_quiz.php?slug=cybersecurity-fundamentals" class="btn btn-outline">Hape kuizin <i class="fas fa-arrow-right"></i></a>
            </section>
            </details>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
