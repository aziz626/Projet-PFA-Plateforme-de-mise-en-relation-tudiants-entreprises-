<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$success_msg = null;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- 1. Basic Profile Update ---
    if (isset($_POST['full_name'])) {
        $name = $_POST['full_name'];
        $bio = $_POST['bio'];
        $university = $_POST['university'];
        $specialty = $_POST['specialty'];
        $location = $_POST['city'];
        $skills = $_POST['skills'];

        $req = $cnx->prepare("UPDATE users SET name = :name WHERE id = :userId");
        $req->execute([':name' => $name, ':userId' => $userId]);

        $cv_filename = null;
        if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['cv_file']['name'], PATHINFO_EXTENSION);
            if (strtolower($ext) === 'pdf') {
                $cv_filename = "cv_" . $userId . "_" . time() . ".pdf";
                move_uploaded_file($_FILES['cv_file']['tmp_name'], "../../../uploads/cvs/" . $cv_filename);
            }
        }

        $sql = "UPDATE students SET bio = :bio, university = :university, specialty = :specialty, location = :location, skills = :skills";
        $params = [':bio' => $bio, ':university' => $university, ':specialty' => $specialty, ':location' => $location, ':skills' => $skills, ':userId' => $userId];
        if ($cv_filename) {
            $sql .= ", cv_path = :cv_path";
            $params[':cv_path'] = $cv_filename;
        }
        $sql .= " WHERE user_id = :userId";
        $req = $cnx->prepare($sql);
        $req->execute($params);

        $_SESSION['user_name'] = $name;
        $success_msg = "Profile updated successfully!";
    }

    // --- 1b. Avatar Update ---
    if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
        $student = getStudentDetails($cnx, $userId);
        $ext = pathinfo($_FILES['avatar_file']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array(strtolower($ext), $allowed)) {
            $avatar_filename = "avatar_" . $userId . "_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['avatar_file']['tmp_name'], "../../../uploads/avatars/" . $avatar_filename)) {
                UpdateStudentAvatar($cnx, $student['student_id'], $avatar_filename);
                $success_msg = "Profile photo updated!";
            }
        }
    }

    // --- 2. Add Project ---
    if (isset($_POST['action']) && $_POST['action'] === 'add_project') {
        $student = getStudentDetails($cnx, $userId);
        AddStudentProject($cnx, $student['student_id'], $_POST['title'], $_POST['desc'], $_POST['link']);
        $success_msg = "Project added successfully!";
        header("Location: profile.php#projects"); // Redirect to stay on the correct tab
        exit();
    }

    // --- 3. Add External Certificate ---
    if (isset($_POST['action']) && $_POST['action'] === 'add_cert') {
        $student = getStudentDetails($cnx, $userId);
        if (isset($_FILES['cert_file']) && $_FILES['cert_file']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['cert_file']['name'], PATHINFO_EXTENSION);
            $cert_filename = "cert_" . $userId . "_" . time() . "." . $ext;
            move_uploaded_file($_FILES['cert_file']['tmp_name'], "../../../uploads/certs/" . $cert_filename);
            AddStudentExternalCertificate($cnx, $student['student_id'], $_POST['title'], $_POST['issuer'], $cert_filename);
            $success_msg = "Certificate uploaded!";
            header("Location: profile.php#certs");
            exit();
        }
    }
}

$student = getStudentDetails($cnx, $userId);
$studentId = $student['student_id'];
$applications = getStudentApplications($cnx, $studentId, 10);
$studentProjects = getStudentProjects($cnx, $studentId);
$studentCertificates = getStudentExternalCertificates($cnx, $studentId);

// Score Calculation
$comp = 10;
if ($student['bio']) $comp += 15;
if ($student['university']) $comp += 10;
if ($student['specialty']) $comp += 10;
if ($student['cv_path']) $comp += 20;
if (!empty($studentProjects)) $comp += 25;
if (!empty($studentCertificates)) $comp += 10;
$comp = min(100, $comp);

// One-time reward for 100% completion
if ($comp >= 100 && isset($student['profile_completed_reward']) && $student['profile_completed_reward'] == 0) {
    if (addXP($cnx, $userId, 150, "fully completing your profile! <i class='bi bi-trophy-fill'></i>")) {
        $cnx->prepare("UPDATE students SET profile_completed_reward = 1 WHERE user_id = ?")->execute([$userId]);
        // Refresh student data to show new XP
        $student['xp'] += 150;
    }
}

