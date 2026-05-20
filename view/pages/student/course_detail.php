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
$courseId = $_GET['id'] ?? null;

if (!$courseId) {
    header("Location: courses.php");
    exit();
}

// Fetch course details
$course = getCourseDetails($cnx, $courseId);

if (!$course) {
    echo "Course not found.";
    exit();
}

// Check enrollment
$enrollment = checkEnrollment($cnx, $courseId, $userId);

// Fetch modules and lessons
$modules = getCourseCurriculum($cnx, $courseId);

$comp = 0; $level = "Bronze"; // Fallback
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="css/course_detail.css">
    <style>
        .type-pill { padding: 4px 10px; border-radius: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-left: auto; }
        .pill-video { background: #fee2e2; color: #dc2626; }
        .pill-text { background: #dcfce7; color: #16a34a; }
        .pill-quiz { background: #fef9c3; color: #ca8a04; }
        .pill-final { background: #ede9fe; color: #7c3aed; border: 1px solid #7c3aed; }
        .lesson-row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; transition: all 0.2s; text-decoration: none; color: inherit; }
        .lesson-row:hover { background: var(--bg-hover, #f8fafc); }
        .lesson-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="cd-wrapper py-5">
    <div class="container pb-5">
        <div class="row">
            <div class="col-lg-8">
                <div class="cd-badges mb-3">
                    <span class="cd-badge badge-cat"><?php echo htmlspecialchars($course['category']); ?></span>
                    <span class="cd-badge badge-lvl"><?php echo ucfirst($course['level']); ?></span>
                </div>
                <h1 class="display-4 fw-bold mb-4"><?php echo htmlspecialchars($course['title']); ?></h1>
                <p class="lead opacity-75 mb-5"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                
                <div class="cd-instructor d-flex align-items-center mb-5">
                    <div class="inst-avatar me-3" style="width: 50px; height: 50px; background: var(--accent); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800;">
                        <?php echo substr($course['creator_name'], 0, 1); ?>
                    </div>
                    <div class="inst-info">
                        <h4 class="mb-0 fs-5"><?php echo htmlspecialchars($course['creator_name']); ?></h4>
                        <p class="mb-0 text-muted">Course Creator • NextGen Mentor</p>
                    </div>
                </div>

                <div class="curriculum-wrap mt-5">
                    <h2 class="cd-section-title mb-4">Curriculum (<?php echo $course['total_lessons']; ?> Lessons)</h2>
                    
                    <?php if (empty($modules)): ?>
                        <div class="alert alert-info">No modules added yet.</div>
                    <?php else: ?>
                        <?php foreach($modules as $m): ?>
                            <div class="curriculum-item open mb-4">
                                <div class="ci-header p-4 border rounded-4 bg-white d-flex justify-content-between align-items-center">
                                    <div class="ci-title fw-bold"> <?php echo htmlspecialchars($m['title']); ?></div>
                                    <div class="ci-meta text-muted small"><?php echo count($m['lessons']); ?> lessons</div>
                                </div>
                                <div class="ci-lessons mt-3 ps-3">
                                    <?php foreach ($m['lessons'] as $l): ?>
                                        <?php 
                                            // Check icon
                                            $icon = 'fa-file-alt';
                                            if ($l['type'] === 'video') $icon = 'fa-play-circle';
                                            if ($l['type'] === 'quiz') $icon = 'fa-brain';
                                            $pillClass = "pill-" . $l['type'];
                                            if ($l['is_final']) { $pillClass = "pill-final"; $typeLabel = "Final Exam"; } 
                                            else { $typeLabel = $l['type']; }
                                        ?>
                                        <div class="lesson-row">
                                            <div class="lesson-icon"><i class="fas <?php echo $icon; ?>"></i></div>
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold"><?php echo htmlspecialchars($l['title']); ?></div>
                                            </div>
                                            <span class="type-pill <?php echo $pillClass; ?>"><?php echo $typeLabel; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <aside class="cd-sidebar p-4 rounded-4 border bg-white sticky-top" style="top: 100px;">
                    <div class="cd-thumb-wrap mb-4 rounded-4 overflow-hidden shadow-sm" style="height: 200px;">
                        <?php if ($course['thumbnail']): ?>
                            <img src="../../../../uploads/courses/<?php echo $course['thumbnail']; ?>" class="w-100 h-100 object-fit-cover">
                        <?php else: ?>
                            <div class="w-100 h-100 bg-secondary d-flex align-items-center justify-content-center text-white">No Preview</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="cd-price mb-3 display-6 fw-bold">
                        <?php echo ($course['price'] == 0) ? "<i class='bi bi-stars'></i> Free" : (number_format($course['price']) . " XP"); ?>
                    </div>

                    <?php if ($enrollment): ?>
                        <a href="lesson.php?course_id=<?php echo $courseId; ?>" class="btn btn-primary w-100 btn-lg rounded-pill py-3 fw-bold mb-4 shadow">Continue Learning</a>
                    <?php else: ?>
                        <form method="POST" action="../../../controller/action.php">
                            <input type="hidden" name="action" value="enroll">
                            <input type="hidden" name="redirect" value="course_detail.php?id=<?php echo $courseId; ?>">
                            <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                            <button type="submit" class="btn btn-primary w-100 btn-lg rounded-pill py-3 fw-bold mb-4 shadow">Enroll Now</button>
                        </form>
                    <?php endif; ?>

                    <div class="mb-3 fw-bold small text-uppercase opacity-50">Includes:</div>
                    <ul class="list-unstyled">
                        <li class="mb-2 small"><i class="fas fa-infinity me-2 text-primary"></i> Full lifetime access</li>
                        <li class="mb-2 small"><i class="fas fa-certificate me-2 text-primary"></i> Professional Certificate</li>
                        <li class="mb-2 small"><i class="fas fa-mobile-alt me-2 text-primary"></i> Access on mobile/desktop</li>
                    </ul>
                </aside>
            </div>
        </div>
    </div>
</main>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
