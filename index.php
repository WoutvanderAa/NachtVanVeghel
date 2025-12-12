<?php
// index.php
require __DIR__ . '/includes/db.php';
include __DIR__ . '/includes/header.php';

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
        <div class="p-4 mb-3 bg-success bg-opacity-25 rounded-3">
            <h1 class="mb-3">Kerst Game & Bordspel Toernooien 🎮</h1>
            <p class="mb-1"><strong>Donderdag 18 december · 09:00–15:00</strong></p>
            <p class="mb-2">
                We beginnen met een gezellig kerstontbijt en daarna spelen we de hele dag games en bordspellen.
            </p>
            <ul class="mb-0">
                <li>Maak je eigen toernooi aan</li>
                <li>Bekijk welke toernooien er gepland staan</li>
                <li>Schrijf je in en word kerstkampioen 🎄🏆</li>
            </ul>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="/NachtvanVeghel/pages/new_tournament.php" class="btn btn-success">
                + Nieuw toernooi aanmaken
            </a>
            <a href="/NachtvanVeghel/pages/all_tournaments.php" class="btn btn-outline-light">
                Bekijk alle aankomende toernooien
            </a>
        </div>
    </div>
</div>

<?php if (!empty($nextTournaments)): ?>
    <div class="row mb-2">
        <div class="col-12">
            <h2 class="h4">⏰ Eerstvolgende toernooien</h2>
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

                        <a href="/NachtvanVeghel/pages/tournament.php?id=<?= $t['id'] ?>"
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
