<?php
// config.php
$dsn = 'mysql:host=localhost;dbname=kerst_toernooien;charset=utf8mb4';
$user = 'root';
$pass = ''; // of jouw wachtwoord

$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
