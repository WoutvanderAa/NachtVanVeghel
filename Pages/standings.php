<?php
// standings.php
require_once __DIR__ . '/../Includes/config.php';            // hier zet je je PDO connectie
require_once __DIR__ . '/../Includes/tournament_functions.php';

if (!isset($_GET['tournament_id'])) {
    die("Geen toernooi opgegeven.");
}

$tournamentId = (int)$_GET['tournament_id'];

// Toernooi ophalen (voor titel, etc.)
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->execute([$tournamentId]);
$tournament = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tournament) {
    die("Toernooi niet gevonden.");
}

$standings = getStandings($pdo, $tournamentId);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Klassering - <?php echo htmlspecialchars($tournament['title']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS (zelfde versie als je al gebruikt) -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body class="bg-dark text-light">

<div class="container my-4">
    <h1 class="mb-3">
        Klassement: <?php echo htmlspecialchars($tournament['title']); ?>
    </h1>
    <p class="mb-4">
        Locatie: <?php echo htmlspecialchars($tournament['location']); ?> |
        Start: <?php echo htmlspecialchars($tournament['start_time']); ?>
    </p>

    <?php if (empty($standings)): ?>
        <div class="alert alert-info">
            Er zijn nog geen spelers of uitslagen voor dit toernooi.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Klas</th>
                        <th>W</th>
                        <th>G</th>
                        <th>V</th>
                        <th>Punten</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $position = 1;
                    foreach ($standings as $row):
                    ?>
                        <tr>
                            <td><?php echo $position++; ?></td>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td><?php echo $row['wins']; ?></td>
                            <td><?php echo $row['draws']; ?></td>
                            <td><?php echo $row['losses']; ?></td>
                            <td><?php echo $row['points']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <a href="tournament.php?id=<?php echo $tournamentId; ?>" class="btn btn-secondary mt-3">
        ← Terug naar toernooi
    </a>
</div>

</body>
</html>
