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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script>(function () { var t = localStorage.getItem('nextgen_theme') || 'original'; document.documentElement.setAttribute('data-theme', t); })();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course — Step 1 — NextGen</title>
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

        .btn-wizard-next {
            background: var(--accent, #00d2ff);
            color: #fff;
            border: none;
            padding: 14px 34px;
            border-radius: 16px;
            font-weight: 800;
            transition: 0.3s;
        }

        .btn-wizard-next:hover {
            transform: scale(1.03);
            filter: brightness(1.1);
        }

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
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>

<body style="background: #f8fafc; font-family: 'Sora', sans-serif;">
    <?php require_once "components/navbar.php"; ?>

    <main class="main-content">
        <div class="mb-4 d-flex align-items-center justify-content-between">
            <a href="courses.php?tab=mine" class="text-decoration-none fw-bold text-muted">← Exit Wizard</a>

        </div>

        <!-- WIZARD PROGRESS -->
        <div class="wizard-progress">
            <div class="wp-segment active">
                <div class="wp-dot">1</div>
                <div class="wp-label">Basic Info</div>
            </div>
            <div class="wp-connector"></div>
            <div class="wp-segment">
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
                <h2 class="fw-bold">Step 1: Course Foundation</h2>
                <p class="text-muted">Define the identity and requirements of your course.</p>
            </div>

            <form method="POST" action="../../../controller/action.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_course">

                <div class="mb-4">
                    <label>Course Thumbnail (Optional)</label>
                    <input type="file" name="thumbnail" class="w-input" accept="image/*">
                </div>

                <div class="mb-4">
                    <label>Course Title</label>
                    <input type="text" name="title" class="w-input" placeholder="e.g. Modern Web Development Mastery"
                        required maxlength="255">
                </div>

                <div class="mb-4">
                    <label>Short Description</label>
                    <textarea name="description" class="w-input" rows="4"
                        placeholder="Briefly explain what this course covers…" required></textarea>
                </div>

                <div class="row g-4 mb-5">
                    <div class="col-md-4">
                        <label>Category</label>
                        <select name="category" class="w-input">
                            <option>Frontend</option>
                            <option>Backend</option>
                            <option>Mobile</option>
                            <option>Data Science</option>
                            <option>Design</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Difficulty Level</label>
                        <select name="level" class="w-input">
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Required Rank</label>
                        <select name="min_rank" class="w-input">
                            <option value="Bronze">Bronze</option>
                            <option value="Silver">Silver</option>
                            <option value="Gold">Gold</option>
                            <option value="Platinum">Platinum</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn-wizard-next">Continue to Content →</button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once __DIR__ . '/../../../config/flash.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/student-core.js"></script>
    <script src="js/modern-navbar.js"></script>
    <script src="../shared/magic.js"></script>
</body>

</html>