$level = calculateBadge($student['xp']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Student Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Space+Mono:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/profile.css?v=<?php echo time(); ?>">
    <style>
        /* Inlined Fallback CSS for v3 Premium Profile */
        :root {
            --glass-bg: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(255, 255, 255, 0.4);
            --premium-shadow: 0 10px 40px rgba(0, 0, 0, 0.06);
        }
        [data-theme='dark'] {
            --glass-bg: rgba(19, 25, 41, 0.8);
            --glass-border: rgba(255, 255, 255, 0.05);
        }
        .modal-overlay-v3 {
            position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px); z-index: 3000; display: none;
        }
        .modal-v3 {
            position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 95%; max-width: 500px; background: var(--surface);
            border-radius: 28px; padding: 40px; z-index: 3001; display: none;
            border: 1px solid var(--border); box-shadow: 0 30px 60px rgba(0, 0, 0, 0.2);
        }
        .btn-premium {
            background: linear-gradient(135deg, var(--accent, #00d2ff), #3b82f6);
            color: #fff !important; padding: 12px 24px; border-radius: 14px;
            font-weight: 800; font-size: 14px; display: inline-flex;
            align-items: center; gap: 10px; border: none; cursor: pointer;
        }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; animation: fadeIn 0.4s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .hero-avatar-big { width: 120px; height: 120px; background: var(--surface, #fff); border-radius: 32px; display: flex; align-items: center; justify-content: center; font-size: 42px; font-weight: 800; color: var(--accent, #00d2ff); box-shadow: var(--shadow-lg); overflow: hidden; position: relative; }
        .hero-avatar-img { width: 100%; height: 100%; object-fit: cover; }
        .hero-avatar-wrap { position: relative; margin-top: -60px; }
        .btn-avatar-edit { position: absolute; bottom: -5px; right: -5px; width: 36px; height: 36px; border-radius: 50%; background: var(--surface); border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--accent); box-shadow: var(--shadow-md); transition: all 0.2s; z-index: 10; }
        .btn-avatar-edit:hover { transform: scale(1.1); background: var(--accent); color: #fff; }
        .profile-hero-v3 { background: var(--surface, #fff); border-radius: 24px; border: 1px solid var(--border, #eee); overflow: hidden; margin-bottom: 24px; }
        .hero-cover { height: 140px; background: linear-gradient(135deg, var(--accent, #00d2ff), #3b82f6); }
        .hero-content { padding: 0 32px 32px; display: flex; align-items: flex-end; gap: 32px; }
        .tab-btn-v3 { padding: 10px 24px; border-radius: 14px; font-weight: 700; border: none; background: transparent; color: var(--text-muted, #666); cursor: pointer; }
        .tab-btn-v3.active { background: var(--surface, #fff); color: var(--accent, #00d2ff); box-shadow: var(--shadow-sm); }
        .premium-block { background: var(--surface, #fff); border-radius: 24px; padding: 32px; border: 1px solid var(--border, #eee); box-shadow: var(--premium-shadow); margin-bottom: 24px; }
    </style>
    <script>(function(){document.documentElement.setAttribute('data-theme', localStorage.getItem('nextgen_theme') || 'original');})();</script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<link rel="stylesheet" href="css/modern-navbar.css?v=<?php echo time(); ?>">
<?php require_once "components/navbar.php"; ?>

<main class="main-content">

    <?php if ($success_msg): ?>
        <div class="flash-msg-premium">
            <i class="fas fa-check-circle text-success"></i>
            <span><?php echo $success_msg; ?></span>
        </div>
    <?php endif; ?>

    <!-- Hero Section v3 -->
    <div class="profile-hero-v3">
        <div class="hero-cover"></div>
        <div class="hero-content">
            <div class="hero-avatar-wrap">
                <div class="hero-avatar-big">
                    <?php if ($student['avatar_path']): ?>
                        <img src="../../../uploads/avatars/<?php echo $student['avatar_path']; ?>" alt="Avatar" class="hero-avatar-img" onerror="this.onerror=null; this.parentElement.innerText='<?php echo $student['initials']; ?>';">
                    <?php else: ?>
                        <?php echo $student['initials']; ?>
                    <?php endif; ?>
                </div>
                <button class="btn-avatar-edit" onclick="document.getElementById('avatar_file_input').click()">
                    <i class="fas fa-camera"></i>
                </button>
                <form id="avatarForm" method="POST" action="profile.php" enctype="multipart/form-data" style="display:none">
                    <input type="file" name="avatar_file" id="avatar_file_input" onchange="document.getElementById('avatarForm').submit()">
                </form>
            </div>
            <div class="hero-info-main">
                <h1 class="hero-name-big"><?php echo htmlspecialchars($student['name']); ?></h1>
                <div class="hero-meta-list">
                    <span><i class="fas fa-graduation-cap me-1"></i> <?php echo htmlspecialchars($student['university'] ?: 'No University'); ?></span>
                    <span><i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($student['location'] ?: 'Unset'); ?></span>
                </div>
            </div>
            <div class="hero-stats-new">
                <div class="h-stat-box">
                    <div class="h-stat-val"><?php echo $student['xp']; ?></div>
                    <div class="h-stat-lbl">XP Points</div>
                </div>
                <div class="h-stat-box">
                    <div class="h-stat-val"><?php echo $comp; ?>%</div>
                    <div class="h-stat-lbl">Completion</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Nav v3 -->
    <div class="tabs-premium">
        <button class="tab-btn-v3 active" data-tab="edit"><i class="fas fa-user-edit me-2"></i>Edit</button>
        <button class="tab-btn-v3" data-tab="projects"><i class="fas fa-rocket me-2"></i>Projects</button>
        <button class="tab-btn-v3" data-tab="certs"><i class="fas fa-award me-2"></i>Certificates</button>
        <button class="tab-btn-v3" data-tab="activity"><i class="fas fa-history me-2"></i>Activity</button>
    </div>

    <!-- Edit Panel -->
    <div class="tab-panel active" id="tab-edit">
        <form method="POST" action="profile.php" class="premium-block" enctype="multipart/form-data">
            <div class="block-title"><i class="bi bi-person-fill"></i> Update Personal Details</div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label fw-bold small mb-2">Full Name</label>
                    <input type="text" name="full_name" class="form-input-v3" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                    
                    <label class="form-label fw-bold small mb-2">University</label>
                    <input type="text" name="university" class="form-input-v3" placeholder="Oxford, MIT..." value="<?php echo htmlspecialchars($student['university']); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold small mb-2">Specialty</label>
                    <input type="text" name="specialty" class="form-input-v3" placeholder="Computer Science..." value="<?php echo htmlspecialchars($student['specialty']); ?>">
                    
                    <label class="form-label fw-bold small mb-2">City</label>
                    <input type="text" name="city" class="form-input-v3" value="<?php echo htmlspecialchars($student['location']); ?>">
                </div>
                <div class="col-12 mt-3">
                    <label class="form-label fw-bold small mb-2">Bio / Professional Summary</label>
                    <textarea name="bio" class="form-input-v3" rows="3"><?php echo htmlspecialchars($student['bio']); ?></textarea>
                </div>
                <div class="col-12 mt-3">
                    <label class="form-label fw-bold small mb-2">Skills (comma separated)</label>
                    <input type="text" name="skills" class="form-input-v3" value="<?php echo htmlspecialchars($student['skills']); ?>" placeholder="PHP, React, Design...">
                </div>
                <div class="col-md-6 mt-3">
                    <label class="form-label fw-bold small mb-2">Curriculum Vitae (PDF)</label>
                    <input type="file" name="cv_file" class="form-input-v3" accept=".pdf">
                    <?php if($student['cv_path']): ?>
                        <div class="small fw-bold text-accent"><i class="fas fa-file-pdf me-1"></i> CV Active: <a href="../../../uploads/cvs/<?php echo $student['cv_path']; ?>" target="_blank">View File</a></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn-premium"><i class="bi bi-floppy2-fill"></i> Save All Changes</button>
            </div>
        </form>
    </div>

    <!-- Projects Panel -->
    <div class="tab-panel" id="tab-projects">
        <div class="premium-block">
            <div class="section-header d-flex justify-content-between align-items-center mb-4">
                <div class="block-title mb-0"><i class="fas fa-folder-open me-2 text-primary"></i> My Portfolio</div>
                <button class="btn-premium" onclick="openV3Modal('pModal')"><i class="fas fa-plus"></i> Add Project</button>
            </div>

            <div class="projects-gallery">
                <?php if (empty($studentProjects)): ?>
                    <div class="text-center py-5 w-100 col-span-full">
                        <i class="fas fa-rocket fa-3x mb-3 opacity-25"></i>
                        <h4 class="text-muted">No projects added yet</h4>
                        <p class="small text-muted">Showcase your coding or design projects to employers.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($studentProjects as $p): ?>
                        <div class="project-card-v3">
                            <div class="p-icon-tag"><i class="fas fa-code"></i></div>
                            <div class="p-title-v3"><?php echo htmlspecialchars($p['title']); ?></div>
                            <p class="p-desc-v3"><?php echo htmlspecialchars($p['description']); ?></p>
                            <?php if ($p['link']): ?>
                                <a href="<?php echo htmlspecialchars($p['link']); ?>" target="_blank" class="project-card-link text-accent fw-bold text-decoration-none">
                                    View Project <i class="fas fa-external-link-alt ms-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Certs Panel -->
    <div class="tab-panel" id="tab-certs">
        <div class="premium-block">
            <div class="section-header d-flex justify-content-between align-items-center mb-4">
                <div class="block-title mb-0"><i class="fas fa-certificate me-2 text-amber"></i> External Certifications</div>
                <button class="btn-premium" onclick="openV3Modal('cModal')"><i class="fas fa-upload"></i> Upload Certificate</button>
            </div>

            <div class="certs-list-v3">
                <?php if (empty($studentCertificates)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-award fa-3x mb-3 opacity-25"></i>
                        <h4 class="text-muted">No certificates uploaded</h4>
                    </div>
                <?php else: ?>
                    <?php foreach ($studentCertificates as $c): ?>
                        <div class="cert-item-v3">
                            <div class="h3 mb-0 me-3"><i class="bi bi-trophy-fill"></i></div>
                            <div class="flex-grow-1">
                                <div class="fw-bold fs-5"><?php echo htmlspecialchars($c['title']); ?></div>
                                <div class="text-muted small">Issued by <?php echo htmlspecialchars($c['issuer']); ?> • <?php echo date('Y', strtotime($c['created_at'])); ?></div>
                            </div>
                            <a href="../../../uploads/certs/<?php echo $c['file_path']; ?>" target="_blank" class="btn-premium py-2 px-3 fs-6">View PDF</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Activity Panel -->
    <div class="tab-panel" id="tab-activity">
        <div class="premium-block">
            <div class="block-title"><i class="fas fa-clipboard-list me-2"></i> Recent Applications</div>
            <div class="table-responsive">
                <table class="table table-borderless align-middle">
                    <thead class="text-muted small text-uppercase">
                        <tr><th>Opportunity</th><th>Company</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($applications as $a): ?>
                        <tr class="border-bottom-sm">
                            <td class="fw-bold"><?php echo htmlspecialchars($a['job_title']); ?></td>
                            <td class="text-secondary"><?php echo htmlspecialchars($a['company_name']); ?></td>
                            <td><span class="badge border py-1 px-3 text-dark"><?php echo $a['status']; ?></span></td>
                            <td class="text-muted small"><?php echo date('M d', strtotime($a['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>

<!-- Modals v3 -->
<div class="modal-overlay-v3" id="mV3Overlay" onclick="closeV3Modals()"></div>

<!-- Project Modal -->
<div class="modal-v3" id="pModal">
    <button class="btn-close-v3" onclick="closeV3Modals()">✕</button>
    <div class="modal-title"><i class="bi bi-rocket-takeoff-fill"></i> Add New Project</div>
    <form method="POST" action="profile.php">
        <input type="hidden" name="action" value="add_project">
        <input type="text" name="title" class="form-input-v3" placeholder="Awesome App Name" required>
        <textarea name="desc" class="form-input-v3" placeholder="What did you build?" rows="3" required></textarea>
        <input type="url" name="link" class="form-input-v3" placeholder="GitHub or Live URL">
        <button type="submit" class="btn-premium w-100 py-3 mt-2">Publish Project</button>
    </form>
</div>

<!-- Cert Modal -->
<div class="modal-v3" id="cModal">
    <button class="btn-close-v3" onclick="closeV3Modals()">✕</button>
    <div class="modal-title"><i class="bi bi-file-earmark-richtext-fill"></i> Upload Certificate</div>
    <form method="POST" action="profile.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add_cert">
        <input type="text" name="title" class="form-input-v3" placeholder="Certificate Name" required>
        <input type="text" name="issuer" class="form-input-v3" placeholder="Issuer (Google, Coursera...)" required>
        <input type="file" name="cert_file" class="form-input-v3" required accept=".pdf,image/*">
        <button type="submit" class="btn-premium w-100 py-3 mt-2">Save Credentials</button>
    </form>
</div>

<script>
    function openV3Modal(id) {
        document.getElementById('mV3Overlay').style.display = 'block';
        document.getElementById(id).style.display = 'block';
    }
    function closeV3Modals() {
        document.getElementById('mV3Overlay').style.display = 'none';
        document.querySelectorAll('.modal-v3').forEach(m => m.style.display = 'none');
    }

    // Tab Logic
    const tabs = document.querySelectorAll('.tab-btn-v3');
    const panels = document.querySelectorAll('.tab-panel');

    tabs.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tab;
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('tab-' + target).classList.add('active');
            window.location.hash = target;
        });
    });

    // On Load: Jump to hash
    window.onload = () => {
        const hash = window.location.hash.replace('#', '');
        if (hash) {
            const activeBtn = document.querySelector(`.tab-btn-v3[data-tab="${hash}"]`);
            if (activeBtn) activeBtn.click();
        }
    };
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/student-core.js"></script>
    <script src="js/components.js"></script>
    <script src="js/modern-navbar.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>

