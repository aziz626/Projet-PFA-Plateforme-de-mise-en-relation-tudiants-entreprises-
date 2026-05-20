<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);
$courseId = $_GET['course_id'] ?? null;
$activeLessonId = $_GET['lesson_id'] ?? null;

if (!$courseId) {
    header("Location: courses.php");
    exit();
}

$course = getCourseDetails($cnx, $courseId);
if (!$course) {
    echo "Course not found.";
    exit();
}

$modules = getCourseCurriculum($cnx, $courseId);
$lessons = [];
foreach ($modules as $m)
    $lessons = array_merge($lessons, $m['lessons']);

if (empty($lessons)) {
    echo "This course has no lessons yet.";
    exit();
}

if (!$activeLessonId) {
    $activeLessonId = $lessons[0]['id'];
}

$activeLesson = getLessonDetails($cnx, $activeLessonId);
if (!$activeLesson) {
    echo "Lesson not found.";
    exit();
}

$enrollment = checkEnrollment($cnx, $courseId, $userId);
if (!$enrollment) {
    echo "You must be enrolled to view this lesson.";
    exit();
}

$questions = [];
if ($activeLesson['type'] === 'quiz') {
    $questions = getQuizQuestions($cnx, $activeLessonId);
}

// Nav logic
$currIdx = -1;
foreach ($lessons as $i => $l)
    if ($l['id'] == $activeLessonId)
        $currIdx = $i;
$prevId = ($currIdx > 0) ? $lessons[$currIdx - 1]['id'] : null;
$nextId = ($currIdx < count($lessons) - 1) ? $lessons[$currIdx + 1]['id'] : null;
$lessonNum = $currIdx + 1;
$totalLessons = count($lessons);
$progress = $enrollment['progress'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script>(function () { var t = localStorage.getItem('nextgen_theme') || 'original'; document.documentElement.setAttribute('data-theme', t); })();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($activeLesson['title']); ?> — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Sora', sans-serif;
            background: #0a0e1a;
            color: #e2e8f0;
            overflow: hidden;
        }

        .lesson-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            height: calc(100vh - 72px);
            margin-top: 72px;
        }

        /* ── SIDEBAR ── */
        .l-sidebar {
            background: #0f1525;
            border-right: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .l-sidebar-head {
            padding: 24px 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .l-sidebar-head h6 {
            font-size: 14px;
            font-weight: 700;
            color: #f0f4ff;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .l-sidebar-head .meta {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.35);
            margin-bottom: 14px;
        }

        .l-prog-wrap {
            height: 5px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 10px;
            overflow: hidden;
        }

        .l-prog-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981, #34d399);
            border-radius: 10px;
            transition: width 0.5s;
        }

        .l-prog-label {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.4);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .l-sidebar-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
        }

        .l-sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .l-sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .l-mod-label {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255, 255, 255, 0.25);
            padding: 12px 12px 6px;
        }

        .l-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 10px;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.5);
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
            margin-bottom: 2px;
            border: 1px solid transparent;
        }

        .l-item:hover {
            background: rgba(99, 130, 250, 0.06);
            color: #c7d2fe;
        }

        .l-item.active {
            background: rgba(99, 130, 250, 0.1);
            color: #818cf8;
            border-color: rgba(99, 130, 250, 0.2);
            font-weight: 700;
        }

        .l-item-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex-shrink: 0;
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.03);
        }

        .l-item.active .l-item-icon {
            background: rgba(99, 130, 250, 0.2);
            border-color: #818cf8;
            color: #a5b4fc;
        }

        /* ── CONTENT ── */
        .l-content {
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .l-content::-webkit-scrollbar {
            width: 6px;
        }

        .l-content::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 6px;
        }

        .l-content-inner {
            flex: 1;
            max-width: 820px;
            margin: 0 auto;
            padding: 40px 48px;
            width: 100%;
        }

        .l-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.3);
            margin-bottom: 20px;
        }

        .l-breadcrumb a {
            color: #818cf8;
            text-decoration: none;
        }

        .l-breadcrumb a:hover {
            text-decoration: underline;
        }

        .l-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #818cf8;
            background: rgba(99, 130, 250, 0.1);
            padding: 5px 14px;
            border-radius: 20px;
            margin-bottom: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .l-title {
            font-size: clamp(24px, 3vw, 30px);
            font-weight: 800;
            letter-spacing: -0.03em;
            color: #f0f4ff;
            margin-bottom: 32px;
            line-height: 1.2;
        }

        /* Video */
        .l-video-wrap {
            aspect-ratio: 16/9;
            background: #000;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 32px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .l-video-wrap video,
        .l-video-wrap iframe {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Text */
        .l-text-body {
            font-size: 15px;
            line-height: 1.9;
            color: rgba(240, 244, 255, 0.8);
        }

        .l-text-body p {
            margin-bottom: 16px;
        }

        .l-text-body strong {
            color: #f0f4ff;
        }

        /* PDF */
        .l-pdf-wrap {
            height: 600px;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.06);
            margin-bottom: 32px;
        }

        .l-pdf-wrap iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Quiz */
        .q-item {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 16px;
        }

        .q-text {
            font-size: 15px;
            font-weight: 600;
            color: #f0f4ff;
            margin-bottom: 16px;
        }

        .q-opt {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 8px;
            cursor: pointer;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            transition: all 0.2s;
        }

        .q-opt:hover {
            border-color: rgba(99, 130, 250, 0.3);
            background: rgba(99, 130, 250, 0.05);
        }

        .q-opt.selected {
            border-color: #818cf8;
            background: rgba(99, 130, 250, 0.1);
            color: #c7d2fe;
        }

        .q-opt input[type="radio"] {
            accent-color: #818cf8;
        }

        /* ── BOTTOM NAV ── */
        .l-bottom-nav {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding: 20px 48px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 820px;
            margin: 0 auto;
            width: 100%;
        }

        .btn-l-prev {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            background: transparent;
            transition: all 0.2s;
            cursor: pointer;
            font-family: 'Sora', sans-serif;
        }

        .btn-l-prev:hover {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.2);
            color: #f0f4ff;
        }

        .btn-l-prev.disabled {
            opacity: 0.25;
            pointer-events: none;
        }

        .btn-l-complete {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 13px 28px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-family: 'Sora', sans-serif;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.25);
            transition: all 0.25s;
        }

        .btn-l-complete:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 30px rgba(16, 185, 129, 0.35);
        }

        .btn-l-finish {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.25);
        }

        .btn-l-finish:hover {
            box-shadow: 0 8px 30px rgba(245, 158, 11, 0.35);
        }

        .btn-quiz-submit {
            width: 100%;
            padding: 16px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-family: 'Sora', sans-serif;
            background: linear-gradient(135deg, #818cf8, #6366f1);
            color: #fff;
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.3);
            margin-top: 16px;
            transition: all 0.25s;
        }

        .btn-quiz-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 30px rgba(99, 102, 241, 0.4);
        }

        .empty-msg {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: rgba(255, 255, 255, 0.3);
            font-size: 14px;
        }

        @media (max-width: 900px) {
            .lesson-layout {
                grid-template-columns: 1fr;
            }

            .l-sidebar {
                display: none;
            }

            .l-content-inner,
            .l-bottom-nav {
                padding-left: 20px;
                padding-right: 20px;
            }
        }
    </style>
