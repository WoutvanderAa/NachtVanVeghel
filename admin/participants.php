<?php
require __DIR__ . '/../includes/db.php';

// Zelfde KEY als in admin.php
$ADMIN_KEY = "D4gVAnV3Gh3L"; // zorg dat dit gelijk is in admin.php, update_status.php en hier

if (!isset($_GET['key']) || $_GET['key'] !== $ADMIN_KEY) {
    http_response_code(403);
    die("<h1>403 Forbidden</h1><p>Geen toegang.</p>");
}

$tournament_id = (int)($_GET['tournament_id'] ?? 0);
if ($tournament_id <= 0) {
    die("Ongeldig toernooi-ID.");
}

// Toernooi ophalen
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = :id");
$stmt->execute([':id' => $tournament_id]);
$tournament = $stmt->fetch();

if (!$tournament) {
    die("Toernooi niet gevonden.");
}

// Deelnemers ophalen
$stmt = $pdo->prepare("
    SELECT *
    FROM registrations
    WHERE tournament_id = :id
    ORDER BY registered_at
");
$stmt->execute([':id' => $tournament_id]);
$registrations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Admin — Deelnemers beheren</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body class="bg-dark text-light">
<div class="container py-4">
    <h1 class="mb-3">🔐 Admin — Deelnemers beheren</h1>
    <p class="mb-3">
        Toernooi:
        <strong><?= htmlspecialchars($tournament['title']) ?></strong><br>
        <small>
            <a href="/NachtvanVeghel/admin/admin.php?key=<?= urlencode($ADMIN_KEY) ?>">← Terug naar toernooibeheer</a> ·
            <a href="/NachtvanVeghel/pages/tournament.php?id=<?= $tournament_id ?>" target="_blank">Publieke pagina openen</a>
        </small>
    </p>

    <?php if (empty($registrations)): ?>
        <div class="alert alert-info">
            Er zijn nog geen deelnemers ingeschreven voor dit toernooi.
        </div>
    <?php else: ?>
        <table class="table table-dark table-striped table-bordered align-middle">
            <thead>
            <tr>
                <th>ID</th>
                <th>Naam</th>
                <th>Klas</th>
                <th>Ingeschreven op</th>
                <th>Acties</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($registrations as $r): ?>
                <tr>
                    <td><?= $r['id'] ?></td>
                    <td>
                        <form action="update_status.php" method="post" class="d-flex flex-column flex-md-row gap-2">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                            <input type="hidden" name="key" value="<?= htmlspecialchars($ADMIN_KEY) ?>">
                            <input type="hidden" name="action" value="update_registration">
                            <input type="hidden" name="registration_id" value="<?= $r['id'] ?>">
                            <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">

                            <input
                                type="text"
                                name="student_name"
                                class="form-control form-control-sm"
                                value="<?= htmlspecialchars($r['student_name']) ?>"
                                placeholder="Naam"
                                required
                            >
                    </td>
                    <td>
                            <input
                                type="text"
                                name="class_name"
                                class="form-control form-control-sm"
                                value="<?= htmlspecialchars($r['class_name']) ?>"
                                placeholder="Klas (optioneel)"
                            >
                    </td>
                    <td>
                        <?= htmlspecialchars($r['registered_at']) ?>
                    </td>
                    <td>
                            <div class="d-flex flex-column flex-md-row gap-2">
                                <button class="btn btn-success btn-sm" type="submit">
                                    Opslaan
                                </button>
                        </form>

                                <form action="update_status.php" method="post" onsubmit="return confirm('Weet je zeker dat je deze inschrijving wilt verwijderen?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                                    <input type="hidden" name="key" value="<?= htmlspecialchars($ADMIN_KEY) ?>">
                                    <input type="hidden" name="action" value="delete_registration">
                                    <input type="hidden" name="registration_id" value="<?= $r['id'] ?>">
                                    <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">

                                    <button class="btn btn-danger btn-sm" type="submit">
                                        Verwijder
                                    </button>
                                </form>
                            </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
