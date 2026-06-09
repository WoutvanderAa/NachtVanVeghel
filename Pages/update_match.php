<?php
// update_match.php
require __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Ongeldige request.");
}

$matchId      = isset($_POST['match_id']) ? (int)$_POST['match_id'] : 0;
$tournamentId = isset($_POST['tournament_id']) ? (int)$_POST['tournament_id'] : 0;
$round        = isset($_POST['round']) ? (int)$_POST['round'] : 1;
$result       = $_POST['result'] ?? '';

if ($matchId <= 0 || $tournamentId <= 0) {
    die("Onjuiste gegevens.");
}

// CSRF check (aangepast naar jouw checkCsrfToken)
if (function_exists('checkCsrfToken') && isset($_POST['csrf_token'])) {
    if (!checkCsrfToken($_POST['csrf_token'])) {
        die("Ongeldige CSRF token.");
    }
}

// Match ophalen
$stmt = $pdo->prepare("SELECT * FROM matches WHERE id = ?");
$stmt->execute([$matchId]);
$match = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$match) {
    die("Match niet gevonden.");
}

if ($match['result'] !== 'pending') {
    // al ingevuld
    header("Location: matches.php?tournament_id={$tournamentId}&round={$round}&msg=" . urlencode("Deze wedstrijd was al ingevuld."));
    exit;
}

// Toegestane resultaten: in knockout GEEN gelijkspel
if ($match['phase'] === 'knockout') {
    $validResults = ['p1_win', 'p2_win'];
} else {
    $validResults = ['p1_win', 'p2_win', 'draw'];
}

if (!in_array($result, $validResults, true)) {
    header("Location: matches.php?tournament_id={$tournamentId}&round={$round}&msg=" . urlencode("Ongeldige uitslag voor deze fase."));
    exit;
}

// Winner bepalen
$winnerId = null;
if ($result === 'p1_win') {
    $winnerId = $match['player1_registration_id'];
} elseif ($result === 'p2_win') {
    $winnerId = $match['player2_registration_id'];
} else { 
    // draw: geen winner_registration_id
    $winnerId = null;
}

// Update uitvoeren
$upd = $pdo->prepare("
    UPDATE matches
    SET result = ?, winner_registration_id = ?, reported_at = NOW()
    WHERE id = ?
");
$upd->execute([$result, $winnerId, $matchId]);

header("Location: matches.php?tournament_id={$tournamentId}&round={$round}&msg=" . urlencode("Uitslag opgeslagen."));
exit;
