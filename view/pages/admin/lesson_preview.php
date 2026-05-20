<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');
require_once('../../../controller/traitement.php');

$lessonId = $_GET['id'] ?? null;

if (!$lessonId) {
    die("Lesson not found.");
}

$lesson = getLessonDetails($cnx, $lessonId);
if (!$lesson) {
    die("Lesson not found.");
}

// Get module to find the course
$req = $cnx->prepare("SELECT course_id FROM course_modules WHERE id = :mid");
$req->execute([':mid' => $lesson['module_id']]);
$courseId = $req->fetchColumn();

// Fetch the full curriculum to build the sidebar navigation
$modules = getCourseCurriculum($cnx, $courseId);

$isFinalExam = $lesson['is_final'];
$type = $lesson['type'];
$questions = [];
if ($type === 'quiz' || $isFinalExam) {
    $questions = getQuizQuestions($cnx, $lessonId);
}

// Ensure proper URL handling for youtube videos
$videoUrl = $lesson['video_url'];
if ($type === 'video' && $videoUrl) {
    if (strpos($videoUrl, 'youtube.com/watch?v=') !== false) {
        $videoUrl = str_replace('youtube.com/watch?v=', 'youtube.com/embed/', $videoUrl);
    } elseif (strpos($videoUrl, 'youtu.be/') !== false) {
        $videoUrl = str_replace('youtu.be/', 'youtube.com/embed/', $videoUrl);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview: <?= htmlspecialchars($lesson['title']) ?> - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
    <style>
        body { margin: 0; padding: 0; font-family: 'Sora', sans-serif; background: #f8fafc; color: #0f172a; display: flex; height: 100vh; overflow: hidden; }
        
        /* Sidebar */
        .sidebar { width: 320px; background: #fff; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; overflow-y: auto; flex-shrink: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid #e2e8f0; background: #fff; position: sticky; top: 0; z-index: 10; }
        .sidebar-header a { text-decoration: none; color: #64748b; font-size: 0.9rem; font-weight: 600; display: flex; align-items: center; gap: 8px; margin-bottom: 15px; }
        .sidebar-header h3 { margin: 0; font-size: 1.1rem; color: #0f172a; line-height: 1.4; }
        
        .module-group { border-bottom: 1px solid #f1f5f9; }
        .module-title { padding: 15px 20px; font-weight: 700; font-size: 0.9rem; color: #475569; background: #f8fafc; text-transform: uppercase; letter-spacing: 0.5px; }
        .nav-lesson { padding: 12px 20px 12px 40px; display: flex; align-items: flex-start; gap: 12px; text-decoration: none; color: #334155; font-size: 0.95rem; border-left: 3px solid transparent; transition: all 0.2s; }
        .nav-lesson:hover { background: #f1f5f9; }
        .nav-lesson.active { background: #e0f2fe; color: #0284c7; border-left-color: #0ea5e9; font-weight: 600; }
        .nav-lesson-icon { margin-top: 2px; color: #94a3b8; }
        .nav-lesson.active .nav-lesson-icon { color: #0ea5e9; }
        
        /* Main Content */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; background: #fff; }
        .content-header { padding: 30px 40px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .lesson-title { font-size: 1.8rem; font-weight: 700; margin: 0; }
        .lesson-type { font-size: 0.85rem; font-weight: 700; text-transform: uppercase; padding: 6px 12px; border-radius: 8px; background: #e2e8f0; color: #475569; }
        
        .content-body { padding: 40px; max-width: 900px; margin: 0 auto; width: 100%; }
        
        /* Lesson Types */
        .text-content { line-height: 1.8; font-size: 1.1rem; color: #334155; }
        .video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .video-container iframe, .video-container video { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none; }
        .pdf-container { height: 800px; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        
        /* Quiz / Exam */
        .quiz-question { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; margin-bottom: 20px; }
        .question-text { font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: #0f172a; }
        .option-list { list-style: none; padding: 0; margin: 0; }
        .option-item { padding: 12px 15px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; background: #fff; display: flex; align-items: center; gap: 10px; }
        .option-item.correct { background: #dcfce7; border-color: #22c55e; color: #166534; font-weight: 600; }
        .correct-badge { margin-left: auto; background: #22c55e; color: white; font-size: 0.7rem; padding: 3px 8px; border-radius: 4px; text-transform: uppercase; }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="course_preview.php?id=<?= $courseId ?>"><i class="fas fa-arrow-left"></i> Back to Course Preview</a>
            <h3>Admin Lesson Preview</h3>
        </div>
        
        <div class="sidebar-nav">
            <?php foreach ($modules as $m): ?>
                <div class="module-group">
                    <div class="module-title"><?= htmlspecialchars($m['title']) ?></div>
                    <?php foreach ($m['lessons'] as $l): ?>
                        <a href="lesson_preview.php?id=<?= $l['id'] ?>" class="nav-lesson <?= ($l['id'] == $lessonId) ? 'active' : '' ?>">
                            <div class="nav-lesson-icon">
                                <?php
                                    if ($l['type'] === 'video') echo '<i class="fas fa-play-circle"></i>';
                                    elseif ($l['type'] === 'quiz' || $l['is_final']) echo '<i class="fas fa-brain"></i>';
                                    elseif ($l['type'] === 'pdf') echo '<i class="fas fa-file-pdf"></i>';
                                    else echo '<i class="fas fa-file-alt"></i>';
                                ?>
                            </div>
                            <span><?= htmlspecialchars($l['title']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </aside>

    <main class="main-content">
        <div class="content-header">
            <h1 class="lesson-title"><?= htmlspecialchars($lesson['title']) ?></h1>
            <span class="lesson-type"><?= $isFinalExam ? 'Final Exam' : $type ?></span>
        </div>
        
        <div class="content-body">
            
            <?php if ($type === 'text'): ?>
                <div class="text-content">
                    <?= nl2br(htmlspecialchars($lesson['content'])) ?>
                </div>
                
            <?php elseif ($type === 'video'): ?>
                <?php if ($lesson['content']): ?>
                    <!-- Local Video -->
                    <div class="video-container">
                        <video controls controlsList="nodownload">
                            <source src="../../../../uploads/lessons/<?= htmlspecialchars($lesson['content']) ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                <?php elseif ($videoUrl): ?>
                    <!-- External Video -->
                    <div class="video-container">
                        <iframe src="<?= htmlspecialchars($videoUrl) ?>" allowfullscreen></iframe>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">No video content found.</div>
                <?php endif; ?>
                <div class="text-content mt-4">
                    <?= nl2br(htmlspecialchars($lesson['content'])) ?> <!-- In case there's text with video -->
                </div>
                
            <?php elseif ($type === 'pdf'): ?>
                <?php if ($lesson['content']): ?>
                    <div class="pdf-container">
                        <iframe src="../../../../uploads/lessons/<?= htmlspecialchars($lesson['content']) ?>" width="100%" height="100%"></iframe>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">No PDF file found.</div>
                <?php endif; ?>
                
            <?php elseif ($type === 'quiz' || $isFinalExam): ?>
                <div class="alert alert-info mb-4" style="background: #e0f2fe; color: #0369a1; padding: 15px; border-radius: 8px; border: 1px solid #bae6fd;">
                    <i class="fas fa-info-circle"></i> <strong>Admin View:</strong> Showing questions with their correct answers highlighted.
                </div>
                
                <?php if (empty($questions)): ?>
                    <div class="alert alert-warning">No questions found for this exam/quiz.</div>
                <?php else: ?>
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="quiz-question">
                            <div class="question-text"><?= ($index + 1) . ". " . htmlspecialchars($q['question_text']) ?></div>
                            <ul class="option-list">
                                <?php 
                                    $options = [
                                        'A' => $q['option_a'],
                                        'B' => $q['option_b'],
                                        'C' => $q['option_c'],
                                        'D' => $q['option_d']
                                    ];
                                ?>
                                <?php foreach ($options as $key => $text): ?>
                                    <?php if ($text): // Some options might be empty ?>
                                        <li class="option-item <?= ($key === $q['correct_option']) ? 'correct' : '' ?>">
                                            <strong><?= $key ?>.</strong> <?= htmlspecialchars($text) ?>
                                            <?php if ($key === $q['correct_option']): ?>
                                                <span class="correct-badge"><i class="fas fa-check"></i> Correct</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
            
        </div>
    </main>

</body>
</html>
