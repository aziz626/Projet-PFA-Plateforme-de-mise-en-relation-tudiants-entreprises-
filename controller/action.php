<?php
/**
 * action.php — Central non-AJAX form action controller
 * All form submissions POST here, perform the action, then redirect back.
 * Flash messages are stored in $_SESSION['flash'].
 */
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/traitement.php";
require_once __DIR__ . "/company_traitement.php";

session_start();

// ── Helper: set flash message and redirect ────────────────────────────────────
/**
 * Définit un message flash dans la session et redirige l'utilisateur.
 * 
 * @param string $type Type de message ('success', 'error', 'warning', 'info').
 * @param string $msg Contenu du message.
 * @param string $redirect URL de redirection.
 * @return void
 */
function flash(string $type, string $msg, string $redirect): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    header("Location: $redirect");
    exit();
}

// ── Auth guard ─────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    flash('error', 'Non authentifié.', '../view/pages/public/login.php');
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'student';
$action = $_POST['action'] ?? '';

// ── Smart Redirect Logic ──────────────────────────────────────────────────────
$defaultDashboard = '../view/pages/student/dashboard.php';
$prefix = "../view/pages/student/";

if ($userRole === 'company') {
    $defaultDashboard = '../view/pages/company/dashboard.php';
    $prefix = "../view/pages/company/";
} elseif ($userRole === 'admin') {
    $defaultDashboard = '../view/pages/admin/dashboard.php';
    $prefix = "../view/pages/admin/";
}

$redirect = $_POST['redirect'] ?? $defaultDashboard;

if ($redirect !== '' && strpos($redirect, '.') !== 0 && strpos($redirect, '/') !== 0) {
    $redirect = $prefix . $redirect;
}

// ── Route actions ──────────────────────────────────────────────────────────────

/* ═══════════════════════════════════════════════════════════════
   OFFRES (ACTIONS ÉTUDIANTS ET COMMUNES)
   ═══════════════════════════════════════════════════════════════ */
if ($action === 'apply') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $proposal = trim($_POST['proposal'] ?? '');

    if (!$offerId || !$proposal) {
        flash('error', 'Données manquantes.', $redirect);
    }

    $student = getStudentDetails($cnx, $userId);
    $studentId = $student['student_id'];

    // Already applied?
    $chk = $cnx->prepare("SELECT id FROM applications WHERE offer_id=:o AND student_id=:s");
    $chk->execute([':o' => $offerId, ':s' => $studentId]);
    if ($chk->fetch()) {
        flash('warning', 'Vous avez déjà postulé à cette offre.', $redirect);
    }

    $req = $cnx->prepare("INSERT INTO applications (offer_id, student_id, cover_letter, status, created_at)
                          VALUES (:o, :s, :p, 'pending', NOW())");
    if ($req->execute([':o' => $offerId, ':s' => $studentId, ':p' => $proposal])) {
        addXP($cnx, $userId, 50, "applying to a job offer");

        $offerRow = $cnx->prepare("SELECT o.title, c.company_name FROM offers o JOIN companies c ON o.company_id=c.id WHERE o.id=:o");
        $offerRow->execute([':o' => $offerId]);
        $od = $offerRow->fetch(PDO::FETCH_ASSOC);
        if ($od) {
            $cnx->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                           VALUES (?, ?, ?, 'application', 0, NOW())")
                ->execute([
                    $userId,
                    "📄 Candidature envoyée",
                    "✅ Candidature envoyée pour \"{$od['title']}\" chez {$od['company_name']} ! +50 XP gagnés."
                ]);
        }

        flash('success', '<i class="bi bi-balloon-fill"></i> Candidature envoyée ! +50 XP gagnés.', $redirect);
    }
    flash('error', "Erreur lors de l'envoi.", $redirect);
}

/* ── Toggle favorite ──────────────────────────────────────────────────────────*/
if ($action === 'toggle_favorite') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    if (!$offerId)
        flash('error', 'ID offre manquant.', $redirect);

    $chk = $cnx->prepare("SELECT id FROM favorites WHERE user_id=:u AND offer_id=:o");
    $chk->execute([':u' => $userId, ':o' => $offerId]);
    $fav = $chk->fetch();

    if ($fav) {
        $cnx->prepare("DELETE FROM favorites WHERE id=?")->execute([$fav['id']]);
        flash('success', 'Offre retirée des favoris.', $redirect);
    } else {
        $cnx->prepare("INSERT INTO favorites (user_id, offer_id, created_at) VALUES (?,?,NOW())")->execute([$userId, $offerId]);
        flash('success', 'Offre sauvegardée ♥', $redirect);
    }
}

