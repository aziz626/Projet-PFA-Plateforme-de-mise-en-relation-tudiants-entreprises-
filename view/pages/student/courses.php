<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);
$studentId = $student['student_id'];

$allCourses = getAllCourses($cnx);
$enrolledCourses = getEnrolledCourses($cnx, $studentId);
$myCreatedCourses = getMyCreatedCourses($cnx, $userId);

// Get IDs of enrolled courses for quick lookup
$enrolledIds = array_map(function($c) { return $c['course_id']; }, $enrolledCourses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Hub — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="css/courses.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .course-status-badge { position: absolute; top: 10px; right: 10px; padding: 4px 12px; border-radius: 99px; font-size: 11px; font-weight: 700; z-index: 10; }
        .course-resubmit-link { font-size: 12px; color: #4f46e5; font-weight: 700; text-decoration: none; margin-top: 8px; display: block; }
    </style>
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content">
    <div class="courses-page">

        <div class="courses-hero">
            <div class="hero-text">
                <div class="hero-eyebrow">NextGen Academy</div>
                <h1 class="hero-title">Level up your career.</h1>
                <p class="hero-sub">Master in-demand skills with video lessons, readings, and quizzes. Earn certificates that employers trust.</p>
                <a href="course_create.php" class="hero-cta">+ Create a Course</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat"><div class="hero-stat-num"><?php echo count($allCourses); ?></div><div class="hero-stat-lbl">Courses</div></div>
                <div class="hero-stat"><div class="hero-stat-num"><?php echo count($enrolledCourses); ?></div><div class="hero-stat-lbl">Enrolled</div></div>
                <div class="hero-stat"><div class="hero-stat-num"><?php echo count($myCreatedCourses); ?></div><div class="hero-stat-lbl">Created</div></div>
            </div>
        </div>

        <div class="courses-toolbar">
            <div class="courses-search-wrap">
                <input type="text" id="courseSearch" class="courses-search" placeholder="Search courses…">
            </div>
            <div class="tab-pills">
                <div class="tab-pill active" data-tab="all">All Courses</div>
                <div class="tab-pill" data-tab="enrolled">My Learning</div>
                <div class="tab-pill" data-tab="mine">My Courses</div>
            </div>
        </div>

        <!-- Catalog -->
        <div id="section-all">
            <div class="courses-section-head">
                <div class="courses-section-title">Course Catalog</div>
                <div class="courses-count"><?php echo count($allCourses); ?> courses</div>
            </div>
            <div class="courses-grid" id="catalogGrid">
                <?php foreach($allCourses as $c): 
                    $isEnrolled = in_array($c['id'], $enrolledIds);
                ?>
                <a href="course_detail.php?id=<?php echo $c['id']; ?>" class="course-card" data-title="<?php echo htmlspecialchars(strtolower($c['title'])); ?>">
                    <div class="course-thumb">
                        <img src="<?php echo $c['thumbnail'] ? '../../../../uploads/courses/'.$c['thumbnail'] : 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&q=80'; ?>" alt="">
                        <div class="course-thumb-badges">
                            <?php if($isEnrolled): ?><span class="badge-enrolled">Enrolled</span><?php endif; ?>
                            <span class="badge-free"><?php echo $c['price'] == 0 ? 'Free' : 'Premium'; ?></span>
                        </div>
                    </div>
                    <div class="course-card-body">
                        <div class="course-cat-row"><span class="cc-category"><?php echo htmlspecialchars($c['category']); ?></span></div>
                        <div class="course-title"><?php echo htmlspecialchars($c['title']); ?></div>
                        <div class="course-footer">
                            <span style="font-size:12px;color:var(--text-muted)">by <?php echo htmlspecialchars($c['creator_name']); ?></span>
                            <?php if($isEnrolled): ?>
                                <button class="btn-course-action btn-course-continue">Continue →</button>
                            <?php else: ?>
                                <button class="btn-course-action btn-course-enroll">Enroll</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Enrolled -->
        <div id="section-enrolled" style="display:none">
            <div class="courses-section-head">
                <div class="courses-section-title">Continue Learning</div>
                <div class="courses-count"><?php echo count($enrolledCourses); ?> courses</div>
            </div>
            <div class="courses-grid">
                <?php foreach($enrolledCourses as $c): ?>
                <a href="course_detail.php?id=<?php echo $c['course_id']; ?>" class="course-card" data-title="<?php echo htmlspecialchars(strtolower($c['title'])); ?>">
                    <div class="course-thumb">
                        <img src="<?php echo $c['thumbnail'] ? '../../../../uploads/courses/'.$c['thumbnail'] : 'https://images.unsplash.com/photo-1621839673705-6617adf9e890?w=600&q=80'; ?>" alt="">
                    </div>
                    <div class="course-card-body">
                        <div class="course-title"><?php echo htmlspecialchars($c['title']); ?></div>
                        <div class="course-progress-label"><?php echo $c['progress']; ?>% complete</div>
                        <div class="course-progress-bar"><div class="course-progress-fill" style="width:<?php echo $c['progress']; ?>%"></div></div>
                        <button class="btn-course-action btn-course-continue">Continue →</button>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- My Created Courses -->
        <div id="section-mine" style="display:none">
            <div class="courses-section-head d-flex align-items-center justify-content-between mb-4">
                <div>
                    <div class="courses-section-title h4 fw-bold mb-1">Instructor Studio</div>
                    <div class="text-muted small">Manage your authored content and curriculum.</div>
                </div>
                <a href="course_create.php" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                    <i class="fas fa-plus me-2"></i> Create New Course
                </a>
            </div>

            <div class="courses-grid" id="mineGrid">
                <?php foreach($myCreatedCourses as $c): 
                    $statusConf = [
                      'pending'  => ['label' => '⏳ En attente', 'bg' => '#fef3c7', 'color' => '#d97706'],
                      'approved' => ['label' => '<i class="bi bi-check-circle-fill" style="color:#22c55e"></i> Publié',      'bg' => '#d1fae5', 'color' => '#059669'],
                      'rejected' => ['label' => '<i class="bi bi-x-circle-fill" style="color:#ef4444"></i> Refusé',      'bg' => '#fee2e2', 'color' => '#dc2626'],
                    ];
                    $sc = $statusConf[$c['status'] ?? 'pending'];
                ?>
                <div class="course-card" style="position: relative;" data-title="<?php echo htmlspecialchars(strtolower($c['title'])); ?>">
                    <div class="course-status-badge" style="background:<?= $sc['bg'] ?>; color:<?= $sc['color'] ?>;">
                        <?= $sc['label'] ?>
                    </div>
                    <div class="course-thumb">
                        <img src="<?php echo $c['thumbnail'] ? '../../../../uploads/courses/'.$c['thumbnail'] : 'https://images.unsplash.com/photo-1454165833767-027eece1593a?w=600&q=80'; ?>" alt="">
                    </div>
                    <div class="course-card-body">
                        <div class="course-cat-row mb-2">
                            <span class="cc-category text-primary fw-bold" style="font-size:10px; letter-spacing:1px;"><?php echo htmlspecialchars($c['category']); ?></span>
                        </div>
                        <div class="course-title h6 fw-bold mb-3"><?php echo htmlspecialchars($c['title']); ?></div>
                        <?php if($c['status'] === 'rejected'): ?>
                            <a href="course_create_step2.php?id=<?= $c['id'] ?>" class="course-resubmit-link">Modifier et resoumettre →</a>
                        <?php endif; ?>
                        
                        <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-auto">
                            <div class="text-muted small">
                                <i class="fas fa-book-open me-1"></i> <?php echo $c['total_lessons']; ?> Lessons
                            </div>
                            <div class="d-flex gap-2">
                                <a href="course_detail.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">View</a>
                                <button class="btn btn-sm btn-primary rounded-pill px-3">Edit</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if(empty($myCreatedCourses)): ?>
                    <div class="text-center py-5 w-100 col-span-full">
                        <div class="display-1 opacity-10 mb-3"><i class="bi bi-mortarboard-fill"></i></div>
                        <h5 class="fw-bold">No courses created yet</h5>
                        <p class="text-muted">Start sharing your knowledge with the community.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
<script src="../shared/search-client.js"></script>
<script>
    const tabs = document.querySelectorAll('.tab-pill');
    tabs.forEach(pill => {
        pill.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            pill.classList.add('active');
            const sections = ['section-all', 'section-enrolled', 'section-mine'];
            sections.forEach(s => document.getElementById(s).style.display = 'none');
            document.getElementById('section-' + pill.dataset.tab).style.display = 'block';
        });
    });

    // ── Python Search Engine — Courses page ──────────────────────────────
    // Connects #courseSearch to the Python TF-IDF engine.
    // Searches title, description, AND category (not just title).
    // Falls back to the previous title-only filter when the server is off.
    SearchClient.connect('courseSearch', null, {
        type:     'course',
        debounce: 280,
        onResults: function (results, total, query) {
            const cards = document.querySelectorAll('.course-card');
            if (!query) {
                // Empty query → restore all cards
                cards.forEach(c => c.style.display = '');
                return;
            }
            // Fallback: also try client-side title match in case API is off
            const hitIds = new Set(results.map(r => String(r.doc_id)));
            const q = query.toLowerCase();
            cards.forEach(card => {
                const titleAttr = card.getAttribute('data-title') || '';
                const visibleByApi = hitIds.size > 0 && hitIds.has(String(card.dataset.courseId || ''));
                const visibleByTitle = titleAttr.includes(q);
                card.style.display = (visibleByApi || (hitIds.size === 0 && visibleByTitle)) ? '' : 'none';
            });
        },
        onError: function () {
            // API unavailable — fall back to simple title filter
            const searchInput = document.getElementById('courseSearch');
            if (!searchInput) return;
            const query = searchInput.value.toLowerCase().trim();
            document.querySelectorAll('.course-card').forEach(card => {
                const title = card.getAttribute('data-title') || '';
                card.style.display = title.includes(query) ? '' : 'none';
            });
        },
    });
</script>
<script src="../shared/magic.js"></script>
</body>
</html>
