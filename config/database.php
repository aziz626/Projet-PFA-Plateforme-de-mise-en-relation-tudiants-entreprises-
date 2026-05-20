<?php
if (defined('TESTING_MODE')) return;

$db_server = "127.0.0.1";
$db_username = "root";
$db_pwd = "";
$db_name = "nextgen";

// Test 3306 first (default), then others.
$ports = [3306, 3307, 3308];
$cnx = null;

foreach ($ports as $port) {
    try {
        $cnx = new PDO(
            "mysql:host=$db_server;port=$port;dbname=$db_name;charset=utf8mb4",
            $db_username,
            $db_pwd,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 1 // Fast timeout (1 sec) to prevent slow page loads
            ]
        );
        break; // connexion réussie, on arrête
    } catch (PDOException $e) {
        $cnx = null;
    }
}

if ($cnx === null) {
    die('<div style=\'font-family:monospace;padding:2rem;background:#fee2e2;color:#991b1b;border-radius:8px;margin:2rem;max-width:600px\'>
        <strong><i class=\'bi bi-x-circle-fill\' style=\'color:#ef4444\'></i> Erreur de connexion MySQL</strong><br><br>Impossible de se connecter à la base de données sur les ports testés.</div>');
}
