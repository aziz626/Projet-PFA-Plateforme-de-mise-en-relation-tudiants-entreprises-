<?php
session_start();
require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');
require_once('../../../controller/traitement.php');

// Security Check (Temporarily bypassed implicitly by session set in views, but good to have)
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: ../public/login.php");
    exit();
}

$admin_action = $_POST['admin_action'] ?? '';
$redirect = $_POST['redirect'] ?? 'dashboard';

switch ($admin_action) {
    // USER ACTIONS
    case 'update_user':
        admin_updateUser($cnx, $_POST);
        admin_logAction($cnx, $_SESSION['user_id'], 'update_user', "Updated info for user ID: " . $_POST['user_id']);
        break;
    case 'activate_user':
        admin_updateUserStatus($cnx, $_POST['user_id'], 'active');
        admin_logAction($cnx, $_SESSION['user_id'], 'activate_user', "Activated user ID: " . $_POST['user_id']);
        break;
    case 'suspend_user':
        admin_updateUserStatus($cnx, $_POST['user_id'], 'suspended');
        admin_logAction($cnx, $_SESSION['user_id'], 'suspend_user', "Suspended user ID: " . $_POST['user_id']);
        break;
    case 'delete_user':
        admin_deleteUser($cnx, $_POST['user_id']);
        admin_logAction($cnx, $_SESSION['user_id'], 'delete_user', "Deleted user ID: " . $_POST['user_id']);
        break;

    // COMPANY ACTIONS
    case 'verify_company':
        $companyId = (int)($_POST['company_id'] ?? 0);
        $userId    = (int)($_POST['user_id']    ?? 0);
        $success = admin_verifyCompany($cnx, $companyId, $userId);
        if ($success) {
            admin_logAction($cnx, $_SESSION['user_id'], 'verify_company', "Verified company ID: " . $companyId);
            createNotification($cnx, $userId, '<i class="bi bi-balloon-fill"></i> Compte vérifié !', 'Votre entreprise a été vérifiée par l\'administrateur. Vos offres sont maintenant visibles avec le badge ✓.', 'system', '../company/dashboard.php');
        }
        $redirect = $_POST['redirect'] ?? 'companies';
        break;

    case 'unverify_company':
        $companyId = (int)($_POST['company_id'] ?? 0);
        $success = admin_unverifyCompany($cnx, $companyId);
        if ($success) admin_logAction($cnx, $_SESSION['user_id'], 'unverify_company', "Unverified company ID: " . $companyId);
        $redirect = $_POST['redirect'] ?? 'companies';
        break;

    case 'suspend_company':
        $companyId = (int)($_POST['company_id'] ?? 0);
        $userId    = (int)($_POST['user_id']    ?? 0);
        $success = admin_suspendCompany($cnx, $companyId, $userId);
        if ($success) {
            admin_logAction($cnx, $_SESSION['user_id'], 'suspend_company', "Suspended company ID: " . $companyId);
            createNotification($cnx, $userId, '⛔ Compte suspendu', 'Votre compte entreprise a été suspendu par l\'administrateur.', 'system', null);
        }
        $redirect = $_POST['redirect'] ?? 'companies';
        break;

    // COURSE ACTIONS
    case 'approve_course':
        $courseId = (int)($_POST['course_id'] ?? 0);
        $cnx->prepare("UPDATE courses SET status='approved' WHERE id=?")->execute([$courseId]);
        $cr = $cnx->prepare("SELECT creator_id, title FROM courses WHERE id=?");
        $cr->execute([$courseId]);
        $courseData = $cr->fetch(PDO::FETCH_ASSOC);
        if ($courseData) {
            admin_logAction($cnx, $_SESSION['user_id'], 'approve_course', "Approved course ID: $courseId (\"" . $courseData['title'] . "\")");
            createNotification($cnx, $courseData['creator_id'], '✅ Cours approuvé !', "Votre cours \"" . $courseData['title'] . "\" a été approuvé et est maintenant visible.", 'course', '../student/course_detail.php?id=' . $courseId);
        }
        $redirect = $_POST['redirect'] ?? 'courses';
        break;

    case 'reject_course':
        $courseId = (int)($_POST['course_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Non conforme aux standards.');
        $cnx->prepare("UPDATE courses SET status='rejected' WHERE id=?")->execute([$courseId]);
        $cr = $cnx->prepare("SELECT creator_id, title FROM courses WHERE id=?");
        $cr->execute([$courseId]);
        $courseData = $cr->fetch(PDO::FETCH_ASSOC);
        if ($courseData) {
            admin_logAction($cnx, $_SESSION['user_id'], 'reject_course', "Rejected course ID: $courseId (\"" . $courseData['title'] . "\") - Reason: $reason");
            createNotification($cnx, $courseData['creator_id'], '❌ Cours refusé', "Votre cours \"" . $courseData['title'] . "\" a été refusé. Raison : " . $reason, 'course', '../student/courses.php?tab=mine');
        }
        $redirect = $_POST['redirect'] ?? 'courses';
        break;

    case 'delete_course':
        admin_deleteCourse($cnx, $_POST['course_id']);
        admin_logAction($cnx, $_SESSION['user_id'], 'delete_course', "Deleted course ID: " . $_POST['course_id']);
        break;

    // OFFER ACTIONS
    case 'activate_offer':
        admin_updateOfferStatus($cnx, $_POST['offer_id'], 'active');
        admin_logAction($cnx, $_SESSION['user_id'], 'activate_offer', "Activated offer ID: " . $_POST['offer_id']);
        break;
    case 'close_offer':
        admin_updateOfferStatus($cnx, $_POST['offer_id'], 'closed');
        admin_logAction($cnx, $_SESSION['user_id'], 'close_offer', "Closed offer ID: " . $_POST['offer_id']);
        break;
    case 'delete_offer':
        admin_deleteOffer($cnx, $_POST['offer_id']);
        admin_logAction($cnx, $_SESSION['user_id'], 'delete_offer', "Deleted offer ID: " . $_POST['offer_id']);
        break;
}

// ── Smart Redirect Exit ──────────────────────────────────────────────────────
$finalUrl = $redirect;
if (strpos($finalUrl, '.php') === false) {
    $finalUrl .= ".php";
}

$sep = (strpos($finalUrl, '?') === false) ? '?' : '&';
header("Location: " . $finalUrl . $sep . "success=1");
exit();
