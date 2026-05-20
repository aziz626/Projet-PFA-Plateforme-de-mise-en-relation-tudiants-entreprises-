<?php
require_once(__DIR__ . "/../config/database.php");
require_once(__DIR__ . "/traitement.php");

session_start();

// Guard: only admin can delete users
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location:../view/pages/public/login.php');
    exit();
}

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $res = DeleteUser($cnx, $id);

    if ($res) {
        header('location:../view/pages/admin/users.php?delete=ok');
    } else {
        header('location:../view/pages/admin/users.php?delete=error');
    }
    exit();
}
?>