/* ── Rate company ─────────────────────────────────────────────────────────────*/
if ($action === 'rate_company') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $companyUserId = (int) ($_POST['company_user_id'] ?? 0);
    $stars = (int) ($_POST['stars'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if (!$offerId || !$companyUserId || $stars < 1 || $stars > 5) {
        flash('error', 'Données invalides.', $redirect);
    }

    $student = getStudentDetails($cnx, $userId);
    $studentId = $student['student_id'];

    $chk = $cnx->prepare("SELECT id FROM applications WHERE offer_id=:o AND student_id=:s AND status='accepted'");
    $chk->execute([':o' => $offerId, ':s' => $studentId]);
    if (!$chk->fetch()) {
        flash('error', 'Vous ne pouvez noter que les offres acceptées.', $redirect);
    }

    $dup = $cnx->prepare("SELECT id FROM ratings WHERE from_user=:f AND to_user=:t AND offer_id=:o");
    $dup->execute([':f' => $userId, ':t' => $companyUserId, ':o' => $offerId]);
    if ($dup->fetch()) {
        flash('warning', 'Vous avez déjà noté cette entreprise pour cette offre.', $redirect);
    }

    $cnx->prepare("INSERT INTO ratings (from_user,to_user,offer_id,stars,comment,created_at) VALUES (?,?,?,?,?,NOW())")
        ->execute([$userId, $companyUserId, $offerId, $stars, $comment]);

    // Update company average rating
    $avg = $cnx->prepare("SELECT AVG(stars) FROM ratings WHERE to_user=?");
    $avg->execute([$companyUserId]);
    $newAvg = round((float) $avg->fetchColumn(), 1);
    $cnx->prepare("UPDATE companies SET rating=? WHERE user_id=?")->execute([$newAvg, $companyUserId]);

    // Award XP to company
    $crow = $cnx->prepare("SELECT id FROM companies WHERE user_id=?");
    $crow->execute([$companyUserId]);
    $cRow = $crow->fetch(PDO::FETCH_ASSOC);
    if ($cRow) {
        addCompanyXP($cnx, $cRow['id'], $companyUserId, 30, "Avis étudiant reçu");
    }

    flash('success', 'Merci pour votre évaluation ! <i class="bi bi-star-fill" style="color:var(--amber)"></i>', $redirect);
}

/* ═══════════════════════════════════════════════════════════════
   COURS ET APPRENTISSAGE
   ═══════════════════════════════════════════════════════════════ */
if ($action === 'enroll') {
    $cid = (int) ($_POST['course_id'] ?? 0);
    $req = $cnx->prepare("SELECT id FROM students WHERE user_id=?");
    $req->execute([$userId]);
    $sid = $req->fetchColumn();

    if (!$cid || !$sid)
        flash('error', 'Données invalides.', $redirect);

    $chk = $cnx->prepare("SELECT id FROM course_enrollments WHERE course_id=? AND student_id=?");
    $chk->execute([$cid, $sid]);
    if ($chk->fetch()) {
        flash('info', 'Vous êtes déjà inscrit à ce cours.', "../view/pages/student/lesson.php?course_id=$cid");
    }

    $cnx->prepare("INSERT INTO course_enrollments (course_id, student_id, progress, completed) VALUES (?,?,0,0)")
        ->execute([$cid, $sid]);

    flash('success', 'Inscription réussie ! Bonne formation.', "../view/pages/student/lesson.php?course_id=$cid");
}

if ($action === 'complete_lesson') {
    $lid = (int) ($_POST['lesson_id'] ?? 0);
    $eid = (int) ($_POST['enrollment_id'] ?? 0);
    if ($lid && $eid)
        CompleteLesson($cnx, $eid, $lid);
    flash('success', 'Leçon marquée comme terminée.', $redirect);
}

if ($action === 'save_course') {
    $thumbnail = '';
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $thumbnail = "course_" . time() . ".$ext";
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], __DIR__ . "/../uploads/courses/$thumbnail");
    }

    $courseId = AddCourse(
        $cnx,
        $userId,
        $_POST['title'] ?? '',
        $_POST['description'] ?? '',
        $_POST['category'] ?? '',
        $_POST['level'] ?? '',
        $_POST['duration'] ?? '',
        $thumbnail,
        $_POST['price_xp'] ?? 0,
        $_POST['min_rank'] ?? 'Bronze'
    );

    if ($courseId) {
        AddModule($cnx, $courseId, "Course Content", 1);
        flash('success', 'Étape 1 terminée ! Ajoutez maintenant le contenu du cours.', "../view/pages/student/course_create_step2.php?id=$courseId");
    }
    flash('error', 'Erreur lors de la création du cours.', $redirect);
}

