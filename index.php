<?php
// index.php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tournament_functions.php';
include __DIR__ . '/includes/header.php';

// Eerstvolgende 3 aankomende toernooien
$nextStmt = $pdo->query("
    SELECT t.*,
           (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id) AS current_players
    FROM tournaments t
    WHERE t.start_time >= NOW()
    ORDER BY t.start_time ASC
    LIMIT 3
");
$nextTournaments = $nextStmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 mb-3 bg-nvv-intro rounded-3">
            <h1 class="mb-3">Nacht van Veghel – Game &amp; Bordspel Toernooien</h1>
            <p class="mb-2">
                Maak een toernooi aan, kies je spel, locatie en tijdstip — en laat anderen zich inschrijven.
            </p>
            <ul class="mb-0">
                <li>Maak zelf een toernooi aan</li>
                <li>Kies datum, tijd en locatie</li>
                <li>Schrijf je in en strijd om de eerste plek</li>
            </ul>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/pages/new_tournament.php" class="btn btn-success">
                + Nieuw toernooi aanmaken
            </a>
            <a href="<?= BASE_URL ?>/pages/all_tournaments.php" class="btn btn-outline-light">
                Bekijk alle aankomende toernooien
            </a>
        </div>
    </div>
</div>

<?php if (!empty($nextTournaments)): ?>
    <div class="row mb-2">
        <div class="col-12">
            <h2 class="h4">Eerstvolgende toernooien</h2>
        </div>
    </div>

    <div class="row g-3">
        <?php foreach ($nextTournaments as $t): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 bg-secondary text-light border-light">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5 class="card-title mb-0"><?= htmlspecialchars($t['title']) ?></h5>
                            <?= renderStatusBadge($t) ?>
                        </div>

                        <p class="card-text mb-1">
                            <strong>Tijd:</strong>
                            <?= date('H:i', strtotime($t['start_time'])) ?>
                            <span
                                class="badge bg-info text-dark ms-2"
                                data-countdown="<?= htmlspecialchars(str_replace(' ', 'T', $t['start_time'])) ?>"
                            ></span>
                        </p>

                        <p class="card-text mb-1">
                            <strong>Locatie:</strong>
                            <?= htmlspecialchars($t['location']) ?>
                        </p>
                        <p class="card-text mb-2">
                            <strong>Deelnemers:</strong>
                            <?= $t['current_players'] ?>/<?= $t['max_players'] ?>
                        </p>

                        <a href="<?= BASE_URL ?>/pages/tournament.php?id=<?= $t['id'] ?>"
                           class="btn btn-outline-light mt-auto w-100">
                            Bekijk & schrijf in
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        Er zijn nog geen toernooien gepland. Maak de eerste aan!
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
