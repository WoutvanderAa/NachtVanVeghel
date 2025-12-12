<?php
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/tournament_functions.php';

function renderStatusBadge(array $t): string {
    $isFull = ($t['current_players'] ?? 0) >= ($t['max_players'] ?? 999999);

    // Explicit status heeft voorrang
    if ($t['status'] === 'closed') {
        return '<span class="badge bg-danger">Afgesloten</span>';
    }
    if ($t['status'] === 'running') {
        return '<span class="badge bg-primary">Gestart</span>';
    }
    if ($t['status'] === 'full' || $isFull) {
        return '<span class="badge bg-warning text-dark">Vol</span>';
    }
    return '<span class="badge bg-success">Open</span>';
}

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT t.*,
           (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id) AS current_players
    FROM tournaments t
    WHERE t.id = ?
");
$stmt->execute([$id]);
$t = $stmt->fetch();

if (!$t) { 
    die("Toernooi niet gevonden"); 
}

$stmt = $pdo->prepare("SELECT * FROM registrations WHERE tournament_id = ? ORDER BY registered_at");
$stmt->execute([$id]);
$regs = $stmt->fetchAll();

$error = $_GET['error'] ?? '';
$msg   = $_GET['msg']   ?? '';

$full = $t['current_players'] >= $t['max_players'];

// Check of er nog openstaande wedstrijden zijn in de huidige ronde
$hasPendingMatches = false;
$currentRound = (int)($t['current_round'] ?? 0);
if ($currentRound > 0) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM matches
        WHERE tournament_id = ?
          AND round_number = ?
          AND result = 'pending'
    ");
    $stmt->execute([$t['id'], $currentRound]);
    $hasPendingMatches = $stmt->fetchColumn() > 0;
}
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<h2><?= htmlspecialchars($t['title']) ?></h2>
<p><strong>Locatie:</strong> <?= htmlspecialchars($t['location']) ?></p>

<?php if ($msg): ?>
    <div class="alert alert-info">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<p class="card-text mb-1">
    <strong>Starttijd:</strong>
    <?= date('H:i', strtotime($t['start_time'])) ?>
    <span
        class="badge bg-info text-dark ms-2"
        data-countdown="<?= htmlspecialchars(str_replace(' ', 'T', $t['start_time'])) ?>"
    ></span>
</p>

<p><strong>Deelnemers:</strong> <?= $t['current_players'] ?>/<?= $t['max_players'] ?></p>

<hr>

<h3>Deelnemers</h3>

<?php if (!$regs): ?>
    <p>Nog geen deelnemers.</p>
<?php else: ?>
    <ul class="list-group mb-3">
        <?php foreach ($regs as $r): ?>
            <li class="list-group-item bg-secondary text-light">
                <?= htmlspecialchars($r['student_name']) ?>
                <?php if ($r['class_name']): ?>
                    <span class="text-info">(<?= htmlspecialchars($r['class_name']) ?>)</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<hr>

<h3>Inschrijven</h3>

<?php if ($full): ?>
    <div class="alert alert-danger">
        Dit toernooi zit vol.
    </div>
<?php else: ?>

    <?php if ($error === 'already_registered'): ?>
        <div class="alert alert-warning">
            Je staat al ingeschreven voor dit toernooi.
        </div>
    <?php elseif ($error === 'full'): ?>
        <div class="alert alert-danger">
            Dit toernooi is net vol geraakt. Er zijn geen plaatsen meer beschikbaar.
        </div>
    <?php endif; ?>

    <form action="register.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
        <input type="hidden" name="tournament_id" value="<?= $t['id'] ?>">

        <div class="mb-3">
            <label class="form-label">Naam</label>
            <input name="student_name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Klas</label>
            <input name="class_name" class="form-control">
        </div>

        <button class="btn btn-success">Inschrijven</button>
    </form>

<?php endif; ?>

<hr>

<a href="standings.php?tournament_id=<?= $t['id'] ?>" class="btn btn-primary mt-3 mb-3 me-2">
    Bekijk klassement
</a>

<a href="matches.php?tournament_id=<?= $t['id'] ?>" class="btn btn-secondary mt-3 mb-3 me-2">
    Bekijk wedstrijden / vul uitslagen in
</a>

<?php if (!$hasPendingMatches): ?>
    <a href="generate_round.php?tournament_id=<?= $t['id'] ?>" class="btn btn-warning mt-3 mb-3">
        Genereer volgende ronde
    </a>
<?php else: ?>
    <button class="btn btn-warning mt-3 mb-3" disabled>
        Genereer volgende ronde (eerst alle uitslagen invullen)
    </button>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
