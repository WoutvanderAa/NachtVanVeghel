<?php
// Pages/generate_round.php
require __DIR__ . '/../Includes/tournament_functions.php';

if (!isset($_GET['tournament_id'])) {
    die("Geen toernooi opgegeven.");
}

$tournamentId = (int)$_GET['tournament_id'];

$message = generateNextRound($pdo, $tournamentId);

// terug naar toernooipagina met een message
header("Location: tournament.php?id={$tournamentId}&msg=" . urlencode($message));
exit;
