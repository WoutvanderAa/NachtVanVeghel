<?php
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/tournament_functions.php';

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

$full            = $t['current_players'] >= $t['max_players'];
$canRegister     = !$full && in_array($t['status'], ['open', 'full', 'registration']);
$canUnregister   = in_array($t['status'], ['open', 'full']);

$hasPendingMatches = false;
$currentRound = (int)($t['current_round'] ?? 0);
if ($currentRound > 0) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM matches
        WHERE tournament_id = ? AND round_number = ? AND result = 'pending'
    ");
    $stmt->execute([$t['id'], $currentRound]);
    $hasPendingMatches = $stmt->fetchColumn() > 0;
}
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<!-- Toernooi info -->
<div class="card bg-secondary text-light border-0 mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <h2 class="mb-0"><?= htmlspecialchars($t['title']) ?></h2>
            <?= renderStatusBadge($t) ?>
        </div>

        <p class="mb-1"><strong>Locatie:</strong> <?= htmlspecialchars($t['location']) ?></p>
        <p class="mb-1">
            <strong>Starttijd:</strong>
            <?= date('H:i', strtotime($t['start_time'])) ?>
            <span class="badge bg-info text-dark ms-2"
                  data-countdown="<?= htmlspecialchars(str_replace(' ', 'T', $t['start_time'])) ?>">
            </span>
        </p>
        <p class="mb-0">
            <strong>Deelnemers:</strong>
            <?= $t['current_players'] ?>/<?= $t['max_players'] ?>
        </p>

        <?php if (!empty($t['description'])): ?>
            <p class="mt-3 mb-0 text-light opacity-75"><?= nl2br(htmlspecialchars($t['description'])) ?></p>
        <?php endif; ?>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Ingeschreven deelnemers -->
<h4 class="mb-3">Ingeschreven deelnemers</h4>

<?php if (!$regs): ?>
    <p class="text-muted mb-4">Nog niemand ingeschreven. Wees de eerste!</p>
<?php else: ?>
    <ul class="list-group mb-4">
        <?php foreach ($regs as $r): ?>
            <li class="list-group-item bg-secondary text-light">
                <?= htmlspecialchars($r['student_name']) ?>
                <?php if ($r['class_name']): ?>
                    <span class="text-info ms-1">(<?= htmlspecialchars($r['class_name']) ?>)</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- Inschrijven + Uitschrijven naast elkaar -->
<div class="row g-3 mb-4">

    <!-- INSCHRIJVEN -->
    <div class="col-12 col-md-6">
        <div class="card bg-secondary text-light h-100">
            <div class="card-body">
                <h5 class="card-title text-success mb-3">Inschrijven</h5>

                <?php if ($t['status'] === 'closed' || $t['status'] === 'running'): ?>
                    <p class="text-muted mb-0">Inschrijven is niet meer mogelijk — het toernooi is al gestart.</p>
                <?php elseif ($full): ?>
                    <p class="text-danger mb-0">Dit toernooi zit vol.</p>
                <?php else: ?>
                    <?php if ($error === 'already_registered'): ?>
                        <div class="alert alert-warning py-2">Je staat al ingeschreven.</div>
                    <?php elseif ($error === 'full'): ?>
                        <div class="alert alert-danger py-2">Het toernooi is net vol geraakt.</div>
                    <?php endif; ?>

                    <form action="register.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                        <input type="hidden" name="tournament_id" value="<?= $t['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Naam</label>
                            <input name="student_name" class="form-control bg-dark text-light border-secondary" required placeholder="Jouw naam">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Klas</label>
                            <input name="class_name" class="form-control bg-dark text-light border-secondary" placeholder="bijv. 4A">
                        </div>
                        <button class="btn btn-success w-100">Inschrijven</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- UITSCHRIJVEN -->
    <div class="col-12 col-md-6">
        <div class="card bg-secondary text-light h-100">
            <div class="card-body">
                <h5 class="card-title text-danger mb-3">Uitschrijven</h5>

                <?php if (!$canUnregister): ?>
                    <p class="text-muted mb-0">Uitschrijven is niet meer mogelijk — het toernooi is al gestart.</p>
                <?php elseif (!$regs): ?>
                    <p class="text-muted mb-0">Er zijn nog geen deelnemers om uit te schrijven.</p>
                <?php else: ?>
                    <?php if ($error === 'not_found'): ?>
                        <div class="alert alert-warning py-2">Die naam staat niet ingeschreven voor dit toernooi.</div>
                    <?php elseif ($error === 'already_started'): ?>
                        <div class="alert alert-warning py-2">Het toernooi is al gestart — uitschrijven niet meer mogelijk.</div>
                    <?php endif; ?>

                    <p class="text-muted small mb-3">Vul je naam in zoals je die hebt ingeschreven.</p>
                    <form action="unregister.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                        <input type="hidden" name="tournament_id" value="<?= $t['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Naam</label>
                            <input name="student_name" class="form-control bg-dark text-light border-secondary" required placeholder="Jouw naam">
                        </div>
                        <button class="btn btn-outline-danger w-100">Uitschrijven</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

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