if ($action === 'save_lesson') {
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $req = $cnx->prepare("SELECT id FROM course_modules WHERE course_id=? LIMIT 1");
    $req->execute([$courseId]);
    $moduleId = $req->fetchColumn();

    $type = $_POST['lesson_type'] ?? 'text';
    $videoUrl = '';
    $pdfUrl = '';
    $externalVideo = $_POST['external_video_url'] ?? '';
    $content = $_POST['lesson_content'] ?? '';

    if ($type === 'video' && isset($_FILES['lesson_video']) && $_FILES['lesson_video']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['lesson_video']['name'], PATHINFO_EXTENSION);
        $videoUrl = "vid_" . time() . ".$ext";
        move_uploaded_file($_FILES['lesson_video']['tmp_name'], __DIR__ . "/../uploads/videos/$videoUrl");
    }

    if ($type === 'pdf' && isset($_FILES['lesson_pdf']) && $_FILES['lesson_pdf']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['lesson_pdf']['name'], PATHINFO_EXTENSION);
        $pdfUrl = "doc_" . time() . ".$ext";
        move_uploaded_file($_FILES['lesson_pdf']['tmp_name'], __DIR__ . "/../uploads/cvs/$pdfUrl");
    }

    $lessonId = AddLesson($cnx, $moduleId, $_POST['lesson_title'] ?? '', $type, $content, $videoUrl, $pdfUrl, $externalVideo);

    if (isset($_POST['is_final']) && $_POST['is_final'] == '1') {
        $cnx->prepare("UPDATE lessons SET is_final=1 WHERE id=?")->execute([$lessonId]);
    }

    flash('success', 'Leçon ajoutée avec succès.', $redirect);
}

if ($action === 'save_quiz') {
    AddQuizQuestion(
        $cnx,
        (int) ($_POST['lesson_id'] ?? 0),
        $_POST['question'] ?? '',
        $_POST['option_a'] ?? '',
        $_POST['option_b'] ?? '',
        $_POST['option_c'] ?? '',
        $_POST['option_d'] ?? '',
        $_POST['correct'] ?? 'a'
    );
    flash('success', 'Question ajoutée.', $redirect);
}

if ($action === 'publish_course') {
    $cid = (int) ($_POST['course_id'] ?? 0);

    // Récupérer le titre du cours et le user_id du créateur
    $courseRow = $cnx->prepare("SELECT title, creator_id FROM courses WHERE id = ?");
    $courseRow->execute([$cid]);
    $course = $courseRow->fetch(PDO::FETCH_ASSOC);

    if (!$course || $course['creator_id'] != $userId) {
        flash('error', 'Accès non autorisé.', $redirect);
    }

    $cnx->prepare("UPDATE courses SET status='pending' WHERE id=?")->execute([$cid]);

    // Notifier les admins (récupérer tous les users role='admin')
    $admins = $cnx->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($admins as $admin) {
        createNotification(
            $cnx,
            $admin['id'],
            '🔔 Nouveau cours à valider',
            "L'étudiant a soumis un cours (\"{$course['title']}\") en attente de validation.",
            'course',
            '../admin/courses.php'
        );
    }

    flash('success', 'Votre cours a été soumis ! L\'admin le validera bientôt. ✅', $redirect);
}

