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

// Ensure Final Exam lesson exists
$req = $cnx->prepare("SELECT l.id FROM lessons l JOIN course_modules m ON l.module_id=m.id WHERE m.course_id=? AND l.is_final=1 LIMIT 1");
$req->execute([$courseId]);
$finalExamId = $req->fetchColumn();

if (!$finalExamId) {
    // Get module ID
    $mReq = $cnx->prepare("SELECT id FROM course_modules WHERE course_id=? LIMIT 1");
    $mReq->execute([$courseId]);
    $moduleId = $mReq->fetchColumn();

    if ($moduleId) {
        $finalExamId = AddLesson($cnx, $moduleId, "Final Certification Exam", "quiz", "", "", "", "");
        $cnx->prepare("UPDATE lessons SET is_final=1 WHERE id=?")->execute([$finalExamId]);
    }
}

// Fetch existing questions
$questions = [];
if ($finalExamId) {
    $qReq = $cnx->prepare("SELECT * FROM quiz_questions WHERE lesson_id=?");
    $qReq->execute([$finalExamId]);
    $questions = $qReq->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script>(function () { var t = localStorage.getItem('nextgen_theme') || 'original'; document.documentElement.setAttribute('data-theme', t); })();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course — Step 3 — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
        .wizard-container {
            max-width: 800px;
            margin: 0 auto;
            background: var(--surface, #fff);
            border-radius: 30px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.05);
            padding: 50px;
            border: 1px solid var(--border, #eee);
        }

        .w-input {
            width: 100%;
            padding: 12px 18px;
            border-radius: 12px;
            border: 2px solid var(--border, #eee);
            background: #fdfdfd;
            transition: 0.2s;
            font-size: 14px;
        }

        .w-input:focus {
            border-color: var(--accent, #00d2ff);
            outline: none;
        }

        label {
            display: block;
            font-weight: 700;
            font-size: 13px;
            margin-bottom: 8px;
            color: var(--text-muted, #666);
        }

        .btn-wizard-publish {
            background: #4f46e5;
            color: #fff;
            border: none;
            padding: 14px 44px;
            border-radius: 16px;
            font-weight: 800;
            transition: 0.3s;
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
            text-decoration: none;
            display: inline-block;
        }

        .btn-wizard-publish:hover {
            transform: scale(1.03);
            filter: brightness(1.1);
            color: #fff;
        }

        .review-notice {
            display: flex; align-items: flex-start; gap: 14px;
            background: #eff6ff; border: 2px solid #bfdbfe;
            border-radius: 16px; padding: 20px 24px;
            margin-bottom: 24px; font-size: 14px; color: #1e40af;
        }
        .rn-icon { font-size: 28px; flex-shrink: 0; }

        .wizard-progress {
            display: flex;
            align-items: center;
            max-width: 800px;
            margin: 40px auto;
        }

        .wp-segment {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .wp-dot {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: #94a3b8;
        }

        .wp-label {
            font-size: 12px;
            font-weight: 700;
            color: #94a3b8;
        }

        .wp-connector {
            flex: 1;
            height: 3px;
            background: #e2e8f0;
            margin: 0 15px;
            margin-top: -24px;
        }

        .wp-segment.active .wp-dot {
            background: var(--accent, #00d2ff);
            color: #fff;
            box-shadow: 0 0 20px rgba(0, 210, 255, 0.3);
        }

        .wp-segment.active .wp-label {
            color: var(--accent, #00d2ff);
        }

        .wp-segment.complete .wp-dot {
            background: #10b981;
            color: #fff;
        }

        .wp-segment.complete .wp-label {
            color: #10b981;
        }

        .exam-q-item {
            padding: 15px;
            background: #fff;
            border-radius: 12px;
            margin-bottom: 15px;
            border-left: 5px solid var(--accent, #00d2ff);
            border-top: 1px solid var(--border, #eee);
            border-right: 1px solid var(--border, #eee);
            border-bottom: 1px solid var(--border, #eee);
            font-size: 14px;
        }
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


        <div class="wizard-progress">
            <div class="wp-segment complete">
                <div class="wp-dot">✓</div>
                <div class="wp-label">Basic Info</div>
            </div>
            <div class="wp-connector" style="background:#10b981;"></div>
            <div class="wp-segment complete">
                <div class="wp-dot">✓</div>
                <div class="wp-label">Learning Content</div>
            </div>
            <div class="wp-connector" style="background:#10b981;"></div>
            <div class="wp-segment active">
                <div class="wp-dot">3</div>
                <div class="wp-label">Final Examination</div>
            </div>
        </div>

        <div class="wizard-container">
            <div class="mb-5 text-center">
                <h2 class="fw-bold">Step 3: Certification Exam</h2>
                <p class="text-muted">Construct the final quiz required for students to earn their certificate.</p>
            </div>

            <?php if (!empty($questions)): ?>
                <div class="mb-5">
                    <h5 class="fw-bold mb-3">Current Questions (<?= count($questions) ?>)</h5>
                    <?php foreach ($questions as $i => $q): ?>
                        <div class="exam-q-item">
                            <strong class="text-dark">Q<?= $i + 1 ?>:</strong> <?= htmlspecialchars($q['question']) ?>
                            <div class="text-muted small mt-1">
                                <span class="me-3 <?= $q['correct_option'] == 'a' ? 'text-success fw-bold' : '' ?>">A:
                                    <?= htmlspecialchars($q['option_a']) ?></span>
                                <span class="me-3 <?= $q['correct_option'] == 'b' ? 'text-success fw-bold' : '' ?>">B:
                                    <?= htmlspecialchars($q['option_b']) ?></span>
                                <?php if ($q['option_c']): ?>
                                    <span class="me-3 <?= $q['correct_option'] == 'c' ? 'text-success fw-bold' : '' ?>">C:
                                        <?= htmlspecialchars($q['option_c']) ?></span>
                                <?php endif; ?>
                                <?php if ($q['option_d']): ?>
                                    <span class="<?= $q['correct_option'] == 'd' ? 'text-success fw-bold' : '' ?>">D:
                                        <?= htmlspecialchars($q['option_d']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4 p-4 mb-5"
                style="background: #fafafa; border: 1px dashed #ccc !important;">
                <h5 class="fw-bold mb-4">+ Add New Question</h5>
                <form method="POST" action="../../../controller/action.php">
                    <input type="hidden" name="action" value="save_quiz">
                    <input type="hidden" name="lesson_id" value="<?= $finalExamId ?>">
                    <input type="hidden" name="redirect" value="course_create_step3.php?id=<?= $courseId ?>">

                    <div class="mb-3">
                        <label>Question Text *</label>
                        <input type="text" name="question" class="w-input" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label>Option A *</label>
                            <input type="text" name="option_a" class="w-input" required>
                        </div>
                        <div class="col-md-6">
                            <label>Option B *</label>
                            <input type="text" name="option_b" class="w-input" required>
                        </div>
                        <div class="col-md-6">
                            <label>Option C (Optional)</label>
                            <input type="text" name="option_c" class="w-input">
                        </div>
                        <div class="col-md-6">
                            <label>Option D (Optional)</label>
                            <input type="text" name="option_d" class="w-input">
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <span class="small fw-bold text-muted">Correct Option: </span>
                        <select name="correct" class="form-select form-select-sm"
                            style="width:100px; padding:10px; border-radius:10px;">
                            <option value="a">A</option>
                            <option value="b">B</option>
                            <option value="c">C</option>
                            <option value="d">D</option>
                        </select>
                        <button type="submit" class="btn btn-dark px-4 py-2 fw-bold rounded-pill shadow-sm ms-auto">+
                            Add Question</button>
                    </div>
                </form>
            </div>

            <div class="d-flex justify-content-between pt-4 border-top">
                <a href="course_create_step2.php?id=<?= $courseId ?>"
                    class="btn btn-light fw-bold px-4 py-3 rounded-pill text-muted">← Back to Lessons</a>

                <form method="POST" action="../../../controller/action.php" style="margin:0;">
                    <div class="review-notice">
                        <div class="rn-icon">⏳</div>
                        <div>
                            <strong>Validation requise</strong><br>
                            <span>Votre cours sera examiné par un admin avant d'être publié. Vous recevrez une notification.</span>
                        </div>
                    </div>
                    <input type="hidden" name="action" value="publish_course">
                    <input type="hidden" name="course_id" value="<?= $courseId ?>">
                    <input type="hidden" name="redirect" value="course_detail.php?id=<?= $courseId ?>">
                    <button type="submit" class="btn-wizard-publish">Submit for Review ✉️</button>
                </form>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../../../config/flash.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/student-core.js"></script>
    <script src="js/modern-navbar.js"></script>
    <script src="../shared/magic.js"></script>
</body>

</html>
