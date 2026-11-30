<?php
/**
 * RedLab - Academy learning paths, courses and lessons
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/learning.php';

startSession();
requireLogin();

$pdo = getDBConnection();
$userId = (int) $_SESSION['user_id'];
$courses = redlabAcademyCatalog();
$courseSlug = trim((string) ($_GET['course'] ?? ''));
$course = $courses[$courseSlug] ?? null;
$lessonSlug = trim((string) ($_GET['lesson'] ?? ''));
$lesson = null;
$lessonIndex = -1;
$error = '';

if ($course && $lessonSlug !== '') {
    foreach ($course['lessons'] as $index => $courseLesson) {
        if ($courseLesson['slug'] === $lessonSlug) {
            $lesson = $courseLesson;
            $lessonIndex = $index;
            break;
        }
    }
    if (!$lesson) {
        $error = 'Lesson not found in this course.';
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
        $error = 'Form session expired. Refresh the page and try again.';
    } elseif (!$postedCourse || !$postedLesson) {
        http_response_code(404);
        $error = 'Lesson not found.';
    } else {
        $isComplete = ($_POST['completed'] ?? '') === '1';
        redlabSetLessonComplete($pdo, $userId, $postedCourseSlug, $postedLessonSlug, $isComplete);
        $_SESSION['redlab_learning_flash'] = [
            'type' => 'success',
            'message' => $isComplete ? 'Lesson marked as complete.' : 'Lesson status updated.',
        ];
        header('Location: ' . BASE_URL . '/pages/academy.php?course=' . rawurlencode($postedCourseSlug) . '&lesson=' . rawurlencode($postedLessonSlug));
        exit;
    }
}

$flash = $_SESSION['redlab_learning_flash'] ?? null;
unset($_SESSION['redlab_learning_flash']);
$lessonProgress = redlabLoadAcademyProgress($pdo, $userId);
$allLessonCount = 0;
$allCompletedCount = 0;
foreach ($courses as $slug => $item) {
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
foreach ($courses as $item) {
    $categories[$item['category_slug']] = $item['category'];
}
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$filteredCourses = $courses;
if ($selectedCategory !== '') {
    $filteredCourses = array_filter($courses, static function ($item) use ($selectedCategory) {
        return $item['category_slug'] === $selectedCategory;
    });
}
?>

<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu"><i class="fas fa-bars"></i></button>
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

        <?php if ($course && $lesson): ?>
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
                    <p><?= htmlspecialchars($course['title']) ?> <span class="heading-dot">·</span> Lesson <?= $lessonIndex + 1 ?> of <?= $courseTotal ?></p>
                </div>
                <span class="level-badge"><?= htmlspecialchars($course['difficulty']) ?></span>
            </header>

            <div class="academy-lesson-layout">
                <div class="module-detail-main">
                    <section class="module-panel lesson-objectives-panel">
                        <div class="module-section-heading"><span class="section-index">01</span><div><h3>Learning Objectives</h3><p>By the end of this lesson you will be able to:</p></div></div>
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
                        <div class="example-label"><i class="fas fa-lightbulb"></i> Practical Example</div>
                        <h3><?= htmlspecialchars($lesson['example']['title']) ?></h3>
                        <p><?= htmlspecialchars($lesson['example']['body']) ?></p>
                    </section>

                    <section class="lesson-completion-bar">
                        <div><strong><?= $isLessonComplete ? 'Lesson completed' : 'Finished this lesson?' ?></strong><span><?= $isLessonComplete ? 'Your progress is saved to your profile.' : 'Mark it complete to update your course progress.' ?></span></div>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
                            <input type="hidden" name="course_slug" value="<?= htmlspecialchars($courseSlug) ?>">
                            <input type="hidden" name="lesson_slug" value="<?= htmlspecialchars($lessonSlug) ?>">
                            <input type="hidden" name="completed" value="<?= $isLessonComplete ? '0' : '1' ?>">
                            <button type="submit" class="btn <?= $isLessonComplete ? 'btn-outline' : 'btn-primary' ?>"><i class="fas <?= $isLessonComplete ? 'fa-rotate-left' : 'fa-check' ?>"></i> <?= $isLessonComplete ? 'Reset status' : 'Mark as complete' ?></button>
                        </form>
                    </section>

                    <nav class="lesson-navigation" aria-label="Lesson navigation">
                        <?php if ($previousLesson): ?>
                            <a class="lesson-nav-link previous" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($previousLesson['slug']) ?>"><i class="fas fa-arrow-left"></i><span><small>Previous lesson</small><strong><?= htmlspecialchars($previousLesson['title']) ?></strong></span></a>
                        <?php else: ?>
                            <span class="lesson-nav-link previous is-disabled"><i class="fas fa-arrow-left"></i><span><small>Course start</small><strong>First lesson</strong></span></span>
                        <?php endif; ?>
                        <?php if ($nextLesson): ?>
                            <a class="lesson-nav-link next" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($nextLesson['slug']) ?>"><span><small>Next lesson</small><strong><?= htmlspecialchars($nextLesson['title']) ?></strong></span><i class="fas fa-arrow-right"></i></a>
                        <?php else: ?>
                            <a class="lesson-nav-link next" href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>"><span><small>Course reviewed</small><strong>Back to overview</strong></span><i class="fas fa-arrow-right"></i></a>
                        <?php endif; ?>
                    </nav>
                </div>

                <aside class="module-detail-side">
                    <section class="module-panel course-progress-panel">
                        <div class="module-section-heading"><div><h3>Course Progress</h3><p><?= htmlspecialchars($course['title']) ?></p></div></div>
                        <div class="progress-copy"><strong><?= $coursePercent ?>%</strong><span><?= $courseDone ?> of <?= $courseTotal ?> lessons</span></div>
                        <div class="progress-track" role="progressbar" aria-label="Course progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $coursePercent ?>"><span style="width: <?= $coursePercent ?>%"></span></div>
                    </section>
                    <section class="module-panel lesson-outline-panel">
                        <div class="module-section-heading"><div><h3>Contents</h3><p>Lessons in this course</p></div></div>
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
            <a href="<?= BASE_URL ?>/pages/academy.php" class="module-back-link"><i class="fas fa-arrow-left"></i> All courses</a>
            <header class="module-page-heading detail-heading">
                <div>
                    <div class="module-eyebrow">LEARNING PATH · <?= htmlspecialchars(strtoupper($course['category'])) ?></div>
                    <h2><?= htmlspecialchars($course['title']) ?></h2>
                    <p><?= htmlspecialchars($course['description']) ?></p>
                </div>
                <span class="level-badge"><?= htmlspecialchars($course['difficulty']) ?></span>
            </header>

            <div class="course-summary-grid">
                <section class="module-panel course-intro-panel">
                    <div class="module-section-heading"><span class="section-index">PATH</span><div><h3>Cybersecurity Foundations</h3><p>Learning path · Intro to practical security topics</p></div></div>
                    <p class="body-copy">Follow the lessons in order, work through the examples, and save completed lessons. All three introductory courses are open for self-paced study.</p>
                    <?php if ($courseSlug === 'cybersecurity-fundamentals'): ?>
                        <a href="<?= BASE_URL ?>/pages/academy_quiz.php" class="btn btn-outline"><i class="fas fa-list-check"></i> Open intro quiz</a>
                    <?php endif; ?>
                </section>
                <section class="module-panel course-progress-panel">
                    <div class="module-section-heading"><div><h3>Your Progress</h3><p>Saved to your profile</p></div></div>
                    <div class="progress-copy"><strong><?= $coursePercent ?>%</strong><span><?= $courseDone ?> of <?= $courseTotal ?> lessons</span></div>
                    <div class="progress-track" role="progressbar" aria-label="Course progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $coursePercent ?>"><span style="width: <?= $coursePercent ?>%"></span></div>
                    <div class="course-meta-line"><span class="level-badge"><?= htmlspecialchars($course['difficulty']) ?></span><span><i class="far fa-clock"></i> <?= htmlspecialchars($course['duration']) ?></span></div>
                </section>
            </div>

            <div class="module-section-heading course-lessons-heading"><div><h3>Course Lessons</h3><p><?= $courseTotal ?> introductory lessons · choose a lesson to begin</p></div></div>
            <div class="course-lesson-list">
                <?php foreach ($course['lessons'] as $index => $courseLesson): ?>
                    <?php $lessonDone = !empty($lessonProgress[$courseSlug][$courseLesson['slug']]); ?>
                    <article class="course-lesson-row">
                        <span class="lesson-row-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div class="lesson-row-copy"><span class="lesson-row-label">LESSON <?= $index + 1 ?> · <?= $lessonDone ? 'COMPLETED' : '~10 MIN' ?></span><h4><?= htmlspecialchars($courseLesson['title']) ?></h4><p><?= htmlspecialchars($courseLesson['objectives'][0]) ?></p></div>
                        <a href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($courseSlug) ?>&lesson=<?= rawurlencode($courseLesson['slug']) ?>" class="btn btn-sm <?= $lessonDone ? 'btn-outline' : 'btn-primary' ?>"><?= $lessonDone ? 'Review' : 'Open lesson' ?> <i class="fas fa-arrow-right"></i></a>
                    </article>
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
                    <p>Learn cybersecurity fundamentals with concise courses, practical examples, and saved progress.</p>
                </div>
                <div class="module-heading-meta"><span class="module-summary-count"><strong><?= $allCompletedCount ?></strong> / <?= $allLessonCount ?> lessons</span></div>
            </header>

            <section class="learning-path-strip academy-path-strip">
                <div class="path-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="path-copy"><span class="module-eyebrow">LEARNING PATH · SECURITY STARTER</span><h3>Cybersecurity Foundations</h3><p>Three introductory courses covering core concepts, networking, and cloud security.</p></div>
                <div class="path-progress-summary"><strong><?= $pathPercent ?>%</strong><span>completed</span><div class="progress-track" role="progressbar" aria-label="Learning path progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pathPercent ?>"><span style="width: <?= $pathPercent ?>%"></span></div></div>
            </section>

            <div class="module-filter-row" aria-label="Filter by category">
                <a class="filter-chip <?= $selectedCategory === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/academy.php">All</a>
                <?php foreach ($categories as $categorySlug => $categoryName): ?>
                    <a class="filter-chip <?= $selectedCategory === $categorySlug ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/academy.php?category=<?= rawurlencode($categorySlug) ?>"><?= htmlspecialchars($categoryName) ?></a>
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
                        <div class="learning-card-meta"><span><?= htmlspecialchars($item['category']) ?></span><span><?= $total ?> lessons</span></div>
                        <h3><?= htmlspecialchars($item['title']) ?></h3>
                        <p><?= htmlspecialchars($item['description']) ?></p>
                        <div class="card-progress-meta"><span><?= $done ?> / <?= $total ?> lessons</span><span><?= $percent ?>%</span></div>
                        <div class="progress-track" role="progressbar" aria-label="Progress: <?= htmlspecialchars($item['title']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span style="width: <?= $percent ?>%"></span></div>
                        <div class="learning-card-footer"><span><i class="far fa-clock"></i> <?= htmlspecialchars($item['duration']) ?></span><a href="<?= BASE_URL ?>/pages/academy.php?course=<?= rawurlencode($slug) ?>" class="text-link"><span>View course</span><i class="fas fa-arrow-right"></i></a></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <section class="academy-quiz-teaser">
                <div><span class="module-eyebrow">QUICK KNOWLEDGE CHECK</span><h3>Intro Quiz: Security Fundamentals</h3><p>Five multiple-choice questions with explanations for every answer.</p></div>
                <a href="<?= BASE_URL ?>/pages/academy_quiz.php" class="btn btn-outline">Open quiz <i class="fas fa-arrow-right"></i></a>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
