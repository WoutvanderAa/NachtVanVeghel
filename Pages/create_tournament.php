<?php
require __DIR__ . '/../includes/db.php';

// --- CSRF CHECK ---
if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Ongeldige formulieractie. Probeer het opnieuw.');
}

$title          = $_POST['title'] ?? '';
$game_type      = $_POST['game_type'] ?? '';
$location       = $_POST['location'] ?? '';
$time_only      = $_POST['start_time'] ?? '';
$max_players    = (int)($_POST['max_players'] ?? 0);
$organizer_name = $_POST['organizer_name'] ?? '';
$description    = $_POST['description'] ?? '';

// Datum vastgezet op 25 juni 2026 (dag van het evenement)
$start_time = '2026-06-25 ' . $time_only . ':00';

$stmt = $pdo->prepare("
    INSERT INTO tournaments (title, game_type, location, start_time, max_players, description, organizer_name)
    VALUES (:title, :game_type, :location, :start_time, :max_players, :description, :organizer_name)
");

$stmt->execute([
    ':title'          => $title,
    ':game_type'      => $game_type,
    ':location'       => $location,
    ':start_time'     => $start_time,
    ':max_players'    => $max_players,
    ':description'    => $description,
    ':organizer_name' => $organizer_name,
]);

header('Location: ../index.php');
exit;
