<?php
require __DIR__ . '/../includes/db.php';   // <-- DIT MOET ERBIJ
include __DIR__ . '/../includes/header.php';
?>


<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card bg-secondary text-light border-light">
            <div class="card-body">
                <h2 class="card-title mb-3">Nieuw toernooi aanmaken</h2>

                <form action="create_tournament.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                    <div class="mb-3">
                        <label class="form-label">Naam</label>
                        <input name="title" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Type spel</label>
                        <select name="game_type" class="form-select" required>
                            <option value="videogame">Videogame</option>
                            <option value="bordspel">Bordspel</option>
                            <option value="kaartspel">Kaartspel</option>
                            <option value="anders">Anders</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Locatie</label>
                        <input name="location" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Starttijd <small class="text-muted">(25 juni 2026)</small></label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Max spelers</label>
                        <input type="number" name="max_players" class="form-control" min="2" max="64" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Organisator</label>
                        <input name="organizer_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Beschrijving</label>
                        <textarea name="description" class="form-control" rows="4"></textarea>
                    </div>

                    <button class="btn btn-success">Aanmaken</button>
                    <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-light ms-2">Terug</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
