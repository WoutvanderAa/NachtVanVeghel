<?php
// matches.php
require __DIR__ . '/../Includes/db.php';
require __DIR__ . '/../Includes/tournament_functions.php';

if (!isset($_GET['tournament_id'])) {
    die("Geen toernooi opgegeven.");
}

$tournamentId = (int)$_GET['tournament_id'];
$roundFilter  = isset($_GET['round']) ? (int)$_GET['round'] : null;
$msg          = $_GET['msg'] ?? '';

// Toernooi ophalen
$t = getTournament($pdo, $tournamentId);
if (!$t) {
    die("Toernooi niet gevonden.");
}

// Huidige ronde als default filter
if ($roundFilter === 0 || $roundFilter === null) {
    $roundFilter = (int)$t['current_round'];
    if ($roundFilter === 0) {
        $roundFilter = 1; // als er nog niets is, gewoon ronde 1 tonen
    }
}

// Matches ophalen
if ($roundFilter) {
    $stmt = $pdo->prepare("
        SELECT 
            m.*,
            r1.student_name AS p1_name,
            r1.class_name   AS p1_class,
            r2.student_name AS p2_name,
            r2.class_name   AS p2_class
        FROM matches m
        LEFT JOIN registrations r1 ON m.player1_registration_id = r1.id
        LEFT JOIN registrations r2 ON m.player2_registration_id = r2.id
        WHERE m.tournament_id = ?
          AND m.round_number = ?
        ORDER BY m.id
    ");
    $stmt->execute([$tournamentId, $roundFilter]);
} else {
    $stmt = $pdo->prepare("
        SELECT 
            m.*,
            r1.student_name AS p1_name,
            r1.class_name   AS p1_class,
            r2.student_name AS p2_name,
            r2.class_name   AS p2_class
        FROM matches m
        LEFT JOIN registrations r1 ON m.player1_registration_id = r1.id
        LEFT JOIN registrations r2 ON m.player2_registration_id = r2.id
        WHERE m.tournament_id = ?
        ORDER BY m.round_number, m.id
    ");
    $stmt->execute([$tournamentId]);
}

$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-4">
    <h2>Wedstrijden – <?= htmlspecialchars($t['title']) ?></h2>

    <p>
        <strong>Locatie:</strong> <?= htmlspecialchars($t['location']) ?><br>
        <strong>Huidige fase:</strong> <?= htmlspecialchars($t['phase']) ?><br>
        <strong>Huidige ronde:</strong> <?= (int)$t['current_round'] ?>
    </p>

    <?php if ($msg): ?>
        <div class="alert alert-info">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
        <div class="col-auto">
            <label for="round" class="col-form-label">Ronde:</label>
        </div>
        <div class="col-auto">
            <select name="round" id="round" class="form-select">
                <?php for ($r = 1; $r <= 4; $r++): ?>
                    <option value="<?= $r ?>" <?= $r === $roundFilter ? 'selected' : '' ?>>
                        Ronde <?= $r ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-secondary">Toon</button>
        </div>
    </form>

    <?php if (empty($matches)): ?>
        <div class="alert alert-warning">
            Er zijn (nog) geen wedstrijden voor deze ronde.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Ronde</th>
                        <th>Speler 1</th>
                        <th>Speler 2</th>
                        <th>Resultaat</th>
                        <th>Actie</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($matches as $index => $m): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= (int)$m['round_number'] ?></td>
                        <td>
                            <?php if ($m['p1_name']): ?>
                                <?= htmlspecialchars($m['p1_name']) ?>
                                <?php if ($m['p1_class']): ?>
                                    <span class="text-info">(<?= htmlspecialchars($m['p1_class']) ?>)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($m['result'] === 'bye'): ?>
                                <em>Bye</em>
                            <?php elseif ($m['p2_name']): ?>
                                <?= htmlspecialchars($m['p2_name']) ?>
                                <?php if ($m['p2_class']): ?>
                                    <span class="text-info">(<?= htmlspecialchars($m['p2_class']) ?>)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            switch ($m['result']) {
                                case 'pending':
                                    echo '<span class="badge bg-secondary">Nog niet ingevuld</span>';
                                    break;
                                case 'p1_win':
                                    echo '<span class="badge bg-success">Win: speler 1</span>';
                                    break;
                                case 'p2_win':
                                    echo '<span class="badge bg-success">Win: speler 2</span>';
                                    break;
                                case 'draw':
                                    echo '<span class="badge bg-warning text-dark">Gelijkspel</span>';
                                    break;
                                case 'bye':
                                    echo '<span class="badge bg-info text-dark">Bye (auto-win speler 1)</span>';
                                    break;
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($m['result'] === 'pending'): ?>
                                <form action="update_match.php" method="post" class="d-flex flex-column flex-md-row gap-1">
                                    <input type="hidden" name="match_id" value="<?= $m['id'] ?>">
                                    <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
                                    <input type="hidden" name="round" value="<?= $roundFilter ?>">
                                    <?php if (function_exists('getCsrfToken')): ?>
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                                    <?php endif; ?>

                                    <select name="result" class="form-select form-select-sm">
                                        <option value="p1_win">
                                            Win speler 1
                                            <?php if ($m['p1_name']) echo ' (' . htmlspecialchars($m['p1_name']) . ')'; ?>
                                        </option>

                                        <?php if ($m['p2_name']): ?>
                                            <option value="p2_win">
                                                Win speler 2 (<?= htmlspecialchars($m['p2_name']) ?>)
                                            </option>
                                        <?php endif; ?>

                                        <?php if ($m['phase'] !== 'knockout'): ?>
                                            <option value="draw">Gelijkspel</option>
                                        <?php endif; ?>
                                    </select>

                                    <button class="btn btn-sm btn-success">
                                        Opslaan
                                    </button>
                                </form>
                            <?php else: ?>
                                <em>Reeds ingevuld</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <a href="tournament.php?id=<?= $tournamentId ?>" class="btn btn-secondary mt-3">
        ← Terug naar toernooi
    </a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
