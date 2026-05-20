<?php
require_once(__DIR__ . "/../config/database.php");
require_once(__DIR__ . "/traitement.php");
require_once(__DIR__ . "/company_traitement.php");

session_start();

// Guard: only company or admin can delete offers
if (!isset($_SESSION['user_id'])) {
    header('location:../view/pages/public/login.php');
    exit();
}

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    // Get company_id for ownership check
    $company = getCompanyDetails($cnx, $_SESSION['user_id']);
    $companyId = (int) ($company['company_id'] ?? 0);

    $res = deleteOffer($cnx, $id, $companyId);

    if ($res) {
        header('location:../view/pages/company/offers.php?delete=ok');
    } else {
        header('location:../view/pages/company/offers.php?delete=error');
    }
    exit();
}
?>
