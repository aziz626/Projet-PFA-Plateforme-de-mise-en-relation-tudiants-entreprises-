<?php
require_once(__DIR__ . "/../config/database.php");
require_once(__DIR__ . "/traitement.php");

session_start();

// Guard
if (!isset($_SESSION['user_id'])) {
    header('location:../view/pages/public/login.php');
    exit();
}

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $res = DeleteCourse($cnx, $id);

    if ($res) {
        header('location:../view/pages/student/courses.php?delete=ok');
    } else {
        header('location:../view/pages/student/courses.php?delete=error');
    }
    exit();
}
?>