if ($action === 'submit_quiz') {
    $lessonId = (int) ($_POST['lesson_id'] ?? 0);
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $answers = $_POST['answers'] ?? [];

    $req = $cnx->prepare("SELECT id, correct_option FROM quiz_questions WHERE lesson_id=?");
    $req->execute([$lessonId]);
    $questions = $req->fetchAll(PDO::FETCH_ASSOC);

    $correctCount = 0;
    foreach ($questions as $q) {
        if (isset($answers[$q['id']]) && $answers[$q['id']] === $q['correct_option']) {
            $correctCount++;
        }
    }
    $allCorrect = ($correctCount === count($questions));

    $req = $cnx->prepare("SELECT is_final FROM lessons WHERE id=?");
    $req->execute([$lessonId]);
    $lesson = $req->fetch(PDO::FETCH_ASSOC);

    if ($allCorrect && !empty($lesson['is_final'])) {
        $sidReq = $cnx->prepare("SELECT id FROM students WHERE user_id=?");
        $sidReq->execute([$userId]);
        $studentId = $sidReq->fetchColumn();

        $cnx->prepare("UPDATE course_enrollments SET completed=1, progress=100 WHERE course_id=? AND student_id=?")
            ->execute([$courseId, $studentId]);

        $eidReq = $cnx->prepare("SELECT id FROM course_enrollments WHERE course_id=? AND student_id=?");
        $eidReq->execute([$courseId, $studentId]);
        $eid = $eidReq->fetchColumn();

        $certPath = "cert_{$eid}_" . time() . ".pdf";
        $cnx->prepare("INSERT INTO certificates (enrollment_id, certificate_url, score) VALUES (?,?,?)")
            ->execute([$eid, $certPath, 100]);

        flash('success', "<i class='bi bi-mortarboard-fill'></i> Félicitations ! Cours terminé. Score : $correctCount/" . count($questions), $redirect);
    }

    if ($allCorrect) {
        flash('success', "Quiz réussi ! Score : $correctCount/" . count($questions), $redirect);
    }
    flash('warning', "Score : $correctCount/" . count($questions) . ". Réessayez.", $redirect);
}

/* ═══════════════════════════════════════════════════════════════
   MESSAGERIE ET CONTACTS
   ═══════════════════════════════════════════════════════════════ */
if ($action === 'send_message') {
    $to = (int) ($_POST['to'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    if ($to && $content) {
        addUserContact($cnx, $userId, $to);
        sendMessage($cnx, $userId, $to, $content);
    }
    flash('success', 'Message envoyé.', $redirect);
}

if ($action === 'add_contact') {
    $contactId = (int) ($_POST['contact_id'] ?? 0);
    if ($contactId)
        addUserContact($cnx, $userId, $contactId);
    flash('success', 'Contact ajouté.', $redirect);
}

/* ═══════════════════════════════════════════════════════════════
   NOTIFICATIONS
═══════════════════════════════════════════════════════════════ */
if ($action === 'mark_read') {
    $notifId = (int) ($_POST['id'] ?? 0);
    if ($notifId)
        markNotificationAsRead($cnx, $notifId);
    flash('success', 'Notification lue.', $redirect);
}

if ($action === 'mark_all_read') {
    markAllNotificationsAsRead($cnx, $userId);
    flash('success', 'Toutes les notifications lues.', $redirect);
}

if ($action === 'delete_notif') {
    $notifId = (int) ($_POST['id'] ?? 0);
    if ($notifId)
        deleteNotification($cnx, $notifId);
    flash('success', 'Notification supprimée.', $redirect);
}

/* ═══════════════════════════════════════════════════════════════
   PROFIL ET PARAMÈTRES ÉTUDIANTS
   ═══════════════════════════════════════════════════════════════ */
if ($action === 'update_avatar') {
    $student = getStudentDetails($cnx, $userId);
    $studentId = $student['student_id'];

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $avatarPath = "avatar_" . $userId . "_" . time() . ".$ext";
        move_uploaded_file($_FILES['avatar']['tmp_name'], __DIR__ . "/../uploads/$avatarPath");
        UpdateStudentAvatar($cnx, $studentId, $avatarPath);
        flash('success', 'Avatar mis à jour.', $redirect);
    }
    flash('error', 'Erreur lors du téléchargement de l\'avatar.', $redirect);
}

if ($action === 'add_project') {
    $student = getStudentDetails($cnx, $userId);
    $studentId = $student['student_id'];
    AddStudentProject($cnx, $studentId, $_POST['title'] ?? '', $_POST['description'] ?? '', $_POST['link'] ?? '');
    flash('success', 'Projet ajouté ! +100 XP gagnés.', $redirect);
}

if ($action === 'add_certificate') {
    $student = getStudentDetails($cnx, $userId);
    $studentId = $student['student_id'];

    $filePath = '';
    if (isset($_FILES['cert_file']) && $_FILES['cert_file']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['cert_file']['name'], PATHINFO_EXTENSION);
        $filePath = "cert_ext_" . time() . ".$ext";
        move_uploaded_file($_FILES['cert_file']['tmp_name'], __DIR__ . "/../uploads/$filePath");
    }

    AddStudentExternalCertificate($cnx, $studentId, $_POST['title'] ?? '', $_POST['issuer'] ?? '', $filePath);
    flash('success', 'Certificat ajouté ! +100 XP gagnés.', $redirect);
}

