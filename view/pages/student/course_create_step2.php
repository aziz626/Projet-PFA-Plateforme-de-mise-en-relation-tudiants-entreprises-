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
$courseId = $_GET['id'] ?? 0;

if (!$courseId) {
    header("Location: courses.php?tab=mine");
    exit();
}

// Fetch current lessons to display them
$modules = getCourseCurriculum($cnx, $courseId);
$lessons = [];
if (!empty($modules)) {
    $lessons = $modules[0]['lessons'] ?? []; // assuming module 1 contains everything for now
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course — Step 2 — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
        .wizard-container { max-width: 800px; margin: 0 auto; background: var(--surface, #fff); border-radius: 30px; box-shadow: 0 15px 50px rgba(0,0,0,0.05); padding: 50px; border: 1px solid var(--border, #eee); }
        .w-input { width: 100%; padding: 12px 18px; border-radius: 12px; border: 2px solid var(--border, #eee); background: #fdfdfd; transition: 0.2s; font-size: 14px; }
        .w-input:focus { border-color: var(--accent, #00d2ff); outline: none; }
        label { display: block; font-weight: 700; font-size: 13px; margin-bottom: 8px; color: var(--text-muted, #666); }
        .btn-wizard-next { background: var(--accent, #00d2ff); color: #fff; border: none; padding: 14px 34px; border-radius: 16px; font-weight: 800; transition: 0.3s; }
        .btn-wizard-next:hover { transform: scale(1.03); filter: brightness(1.1); text-decoration: none; color: white; }
        
        .wizard-progress { display: flex; align-items: center; max-width: 800px; margin: 40px auto; }
        .wp-segment { display: flex; flex-direction: column; align-items: center; gap: 10px; flex-shrink: 0; }
        .wp-dot { width: 40px; height: 40px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #94a3b8; }
        .wp-label { font-size: 12px; font-weight: 700; color: #94a3b8; }
        .wp-connector { flex: 1; height: 3px; background: #e2e8f0; margin: 0 15px; margin-top: -24px; }
        .wp-segment.active .wp-dot { background: var(--accent, #00d2ff); color: #fff; box-shadow: 0 0 20px rgba(0,210,255,0.3); }
        .wp-segment.active .wp-label { color: var(--accent, #00d2ff); }
        .wp-segment.complete .wp-dot { background: #10b981; color: #fff; }
        .wp-segment.complete .wp-label { color: #10b981; }

        .curr-item { display: flex; align-items: center; gap: 15px; padding: 15px 20px; border-radius: 16px; background: #f8fafc; border: 1px solid var(--border, #eee); margin-bottom: 12px; }
        .curr-icon { width: 34px; height: 34px; border-radius: 10px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 16px; }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body style="background: #f8fafc; font-family: 'Sora', sans-serif;">
<?php require_once "components/navbar.php"; ?>

<main class="main-content">
    <div class="mb-4 d-flex align-items-center justify-content-between">
        <a href="courses.php?tab=mine" class="text-decoration-none fw-bold text-muted">← Exit Wizard</a>
        <div class="fw-bold opacity-50">Course Creator (No AJAX)</div>
    </div>

    <!-- WIZARD PROGRESS -->
    <div class="wizard-progress">
        <div class="wp-segment complete">
            <div class="wp-dot">✓</div>
            <div class="wp-label">Basic Info</div>
        </div>
        <div class="wp-connector" style="background:#10b981;"></div>
        <div class="wp-segment active">
            <div class="wp-dot">2</div>
            <div class="wp-label">Learning Content</div>
        </div>
        <div class="wp-connector"></div>
        <div class="wp-segment">
            <div class="wp-dot">3</div>
            <div class="wp-label">Final Examination</div>
        </div>
    </div>

    <div class="wizard-container">
        <div class="mb-5">
            <h2 class="fw-bold">Step 2: Knowledge Curriculum</h2>
            <p class="text-muted">Add texts, PDF documents, and video lessons for your students.</p>
        </div>
        
        <?php if (!empty($lessons)): ?>
            <div class="mb-5">
                <h5 class="fw-bold mb-3">Current Lessons (<?= count($lessons) ?>)</h5>
                <?php foreach ($lessons as $l): ?>
                    <?php if ($l['is_final']) continue; ?>
                    <div class="curr-item">
                        <div class="curr-icon">
                            <?php 
                                if($l['type'] === 'text') echo '<i class="bi bi-pencil-square"></i>'; 
                                elseif($l['type'] === 'pdf') echo '<i class="bi bi-file-earmark-text-fill"></i>'; 
                                elseif($l['type'] === 'video') echo '<i class="bi bi-camera-video-fill"></i>'; 
                                else echo '<i class="bi bi-books"></i>';
                            ?>
                        </div>
                        <div class="flex-grow-1 fw-bold"><?= htmlspecialchars($l['title']) ?></div>
                        <div class="text-muted small text-uppercase fw-bold"><?= htmlspecialchars($l['type']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 p-4 mb-5" style="background: #fafafa; border: 1px dashed #ccc !important;">
            <h5 class="fw-bold mb-4">+ Add New Lesson</h5>
            <form method="POST" action="../../../controller/action.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_lesson">
                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                <input type="hidden" name="redirect" value="course_create_step2.php?id=<?= $courseId ?>">
                
                <div class="mb-3">
                    <label>Lesson Title *</label>
                    <input type="text" name="lesson_title" class="w-input" required>
                </div>
                
                <div class="mb-3">
                    <label>Lesson Type *</label>
                    <select name="lesson_type" id="lesson_type" class="w-input" onchange="toggleFields()">
                        <option value="text">Text / Article</option>
                        <option value="pdf">PDF Document</option>
                        <option value="video">Video (Upload or Link)</option>
                    </select>
                </div>

                <div id="field_text" class="mb-3">
                    <label>Text Content *</label>
                    <textarea name="lesson_content" class="w-input" rows="5"></textarea>
                </div>

                <div id="field_pdf" class="mb-3" style="display:none;">
                    <label>Upload PDF *</label>
                    <input type="file" name="lesson_pdf" class="w-input" accept="application/pdf">
                </div>

                <div id="field_video" class="mb-3" style="display:none;">
                    <label>Video URL (YouTube/Vimeo) - OR Upload File below</label>
                    <input type="text" name="external_video_url" class="w-input mb-3" placeholder="https://...">
                    <label>Upload MP4 Video File</label>
                    <input type="file" name="lesson_video" class="w-input" accept="video/mp4">
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-dark px-4 py-2 fw-bold rounded-pill shadow-sm">Save This Lesson</button>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between pt-4 border-top">
            <a href="course_create.php" class="btn btn-light fw-bold px-4 py-3 rounded-pill text-muted">← Restart</a>
            <a href="course_create_step3.php?id=<?= $courseId ?>" class="btn-wizard-next">Proceed to Final Exam →</a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../../config/flash.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/student-core.js"></script>
<script src="js/modern-navbar.js"></script>
<script>
    function toggleFields() {
        const t = document.getElementById('lesson_type').value;
        document.getElementById('field_text').style.display = t === 'text' ? 'block' : 'none';
        document.getElementById('field_pdf').style.display = t === 'pdf' ? 'block' : 'none';
        document.getElementById('field_video').style.display = t === 'video' ? 'block' : 'none';
    }
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>