</head>

<body>
    <?php require_once "components/navbar.php"; ?>

    <main class="lesson-layout">
        <!-- SIDEBAR -->
        <aside class="l-sidebar">
            <div class="l-sidebar-head">
                <h6><?php echo htmlspecialchars($course['title']); ?></h6>
                <div class="meta">Lesson <?php echo $lessonNum; ?> of <?php echo $totalLessons; ?></div>
                <div class="l-prog-label">
                    <span>Progress</span>
                    <span><?php echo $progress; ?>%</span>
                </div>
                <div class="l-prog-wrap">
                    <div class="l-prog-fill" style="width: <?php echo $progress; ?>%"></div>
                </div>
            </div>
            <div class="l-sidebar-scroll">
                <?php foreach ($modules as $m): ?>
                    <div class="l-mod-label"><?php echo htmlspecialchars($m['title']); ?></div>
                    <?php foreach ($m['lessons'] as $l): ?>
                        <a href="?course_id=<?php echo $courseId; ?>&lesson_id=<?php echo $l['id']; ?>"
                            class="l-item <?php echo ($activeLessonId == $l['id']) ? 'active' : ''; ?>">
                            <div class="l-item-icon">
                                <?php if ($l['type'] === 'video')
                                    echo '<i class="bi bi-play-fill"></i>'; ?>
                                <?php if ($l['type'] === 'text')
                                    echo '<i class="bi bi-file-text"></i>'; ?>
                                <?php if ($l['type'] === 'quiz')
                                    echo '<i class="bi bi-patch-question"></i>'; ?>
                                <?php if ($l['is_final'])
                                    echo '<i class="bi bi-mortarboard-fill"></i>'; ?>
                            </div>
                            <span><?php echo htmlspecialchars($l['title']); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </aside>

        <!-- CONTENT -->
        <div class="l-content">
            <div class="l-content-inner">
                <div class="l-breadcrumb">
                    <a href="courses.php?tab=enrolled">Courses</a>
                    <span>›</span>
                    <a
                        href="course_detail.php?id=<?php echo $courseId; ?>"><?php echo htmlspecialchars($course['title']); ?></a>
                    <span>›</span>
                    <span
                        style="color:rgba(255,255,255,0.5)"><?php echo htmlspecialchars($activeLesson['title']); ?></span>
                </div>

                <div class="l-badge">
                    <?php
                    $typeIcon = ['video' => 'bi-play-circle', 'text' => 'bi-file-text', 'quiz' => 'bi-patch-question', 'pdf' => 'bi-file-pdf'];
                    $typeLabel = ['video' => 'Video', 'text' => 'Lesson', 'quiz' => 'Quiz', 'pdf' => 'Document'];
                    $t = $activeLesson['type'];
                    ?>
                    <i class="bi <?php echo $typeIcon[$t] ?? 'bi-book'; ?>"></i>
                    <?php echo $typeLabel[$t] ?? 'Lesson'; ?> <?php echo $lessonNum; ?> / <?php echo $totalLessons; ?>
                </div>

                <h1 class="l-title"><?php echo htmlspecialchars($activeLesson['title']); ?></h1>

                <?php if ($t === 'video'): ?>
                    <div class="l-video-wrap">
                        <?php if ($activeLesson['video_url']): ?>
                            <video controls>
                                <source src="../../../../uploads/videos/<?php echo $activeLesson['video_url']; ?>"
                                    type="video/mp4">
                            </video>
                        <?php elseif ($activeLesson['external_video_url']): ?>
                            <?php
                            $vUrl = $activeLesson['external_video_url'];
                            if (strpos($vUrl, 'youtube.com') !== false || strpos($vUrl, 'youtu.be') !== false) {
                                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $vUrl, $match);
                                $vId = $match[1] ?? '';
                                echo '<iframe src="https://www.youtube.com/embed/' . $vId . '" allowfullscreen></iframe>';
                            } else {
                                echo '<iframe src="' . htmlspecialchars($vUrl) . '" allowfullscreen></iframe>';
                            }
                            ?>
                        <?php else: ?>
                            <div class="empty-msg">Video content not configured.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($t === 'text'): ?>
                    <div class="l-text-body"><?php echo $activeLesson['content']; ?></div>
                <?php endif; ?>

                <?php if ($t === 'pdf'): ?>
                    <div class="l-pdf-wrap">
                        <?php if ($activeLesson['pdf_url']): ?>
                            <iframe src="../../../../uploads/cvs/<?php echo $activeLesson['pdf_url']; ?>"></iframe>
                        <?php else: ?>
                            <div class="empty-msg">PDF not found.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($t === 'quiz'): ?>
                    <?php if (empty($questions)): ?>
                        <div class="q-item">
                            <p class="empty-msg">No questions added to this quiz.</p>
                        </div>
                    <?php else: ?>
                        <form id="activeQuizForm" method="POST" action="../../../controller/action.php">
                            <input type="hidden" name="action" value="submit_quiz">
                            <input type="hidden" name="lesson_id" value="<?php echo $activeLessonId; ?>">
                            <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                            <input type="hidden" name="redirect"
                                value="lesson.php?course_id=<?php echo $courseId; ?>&lesson_id=<?php echo $activeLessonId; ?>">
                            <?php foreach ($questions as $qi => $q): ?>
                                <div class="q-item">
                                    <div class="q-text"><?php echo ($qi + 1) . '. ' . htmlspecialchars($q['question']); ?></div>
                                    <?php foreach (['a', 'b', 'c', 'd'] as $opt): ?>
                                        <?php if (!empty($q['option_' . $opt])): ?>
                                            <label class="q-opt">
                                                <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="<?php echo $opt; ?>"
                                                    required>
                                                <?php echo htmlspecialchars($q['option_' . $opt]); ?>
                                            </label>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                            <button type="submit" class="btn-quiz-submit">
                                <i class="bi bi-check2-circle"></i> Submit Quiz
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- BOTTOM NAV -->
            <div class="l-bottom-nav">
                <a href="<?php echo $prevId ? "?course_id=$courseId&lesson_id=$prevId" : "#"; ?>"
                    class="btn-l-prev <?php echo !$prevId ? 'disabled' : ''; ?>">
                    <i class="bi bi-arrow-left"></i> Previous
                </a>

                <form method="POST" action="../../../controller/action.php" style="margin:0">
                    <input type="hidden" name="action" value="complete_lesson">
                    <input type="hidden" name="lesson_id" value="<?php echo $activeLessonId; ?>">
                    <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                    <input type="hidden" name="redirect"
                        value="<?php echo $nextId ? "lesson.php?course_id=$courseId&lesson_id=$nextId" : "courses.php?tab=enrolled"; ?>">

                    <?php if ($nextId): ?>
                        <button type="submit" class="btn-l-complete">
                            Complete & Next <i class="bi bi-arrow-right"></i>
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn-l-complete btn-l-finish">
                            <i class="bi bi-trophy-fill"></i> Finish Course
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../../../config/flash.php'; ?>

    <script src="js/student-core.js"></script>
    <script src="js/components.js"></script>
    <script src="js/modern-navbar.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.q-opt').forEach(opt => {
                opt.addEventListener('click', () => {
                    const radio = opt.querySelector('input');
                    const name = radio.name;
                    document.querySelectorAll(`input[name="${name}"]`).forEach(r => r.closest('.q-opt').classList.remove('selected'));
                    opt.classList.add('selected');
                });
            });
        });
    </script>
</body>

</html>