/* ═══════════════════════════════════════════════════════════════
   ACTIONS ENTREPRISE (HÉRITAGE SHARED CONTEXT)
   NOTE : Le répertoire uploads/logos/ doit exister pour les téléchargements.
   ═══════════════════════════════════════════════════════════════ */
if (
    in_array($action, [
        'create_offer',
        'update_offer',
        'delete_offer',
        'close_offer',
        'update_application_status',
        'update_application_review',
        'schedule_interview',
        'update_interview_status',
        'update_company_profile'
    ])
) {
    // Company guard
    if (($_SESSION['user_role'] ?? '') !== 'company') {
        flash('error', 'Accès refusé.', $redirect);
    }
    $company = getCompanyDetails($cnx, $userId);
    $companyId = (int) $company['company_id'];
}

/* ── Create offer ─────────────────────────────────────────────────────────── */
if ($action === 'create_offer') {
    if (
        empty(trim($_POST['title'] ?? '')) || empty(trim($_POST['description'] ?? ''))
        || empty($_POST['type']) || empty(trim($_POST['location'] ?? ''))
    ) {
        flash('error', 'Veuillez remplir tous les champs obligatoires.', $redirect);
    }
    $offerId = createOffer($cnx, $companyId, $_POST);
    if ($offerId) {
        addCompanyXP($cnx, $companyId, $userId, 30, "Offre publiée");
        flash('success', 'Succès : Offre publiée avec succès !', '../view/pages/company/offers.php');
    }
    flash('error', 'Erreur lors de la création de l\'offre.', $redirect);
}

/* ── Update offer ─────────────────────────────────────────────────────────── */
if ($action === 'update_offer') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    if (
        !$offerId || empty(trim($_POST['title'] ?? '')) || empty(trim($_POST['description'] ?? ''))
        || empty($_POST['type']) || empty(trim($_POST['location'] ?? ''))
    ) {
        flash('error', 'Veuillez remplir tous les champs obligatoires.', $redirect);
    }
    if (updateOffer($cnx, $offerId, $companyId, $_POST)) {
        flash('success', 'Succès : Offre mise à jour.', '../view/pages/company/offers.php');
    }
    flash('error', 'Erreur lors de la mise à jour.', $redirect);
}

/* ── Delete offer ─────────────────────────────────────────────────────────── */
if ($action === 'delete_offer') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    if (deleteOffer($cnx, $offerId, $companyId)) {
        flash('success', 'Succès : Offre supprimée.', '../view/pages/company/offers.php');
    }
    flash('error', 'Erreur lors de la suppression.', $redirect);
}

/* ── Close offer ──────────────────────────────────────────────────────────── */
if ($action === 'close_offer') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $cnx->prepare("UPDATE offers SET status='closed' WHERE id=:id AND company_id=:cid")
        ->execute([':id' => $offerId, ':cid' => $companyId]);
    flash('success', 'Succès : Offre fermée.', '../view/pages/company/offers.php');
}

/* ── Update application status ────────────────────────────────────────────── */
if ($action === 'update_application_status') {
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    if (!in_array($newStatus, ['accepted', 'rejected', 'shortlisted', 'pending'])) {
        flash('error', 'Statut invalide.', $redirect);
    }
    $messages = [
        'accepted' => 'Succès : Candidature acceptée !',
        'rejected' => 'Succès : Candidature rejetée.',
        'shortlisted' => 'Succès : Candidat shortlisté !',
        'pending' => 'Candidature remise en attente.',
    ];
    if ($newStatus === 'accepted')
        addCompanyXP($cnx, $companyId, $userId, 20, "Candidature acceptée");
    updateApplicationStatus($cnx, $applicationId, $newStatus);
    flash('success', $messages[$newStatus] ?? 'Statut mis à jour.', '../view/pages/company/applications.php');
}

