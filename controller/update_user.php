<?php
require_once(__DIR__ . "/../config/database.php");
require_once(__DIR__ . "/traitement.php");

session_start();

// Guard: only admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('location:../view/pages/public/login.php');
    exit();
}

if (isset($_POST['user_id'])) {
    $data = [
        'id'     => (int) $_POST['user_id'],
        'name'   => $_POST['name'] ?? '',
        'email'  => $_POST['email'] ?? '',
        'role'   => $_POST['role'] ?? 'student',
        'status' => $_POST['status'] ?? 'active'
    ];

    $res = UpdateUser($cnx, $data);

    if ($res) {
        header('location:../view/pages/admin/users.php?modif=ok');
    } else {
        header('location:../view/pages/admin/users.php?modif=error');
    }
    exit();
}
?>
