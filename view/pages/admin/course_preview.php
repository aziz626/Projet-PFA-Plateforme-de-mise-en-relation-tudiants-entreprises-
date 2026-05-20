<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');
require_once('../../../controller/traitement.php');

$courseId = $_GET['id'] ?? null;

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
$page_title = "Preview: " . htmlspecialchars($course['title']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/shared.css">
    <link rel="stylesheet" href="css/courses.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .preview-container { padding: 30px; }
        .preview-header { display: flex; gap: 30px; margin-bottom: 40px; background: #fff; padding: 30px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .preview-thumb { width: 300px; height: 200px; border-radius: 12px; object-fit: cover; }
        .preview-info { flex: 1; }
        .preview-title { font-size: 2rem; font-weight: 700; color: #0f172a; margin-bottom: 10px; }
        .preview-meta { display: flex; gap: 15px; margin-bottom: 20px; font-size: 0.9rem; color: #64748b; }
        .preview-desc { color: #334155; line-height: 1.6; margin-bottom: 20px; }
        .preview-actions { display: flex; gap: 15px; margin-top: 20px; }
        .btn-approve { background: #10b981; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-approve:hover { background: #059669; color: white; }
        .btn-reject { background: #ef4444; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-reject:hover { background: #dc2626; color: white; }
        
        .curriculum-wrap { background: #fff; padding: 30px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .curriculum-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 20px; color: #0f172a; }
        .module-card { border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 20px; overflow: hidden; }
        .module-header { background: #f8fafc; padding: 15px 20px; font-weight: 600; border-bottom: 1px solid #e2e8f0; }
        .lesson-list { padding: 10px 20px; }
        .lesson-item { display: flex; align-items: center; justify-content: space-between; padding: 15px 0; border-bottom: 1px solid #f1f5f9; text-decoration: none; color: inherit; }
        .lesson-item:last-child { border-bottom: none; }
        .lesson-item:hover { background: #f8fafc; margin: 0 -20px; padding: 15px 20px; }
        .lesson-icon { width: 32px; height: 32px; background: #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 15px; color: #64748b; }
        .type-pill { padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .pill-video { background: #fee2e2; color: #dc2626; }
        .pill-text { background: #dcfce7; color: #16a34a; }
        .pill-pdf { background: #ffedd5; color: #ea580c; }
        .pill-exam { background: #ede9fe; color: #7c3aed; }
        
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
    </style>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="preview-container">
            <a href="courses.php" style="color: #64748b; text-decoration: none; display: inline-block; margin-bottom: 20px;">
                <i class="fas fa-arrow-left"></i> Back to Courses
            </a>
            
            <div class="preview-header">
                <?php if ($course['thumbnail']): ?>
                    <img src="/prjpfa/uploads/courses/<?= htmlspecialchars($course['thumbnail']) ?>" class="preview-thumb">
                <?php else: ?>
                    <div class="preview-thumb" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; color: #64748b;">No Thumbnail</div>
                <?php endif; ?>
                
                <div class="preview-info">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <h1 class="preview-title"><?= htmlspecialchars($course['title']) ?></h1>
                        <?php if ($course['status'] === 'pending'): ?>
                            <span class="status-badge" style="background:#fef3c7;color:#d97706;">⏳ Pending</span>
                        <?php elseif ($course['status'] === 'approved' || $course['status'] === 'published'): ?>
                            <span class="status-badge" style="background:#d1fae5;color:#059669;"><i class="bi bi-check-circle-fill"></i> Approved</span>
                        <?php else: ?>
                            <span class="status-badge" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-x-circle-fill"></i> Rejected</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="preview-meta">
                        <span><i class="fas fa-user"></i> <?= htmlspecialchars($course['creator_name']) ?></span>
                        <span><i class="fas fa-tag"></i> <?= htmlspecialchars($course['category']) ?></span>
                        <span><i class="fas fa-signal"></i> <?= ucfirst(htmlspecialchars($course['level'])) ?></span>
                        <span><i class="fas fa-coins"></i> <?= $course['price'] == 0 ? 'Free' : $course['price'] . ' XP' ?></span>
                    </div>
                    
                    <div class="preview-desc">
                        <?= nl2br(htmlspecialchars($course['description'])) ?>
                    </div>
                    
                    <div class="preview-actions">
                        <?php if ($course['status'] === 'pending' || $course['status'] === 'rejected'): ?>
                            <form action="action.php" method="POST" style="display: inline;">
                                <input type="hidden" name="admin_action" value="approve_course">
                                <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                <input type="hidden" name="redirect" value="course_preview.php?id=<?= $course['id'] ?>">
                                <button type="submit" class="btn-approve"><i class="fas fa-check"></i> Approve Course</button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if ($course['status'] === 'pending' || $course['status'] === 'approved' || $course['status'] === 'published'): ?>
                            <form action="action.php" method="POST" style="display: inline;" onsubmit="return prompt('Reason for rejection:') != null;">
                                <input type="hidden" name="admin_action" value="reject_course">
                                <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                <input type="hidden" name="redirect" value="course_preview.php?id=<?= $course['id'] ?>">
                                <!-- We should ideally use JS for reason, but for simplicity we rely on the prompt if needed, or pass a default reason -->
                                <input type="hidden" name="reason" value="Non conforme (Admin preview)">
                                <button type="submit" class="btn-reject"><i class="fas fa-times"></i> Reject Course</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="curriculum-wrap">
                <h2 class="curriculum-title">Curriculum Preview</h2>
                <?php if (empty($modules)): ?>
                    <p style="color: #64748b;">No modules found for this course.</p>
                <?php else: ?>
                    <?php foreach ($modules as $m): ?>
                        <div class="module-card">
                            <div class="module-header">
                                <?= htmlspecialchars($m['title']) ?>
                            </div>
                            <div class="lesson-list">
                                <?php foreach ($m['lessons'] as $l): ?>
                                    <a href="lesson_preview.php?id=<?= $l['id'] ?>" class="lesson-item">
                                        <div style="display: flex; align-items: center;">
                                            <div class="lesson-icon">
                                                <?php
                                                    if ($l['type'] === 'video') echo '<i class="fas fa-play-circle"></i>';
                                                    elseif ($l['type'] === 'quiz' || $l['is_final']) echo '<i class="fas fa-brain"></i>';
                                                    elseif ($l['type'] === 'pdf') echo '<i class="fas fa-file-pdf"></i>';
                                                    else echo '<i class="fas fa-file-alt"></i>';
                                                ?>
                                            </div>
                                            <span style="font-weight: 500; color: #0f172a;"><?= htmlspecialchars($l['title']) ?></span>
                                        </div>
                                        <?php 
                                            $pillClass = "pill-" . $l['type'];
                                            if ($l['is_final']) $pillClass = "pill-exam";
                                            $typeLabel = $l['is_final'] ? "Final Exam" : $l['type'];
                                        ?>
                                        <span class="type-pill <?= $pillClass ?>"><?= $typeLabel ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
</body>
</html>