/* ── Update application review ────────────────────────────────────────────── */
if ($action === 'update_application_review') {
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $review = trim($_POST['company_review'] ?? '');
    $stars = isset($_POST['company_stars']) ? (int) $_POST['company_stars'] : 0;

    // Validate stars
    if ($stars < 1 || $stars > 5)
        $stars = 0;

    // Check if app belongs to this company and get old stars
    $chk = $cnx->prepare("
        SELECT a.id, a.company_stars, a.student_id, u.id AS student_user_id 
        FROM applications a 
        JOIN offers o ON a.offer_id = o.id 
        JOIN students s ON a.student_id = s.id 
        JOIN users u ON s.user_id = u.id 
        WHERE a.id = ? AND o.company_id = ?
    ");
    $chk->execute([$applicationId, $companyId]);
    $appData = $chk->fetch(PDO::FETCH_ASSOC);

    if (!$appData)
        flash('error', 'Accès refusé.', $redirect);

    $oldStars = (int) $appData['company_stars'];

    $cnx->prepare("UPDATE applications SET company_review = ?, company_stars = ? WHERE id = ?")
        ->execute([$review, $stars > 0 ? $stars : null, $applicationId]);

    // Handle XP changes based on stars.
    if ($stars > 0) {
        $xpMap = [1 => -30, 2 => -10, 3 => 10, 4 => 25, 5 => 50];
        $newXpChange = $xpMap[$stars];
        $oldXpChange = $oldStars > 0 ? $xpMap[$oldStars] : 0;

        $xpDiff = $newXpChange - $oldXpChange;

        if ($xpDiff != 0) {
            $cnx->prepare("UPDATE students SET xp = GREATEST(0, xp + ?) WHERE id = ?")->execute([$xpDiff, $appData['student_id']]);
            // (Removed xp_logs insert since table doesn't exist)
        }
    } else if ($oldStars > 0) {
        // If stars removed
        $xpMap = [1 => -30, 2 => -10, 3 => 10, 4 => 25, 5 => 50];
        $xpDiff = -($xpMap[$oldStars]);
        $cnx->prepare("UPDATE students SET xp = GREATEST(0, xp + ?) WHERE id = ?")->execute([$xpDiff, $appData['student_id']]);
        // (Removed xp_logs insert since table doesn't exist)
    }

    flash('success', 'Évaluation et notes mises à jour avec succès.', $redirect);
}

/* ── Schedule interview ───────────────────────────────────────────────────── */
if ($action === 'schedule_interview') {
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $scheduledAt = trim($_POST['scheduled_at'] ?? '');
    $type = $_POST['interview_type'] ?? 'online';
    $link = trim($_POST['interview_link'] ?? '');
    $notes = trim($_POST['interview_notes'] ?? '');

    if (!$scheduledAt) {
        flash('error', 'La date de l\'entretien est obligatoire.', $redirect);
    }
    if (scheduleInterview($cnx, $applicationId, $companyId, $studentId, $scheduledAt, $type, $link, $notes)) {
        addCompanyXP($cnx, $companyId, $userId, 15, "Entretien planifié");
        flash('success', 'Succès : Entretien planifié !', '../view/pages/company/applications.php');
    }
    flash('error', 'Erreur lors de la planification.', $redirect);
}

/* ── Update interview status ──────────────────────────────────────────────── */
if ($action === 'update_interview_status') {
    $interviewId = (int) ($_POST['interview_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    if (!in_array($newStatus, ['done', 'cancelled'])) {
        flash('error', 'Statut d\'entretien invalide.', $redirect);
    }
    $cnx->prepare("UPDATE interviews SET status=:s WHERE id=:id AND company_id=:cid")
        ->execute([':s' => $newStatus, ':id' => $interviewId, ':cid' => $companyId]);
    $msg = $newStatus === 'done' ? 'Succès : Entretien marqué terminé.' : 'Entretien annulé.';
    flash('success', $msg, '../view/pages/company/interviews.php');
}

/* ── Update company profile ───────────────────────────────────────────────── */
if ($action === 'update_company_profile') {
    if (empty(trim($_POST['company_name'] ?? ''))) {
        flash('error', 'Le nom de l\'entreprise est obligatoire.', $redirect);
    }

    // Handle logo upload
    // NOTE: make sure uploads/logos/ directory exists on the server
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            flash('error', 'Format logo invalide. Utilisez JPG, PNG ou WebP.', $redirect);
        }
        $logoName = "logo_{$companyId}_" . time() . ".$ext";
        move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . "/../uploads/logos/$logoName");
        $_POST['logo'] = $logoName;
    }

    // Handle cover image upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            flash('error', 'Format image couverture invalide.', $redirect);
        }
        $coverName = "cover_{$companyId}_" . time() . ".$ext";
        move_uploaded_file($_FILES['cover_image']['tmp_name'], __DIR__ . "/../uploads/logos/$coverName");
        $_POST['cover_image'] = $coverName;
    }

    if (updateCompanyProfile($cnx, $companyId, $_POST)) {
        $chk = $cnx->prepare("SELECT id FROM xp_logs WHERE user_id = :uid AND reason = 'Profil complété'");
        $chk->execute([':uid' => $userId]);
        if (!$chk->fetch()) {
            addCompanyXP($cnx, $companyId, $userId, 25, "Profil complété");
        }
        flash('success', 'Succès : Profil mis à jour !', '../view/pages/company/profile.php');
    }
    flash('error', 'Erreur lors de la mise à jour du profil.', $redirect);
}

