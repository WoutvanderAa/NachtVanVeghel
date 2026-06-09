<?php
// === CONFIGURATIE ===
// Pas dit aan als je de site op een ander pad host.
// Draait de site op de root van je domein? Zet dan: define('BASE_URL', '');
// Draait hij in een submap bijv. /nvv? Zet dan: define('BASE_URL', '/nvv');
define('BASE_URL', '/NachtvanVeghel');

// --- SESSIE STARTEN (nodig voor CSRF) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- CSRF HELPER FUNCTIES ---
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function checkCsrfToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// --- DATABASE VERBINDING ---
$host    = 'localhost';
$db      = 'nvv_toernooien';
$user    = 'root';      // pas aan indien nodig
$pass    = '';          // pas aan indien nodig
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit('Database-verbinding mislukt: ' . $e->getMessage());
}
