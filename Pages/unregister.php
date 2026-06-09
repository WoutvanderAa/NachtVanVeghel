<?php
require __DIR__ . '/../includes/db.php';

if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Ongeldige formulieractie. Probeer het opnieuw.');
}

$studentName  = trim($_POST['student_name'] ?? '');
$tournamentId = (int)($_POST['tournament_id'] ?? 0);

if (!$studentName || !$tournamentId) {
    header("Location: tournament.php?id={$tournamentId}");
    exit;
}

// Controleer of het toernooi nog niet gestart is
$stmt = $pdo->prepare("SELECT status FROM tournaments WHERE id = ?");
$stmt->execute([$tournamentId]);
$tournament = $stmt->fetch();

if (!$tournament || !in_array($tournament['status'], ['open', 'full'])) {
    header("Location: tournament.php?id={$tournamentId}&error=already_started");
    exit;
}

// Zoek de inschrijving op naam (case-insensitief)
$stmt = $pdo->prepare("
    SELECT id FROM registrations
    WHERE tournament_id = ? AND LOWER(student_name) = LOWER(?)
    LIMIT 1
");
$stmt->execute([$tournamentId, $studentName]);
$reg = $stmt->fetch();

if (!$reg) {
    header("Location: tournament.php?id={$tournamentId}&error=not_found");
    exit;
}

$stmt = $pdo->prepare("DELETE FROM registrations WHERE id = ?");
$stmt->execute([$reg['id']]);

header("Location: tournament.php?id={$tournamentId}&msg=" . urlencode($studentName . ' is uitgeschreven.'));
exit;