/* ═══════════════════════════════════════════════════════════════
   INVITATIONS
═══════════════════════════════════════════════════════════════ */

if ($action === 'send_invitation') {
    if ($_SESSION['user_role'] !== 'company') {
        flash('error', 'Accès refusé.', '../view/pages/company/students_search.php');
    }

    $receiverId = (int) ($_POST['receiver_id'] ?? 0);
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $redirect = $_POST['redirect'] ?? '../view/pages/company/students_search.php';

    if ($receiverId === 0 || $offerId === 0) {
        flash('error', 'Étudiant ou Offre invalide.', $redirect);
    }

    // Vérifie doublon pour ce couple (étudiant, offre)
    $check = $cnx->prepare("SELECT id FROM invitations WHERE sender_id=:s AND receiver_id=:r AND offer_id=:o");
    $check->execute([':s' => $userId, ':r' => $receiverId, ':o' => $offerId]);
    if ($check->fetch()) {
        flash('error', 'Invitation déjà envoyée à cet étudiant pour cette offre.', $redirect);
    }

    // Récupère nom company
    $companyRow = $cnx->prepare("SELECT company_name FROM companies WHERE user_id=:uid");
    $companyRow->execute([':uid' => $userId]);
    $companyName = $companyRow->fetchColumn() ?: 'Une entreprise';

    // Récupère titre de l'offre
    $offRow = $cnx->prepare("SELECT title FROM offers WHERE id=:oid");
    $offRow->execute([':oid' => $offerId]);
    $offerTitle = $offRow->fetchColumn() ?: 'un poste';

    // INSERT invitation
    $ins = $cnx->prepare("INSERT INTO invitations (sender_id, receiver_id, offer_id, message, status) VALUES (:s,:r,:o,:m,'pending')");
    $ins->execute([':s' => $userId, ':r' => $receiverId, ':o' => $offerId, ':m' => $message]);

    // INSERT notification pour l'étudiant avec lien vers sa page notifications
    $notifMsg = $companyName . " vous a envoyé une invitation pour l'offre : \"" . $offerTitle . "\".";
    $notifLink = "../view/pages/student/notifications.php";
    $notif = $cnx->prepare("INSERT INTO notifications (user_id, title, message, type, link, is_read, created_at)
                            VALUES (:uid, 'Invitation reçue', :msg, 'invitation', :link, 0, NOW())");
    $notif->execute([':uid' => $receiverId, ':msg' => $notifMsg, ':link' => $notifLink]);

    flash('success', 'Invitation envoyée avec succès !', $redirect);
}

if ($action === 'invite_student_ai') {
    if ($_SESSION['user_role'] !== 'company') { exit(); }
    $offerId   = (int)($_POST['offer_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $redirect = $_SERVER['HTTP_REFERER'] ?? '../view/pages/company/ai_students.php';

    if ($offerId && $studentId) {
        // Vérifie si candidature existe déjà
        $check = $cnx->prepare("SELECT id FROM applications WHERE offer_id=? AND student_id=?");
        $check->execute([$offerId, $studentId]);
        if (!$check->fetch()) {
            $ins = $cnx->prepare("INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score, created_at) VALUES (?, ?, 'Invitation IA — recommandé automatiquement', 'shortlisted', 0, NOW())");
            $ins->execute([$offerId, $studentId]);
        }
        // Notification à l'étudiant
        $notif = $cnx->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) SELECT user_id, 'Invitation IA', 'Une entreprise vous a invité à postuler via IA !', 'invitation', NOW() FROM students WHERE id=?");
        $notif->execute([$studentId]);
        
        flash('success', 'Étudiant invité avec succès ! Une candidature a été générée.', $redirect);
    }
    flash('error', 'Erreur lors de l\'invitation.', $redirect);
}

if ($action === 'respond_invitation') {
    if ($_SESSION['user_role'] !== 'student') {
        flash('error', 'Accès refusé.', '../view/pages/student/notifications.php');
    }

    $invitationId = (int) ($_POST['invitation_id'] ?? 0);
    $response = $_POST['response'] ?? '';
    $redirect = $_POST['redirect'] ?? '../view/pages/student/notifications.php';

    if (!in_array($response, ['accepted', 'refused'])) {
        flash('error', 'Réponse invalide.', $redirect);
    }

    // Vérifie que l'invitation appartient bien à cet étudiant
    $check = $cnx->prepare("SELECT i.*, c.company_name, u.id as company_user_id
                            FROM invitations i
                            LEFT JOIN companies c ON i.sender_id = c.user_id
                            LEFT JOIN users u ON i.sender_id = u.id
                            WHERE i.id=:id AND i.receiver_id=:rid AND i.status='pending'");
    $check->execute([':id' => $invitationId, ':rid' => $userId]);
    $inv = $check->fetch();

    if (!$inv)
        flash('error', 'Invitation introuvable.', $redirect);

    // Met à jour le statut
    $upd = $cnx->prepare("UPDATE invitations SET status=:s WHERE id=:id");
    $upd->execute([':s' => $response, ':id' => $invitationId]);

    // IF ACCEPTED: Auto-generate application
    if ($response === 'accepted') {
        $student = getStudentDetails($cnx, $userId);
        $studentId = $student['student_id'];
        $offerId = $inv['offer_id'];

        // Check for existing application
        $chk = $cnx->prepare("SELECT id FROM applications WHERE offer_id=:o AND student_id=:s");
        $chk->execute([':o' => $offerId, ':s' => $studentId]);
        $app = $chk->fetch();

        if (!$app) {
            // Create new accepted application
            $insApp = $cnx->prepare("INSERT INTO applications (offer_id, student_id, cover_letter, status, created_at) 
                                     VALUES (:o, :s, 'Accepted via Invitation', 'accepted', NOW())");
            $insApp->execute([':o' => $offerId, ':s' => $studentId]);
        } else {
            // Upgrade existing application to accepted
            $updApp = $cnx->prepare("UPDATE applications SET status='accepted' WHERE id=:id");
            $updApp->execute([':id' => $app['id']]);
        }

        // Award XP to student (+50 for "applying")
        addXP($cnx, $userId, 50, "Accepting a job invitation");

        // Award XP to company (+20 for "hiring/accepting")
        $compRow = $cnx->prepare("SELECT id FROM companies WHERE user_id = :uid");
        $compRow->execute([':uid' => $inv['company_user_id']]);
        $cData = $compRow->fetch(PDO::FETCH_ASSOC);
        if ($cData) {
            addCompanyXP($cnx, $cData['id'], $inv['company_user_id'], 20, "Student accepted invitation");
        }
    }

    // Notifie la company
    $studentName = $cnx->query("SELECT name FROM users WHERE id=$userId")->fetchColumn();
    $msg = $response === 'accepted'
        ? "$studentName a accepté votre invitation ! Une candidature a été automatiquement générée et acceptée. +20 XP gagnés."
        : "$studentName a refusé votre invitation.";

    $notif = $cnx->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                            VALUES (:uid, 'Réponse à votre invitation', :msg, 'invitation', 0, NOW())");
    $notif->execute([':uid' => $inv['company_user_id'], ':msg' => $msg]);

    $successMsg = $response === 'accepted' ? 'Invitation acceptée ! +50 XP gagnés.' : 'Invitation refusée.';
    flash('success', $successMsg, $redirect);
}

// ── Unknown action fallback ──────────────────────────────────────────────────
flash('error', "Action inconnue: $action", $redirect);
