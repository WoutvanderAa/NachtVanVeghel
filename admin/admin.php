<?php
require __DIR__ . '/../includes/db.php';

// ===== ADMIN KEY =====
// Kies hier je eigen geheime sleutel en gebruik diezelfde in update_status.php
$ADMIN_KEY = "D4gVAnV3Gh3L"; // <-- VERANDER DIT naar iets van jezelf

// Toegang controleren via ?key=...
if (!isset($_GET['key']) || $_GET['key'] !== $ADMIN_KEY) {
    http_response_code(403);
    die("<h1>403 Forbidden</h1><p>Geen toegang.</p>");
}

// Alle toernooien ophalen
$stmt = $pdo->query("
    SELECT t.*,
           (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id) AS current_players
    FROM tournaments t
    ORDER BY t.start_time ASC
");
$tournaments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Admin — Toernooistatus</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body class="bg-dark text-light">

<div class="container py-4">
    <h1 class="mb-3">🔐 Admin — Toernooistatus</h1>
    <p class="text-info mb-4">
        Je kunt hier de status van toernooien aanpassen.  
        Gebruik deze pagina alleen als docent/organisatie.
    </p>

    <table class="table table-dark table-striped table-bordered align-middle">
        <thead>
            <tr>
                <th>ID</th>
                <th>Naam</th>
                <th>Type</th>
                <th>Starttijd</th>
                <th>Deelnemers</th>
                <th>Huidige status</th>
                <th>Wijzig status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tournaments as $t): ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td>
                    <?= htmlspecialchars($t['title']) ?><br>
                    <small>
                        <a href="/NachtvanVeghel/pages/tournament.php?id=<?= $t['id'] ?>" target="_blank">
                            Bekijk publieke pagina
                        </a>
                    </small>
                </td>
                <td><?= htmlspecialchars($t['game_type']) ?></td>
                <td><?= date('H:i', strtotime($t['start_time'])) ?></td>
                <td><?= $t['current_players'] ?>/<?= $t['max_players'] ?></td>
                <td>
                    <span class="badge bg-info"><?= htmlspecialchars($t['status']) ?></span>
                </td>
                <td style="width: 280px;">
                    <form action="update_status.php" method="post" class="d-flex flex-column gap-2">
                        <!-- CSRF token -->
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                        <!-- admin key doorgeven -->
                        <input type="hidden" name="key" value="<?= htmlspecialchars($ADMIN_KEY) ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $t['id'] ?>">

                        <div class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm">
                                <option value="open"    <?= $t['status'] === 'open'    ? 'selected' : '' ?>>open</option>
                                <option value="running" <?= $t['status'] === 'running' ? 'selected' : '' ?>>running</option>
                                <option value="full"    <?= $t['status'] === 'full'    ? 'selected' : '' ?>>full</option>
                                <option value="closed"  <?= $t['status'] === 'closed'  ? 'selected' : '' ?>>closed</option>
                            </select>

                            <button class="btn btn-success btn-sm">
                                Opslaan
                            </button>
                        </div>

                        <a href="/NachtvanVeghel/admin/participants.php?key=<?= urlencode($ADMIN_KEY) ?>&tournament_id=<?= $t['id'] ?>"
                        class="btn btn-outline-info btn-sm">
                            Beheer deelnemers
                        </a>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
