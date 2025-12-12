<?php
require __DIR__ . '/../includes/db.php';
include __DIR__ . '/../includes/header.php';

// === Filters en instellingen uit de querystring ===
$q         = trim($_GET['q'] ?? '');
$type      = $_GET['type'] ?? '';
$onlyOpen  = isset($_GET['only_open']);
$sort      = $_GET['sort'] ?? 'time_asc';
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 9;
$view      = $_GET['view'] ?? 'card';
$view      = $view === 'list' ? 'list' : 'card'; // alleen card of list

// === Basisconditions: alleen aankomende toernooien ===
$conditions = ["t.start_time >= NOW()"];
$params = [];

// Tekstzoek: titel, locatie, organisator
if ($q !== '') {
    $conditions[] = "(t.title LIKE :q OR t.location LIKE :q OR t.organizer_name LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

// Type filter
$validTypes = ['videogame', 'bordspel', 'kaartspel', 'anders'];
if (in_array($type, $validTypes, true)) {
    $conditions[] = "t.game_type = :type";
    $params[':type'] = $type;
}

// Alleen toernooien met nog plek + niet closed
if ($onlyOpen) {
    $conditions[] = "(SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id) < t.max_players";
    $conditions[] = "t.status <> 'closed'";
}

$whereSql = implode(' AND ', $conditions);

// ---- Sorteerlogica ----
switch ($sort) {
    case 'time_desc':
        $orderSql = "t.start_time DESC";
        break;
    case 'name_az':
        $orderSql = "t.title ASC";
        break;
    case 'name_za':
        $orderSql = "t.title DESC";
        break;
    case 'players_desc':
        $orderSql = "current_players DESC, t.start_time ASC";
        break;
    case 'players_asc':
        $orderSql = "current_players ASC, t.start_time ASC";
        break;
    case 'time_asc':
    default:
        $orderSql = "t.start_time ASC";
        $sort = 'time_asc';
        break;
}

// ===== Eerst totaal aantal resultaten tellen =====
$countSql = "
    SELECT COUNT(*) AS cnt
    FROM tournaments t
    WHERE $whereSql
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalItems / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// ===== Nu de échte lijst met LIMIT + OFFSET =====
$sql = "
    SELECT t.*,
           (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id) AS current_players
    FROM tournaments t
    WHERE $whereSql
    ORDER BY $orderSql
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

// Bind de gewone params
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
// Bind paginering
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);

$stmt->execute();
$tournaments = $stmt->fetchAll();

/**
 * Render status-badge voor een toernooi
 */
function renderStatusBadge(array $t): string {
    $status = $t['status'] ?? 'open';
    $isFull = ($t['current_players'] ?? 0) >= ($t['max_players'] ?? PHP_INT_MAX);

    if ($status === 'closed') {
        return '<span class="badge bg-danger ms-2">Afgesloten</span>';
    }
    if ($status === 'running') {
        return '<span class="badge bg-primary ms-2">Gestart</span>';
    }
    if ($status === 'full' || $isFull) {
        return '<span class="badge bg-warning text-dark ms-2">Vol</span>';
    }
    return '<span class="badge bg-success ms-2">Open</span>';
}

// Helper voor paginatie-links: behoud filters/sortering/view
function buildPageUrl(int $page): string {
    $query = $_GET;
    $query['page'] = $page;
    return '/NachtvanVeghel/pages/all_tournaments.php?' . htmlspecialchars(http_build_query($query));
}

// Helper voor view-toggles
function buildViewUrl(string $viewMode): string {
    $query = $_GET;
    $query['view'] = $viewMode;
    unset($query['page']); // bij wisselen van view altijd naar pagina 1
    return '/NachtvanVeghel/pages/all_tournaments.php?' . htmlspecialchars(http_build_query($query));
}
?>

<div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Alle aankomende toernooien</h1>
        <div class="d-flex flex-wrap gap-2">
            <!-- View toggle -->
            <div class="btn-group me-2" role="group" aria-label="Weergave">
                <a href="<?= buildViewUrl('card') ?>"
                   class="btn btn-sm <?= $view === 'card' ? 'btn-light text-dark' : 'btn-outline-light' ?>">
                    🔳 Kaarten
                </a>
                <a href="<?= buildViewUrl('list') ?>"
                   class="btn btn-sm <?= $view === 'list' ? 'btn-light text-dark' : 'btn-outline-light' ?>">
                    📄 Lijst
                </a>
            </div>

            <a href="/NachtvanVeghel/pages/new_tournament.php" class="btn btn-success">
                + Nieuw toernooi
            </a>
        </div>
    </div>
    <div class="col-12">
        <p class="text-muted mb-3">
            Gebruik de filters, sortering en weergave om snel een toernooi te vinden waar je aan mee wilt doen.
        </p>
    </div>
</div>

