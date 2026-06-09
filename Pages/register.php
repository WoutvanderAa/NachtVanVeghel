<?php
require __DIR__ . '/../includes/db.php';

// --- CSRF CHECK ---
if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Ongeldige formulieractie. Probeer het opnieuw.');
}

$tournament_id = (int)($_POST['tournament_id'] ?? 0);

// rauwe input
$student_name_raw = trim($_POST['student_name'] ?? '');
$class_name_raw   = trim($_POST['class_name'] ?? '');

// normalisatie naar lowercase (voor logica + opslag)
$student_name = mb_strtolower($student_name_raw, 'UTF-8');
$class_name   = mb_strtolower($class_name_raw, 'UTF-8');

if ($tournament_id <= 0 || $student_name === '') {
    header('Location: ../index.php');
    exit;
}

// 1) Check: bestaat deze student (naam+klas) al in dit toernooi?
$dupStmt = $pdo->prepare("
    SELECT COUNT(*) AS cnt
    FROM registrations
    WHERE tournament_id = :tid
      AND student_name = :name
      AND class_name = :class
");
$dupStmt->execute([
    ':tid'   => $tournament_id,
    ':name'  => $student_name,
    ':class' => $class_name,
]);
$dup = $dupStmt->fetchColumn();

if ($dup > 0) {
    header('Location: tournament.php?id=' . $tournament_id . '&error=already_registered');
    exit;
}

// 2) Capacity + insert in transactie
$pdo->beginTransaction();

// Lock het toernooi terwijl we tellen en inschrijven
$stmt = $pdo->prepare("
    SELECT id, max_players,
           (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = tournaments.id) AS current_players
    FROM tournaments
    WHERE id = :id
    FOR UPDATE
");
$stmt->execute([':id' => $tournament_id]);
$t = $stmt->fetch();

if (!$t) {
    $pdo->rollBack();
    header('Location: ../index.php');
    exit;
}

// Check of er nog plek is
if ($t['current_players'] >= $t['max_players']) {
    $pdo->rollBack();
    header('Location: tournament.php?id=' . $tournament_id . '&error=full');
    exit;
}

// Probeer in te schrijven
try {
    $ins = $pdo->prepare("
        INSERT INTO registrations (tournament_id, student_name, class_name)
        VALUES (:tid, :name, :class)
    ");
    $ins->execute([
        ':tid'   => $tournament_id,
        ':name'  => $student_name,   // LET OP: genormaliseerd
        ':class' => $class_name,     // LET OP: genormaliseerd
    ]);

    $pdo->commit();
    header('Location: tournament.php?id=' . $tournament_id);
    exit;
} catch (PDOException $e) {
    $pdo->rollBack();

    // Als de UNIQUE constraint toch afgaat (race condition), netjes terug
    if ($e->getCode() === '23000') { // integrity constraint violation
        header('Location: tournament.php?id=' . $tournament_id . '&error=already_registered');
        exit;
    }

    // Andere fout → simpele foutmelding (voor lokaal gebruik)
    http_response_code(500);
    exit('Er ging iets mis bij het inschrijven: ' . htmlspecialchars($e->getMessage()));
}