<!-- Filterformulier -->
<form method="get" class="row g-3 align-items-end mb-4">
    <div class="col-12 col-md-4">
        <label class="form-label">Zoek (naam, locatie, organisator)</label>
        <input
            type="text"
            name="q"
            class="form-control"
            value="<?= htmlspecialchars($q) ?>"
            placeholder="Bijv. Mario Kart, Catan, lokaal B1.04"
        >
    </div>

    <div class="col-12 col-md-3">
        <label class="form-label">Type spel</label>
        <select name="type" class="form-select">
            <option value="">Alle soorten</option>
            <option value="videogame" <?= $type === 'videogame' ? 'selected' : '' ?>>Videogame</option>
            <option value="bordspel"  <?= $type === 'bordspel'  ? 'selected' : '' ?>>Bordspel</option>
            <option value="kaartspel" <?= $type === 'kaartspel' ? 'selected' : '' ?>>Kaartspel</option>
            <option value="anders"    <?= $type === 'anders'    ? 'selected' : '' ?>>Anders</option>
        </select>
    </div>

    <div class="col-12 col-md-3">
        <label class="form-label">Sorteren op</label>
        <select name="sort" class="form-select">
            <option value="time_asc"     <?= $sort === 'time_asc'     ? 'selected' : '' ?>>Starttijd (vroeg → laat)</option>
            <option value="time_desc"    <?= $sort === 'time_desc'    ? 'selected' : '' ?>>Starttijd (laat → vroeg)</option>
            <option value="name_az"      <?= $sort === 'name_az'      ? 'selected' : '' ?>>Naam (A–Z)</option>
            <option value="name_za"      <?= $sort === 'name_za'      ? 'selected' : '' ?>>Naam (Z–A)</option>
            <option value="players_desc" <?= $sort === 'players_desc' ? 'selected' : '' ?>>Meeste deelnemers eerst</option>
            <option value="players_asc"  <?= $sort === 'players_asc'  ? 'selected' : '' ?>>Minste deelnemers eerst</option>
        </select>
    </div>

    <div class="col-12 col-md-2 d-flex gap-2 mt-2 mt-md-0">
        <button type="submit" class="btn btn-success w-100">
            Filteren
        </button>
        <a href="/NachtvanVeghel/pages/all_tournaments.php" class="btn btn-outline-light w-100 d-none d-md-inline">
            Reset
        </a>
    </div>

    <div class="col-12">
        <div class="form-check mt-1">
            <input
                class="form-check-input"
                type="checkbox"
                id="onlyOpen"
                name="only_open"
                value="1"
                <?= $onlyOpen ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="onlyOpen">
                Alleen toernooien met nog plek
            </label>
        </div>
    </div>

    <div class="col-12 d-md-none mt-2">
        <a href="/NachtvanVeghel/pages/all_tournaments.php" class="btn btn-outline-light w-100">
            Reset filters
        </a>
    </div>

    <!-- Huidige view bewaren bij filteren -->
    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
</form>

<div class="mb-3 d-flex justify-content-between flex-wrap gap-2">
    <div>
        <?php if ($q !== '' || $type !== '' || $onlyOpen || $sort !== 'time_asc' || $view !== 'card'): ?>
            <span class="badge bg-info text-dark me-2">
                Filters / sortering / weergave actief
            </span>
        <?php endif; ?>
        <span class="text-muted">
            Gevonden: <?= $totalItems ?> toernooi(en)
        </span>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="text-muted">
            Pagina <?= $page ?> van <?= $totalPages ?>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($tournaments)): ?>
    <div class="alert alert-info">
        Geen toernooien gevonden met deze combinatie van filters en sortering.
        Probeer een andere combinatie.
    </div>
<?php else: ?>

    <?php if ($view === 'list'): ?>
        <!-- LIST VIEW -->
        <div class="table-responsive">
            <table class="table table-dark table-striped table-bordered align-middle">
                <thead>
                <tr>
                    <th>Start</th>
                    <th>Naam</th>
                    <th>Type</th>
                    <th>Locatie</th>
                    <th>Deelnemers</th>
                    <th>Status</th>
                    <th>Actie</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tournaments as $t): ?>
                    <tr>
                        <td>
                            <?= date('H:i', strtotime($t['start_time'])) ?><br>
                            <small
                                class="badge bg-info text-dark mt-1"
                                data-countdown="<?= htmlspecialchars(str_replace(' ', 'T', $t['start_time'])) ?>"
                            ></small>
                        </td>

                        <td><?= htmlspecialchars($t['title']) ?></td>
                        <td><?= ucfirst(htmlspecialchars($t['game_type'])) ?></td>
                        <td><?= htmlspecialchars($t['location']) ?></td>
                        <td><?= $t['current_players'] ?>/<?= $t['max_players'] ?></td>
                        <td><?= renderStatusBadge($t) ?></td>
                        <td>
                            <a href="standings.php?tournament_id=<?php echo $tournament['id']; ?>" class="btn btn-primary">
                                Bekijk klassement & schrijf in
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <!-- CARD VIEW -->
        <div class="row g-3">
            <?php foreach ($tournaments as $t): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 bg-secondary text-light border-light">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($t['title']) ?></h5>
                                    <small class="text-warning">
                                        <?= ucfirst(htmlspecialchars($t['game_type'])) ?>
                                    </small>
                                </div>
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
                            <p class="card-text mb-1">
                                <strong>Deelnemers:</strong>
                                <?= $t['current_players'] ?>/<?= $t['max_players'] ?>
                            </p>
                            <p class="card-text mb-3">
                                <strong>Organisator:</strong>
                                <?= htmlspecialchars($t['organizer_name']) ?>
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
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Paginering" class="mt-4">
            <ul class="pagination justify-content-center">
                <!-- Vorige knop -->
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= $page > 1 ? buildPageUrl($page - 1) : '#' ?>"
                       tabindex="-1">
                        Vorige
                    </a>
                </li>

                <!-- Paginanummers -->
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= buildPageUrl($p) ?>">
                            <?= $p ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <!-- Volgende knop -->
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= $page < $totalPages ? buildPageUrl($page + 1) : '#' ?>">
                        Volgende
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
