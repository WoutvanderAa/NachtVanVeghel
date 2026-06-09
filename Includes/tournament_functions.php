<?php
// tournament_functions.php
require_once __DIR__ . '/../includes/db.php';

/**
 * Render status-badge voor een toernooi (gedeelde functie)
 */
function renderStatusBadge(array $t): string {
    $isFull = ($t['current_players'] ?? 0) >= ($t['max_players'] ?? PHP_INT_MAX);

    if (($t['status'] ?? '') === 'closed') {
        return '<span class="badge bg-danger ms-2">Afgesloten</span>';
    }
    if (($t['status'] ?? '') === 'running') {
        return '<span class="badge bg-primary ms-2">Gestart</span>';
    }
    if (($t['status'] ?? '') === 'full' || $isFull) {
        return '<span class="badge bg-warning text-dark ms-2">Vol</span>';
    }
    return '<span class="badge bg-success ms-2">Open</span>';
}

/**
 * Volledig klassement (voor standings.php)
 */
function getStandings(PDO $db, int $tournamentId): array
{
    // 1. Alle spelers (registrations) ophalen
    $stmt = $db->prepare("
        SELECT id, student_name, class_name
        FROM registrations
        WHERE tournament_id = ?
        ORDER BY student_name ASC
    ");
    $stmt->execute([$tournamentId]);
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Basisstructuur voor stats
    $stats = [];
    foreach ($players as $p) {
        $stats[$p['id']] = [
            'registration_id' => (int)$p['id'],
            'student_name'    => $p['student_name'],
            'class_name'      => $p['class_name'],
            'wins'            => 0,
            'draws'           => 0,
            'losses'          => 0,
            'points'          => 0,
        ];
    }

    if (empty($stats)) {
        return [];
    }

    // 3. Alle gespeelde matches ophalen
    $stmt = $db->prepare("
        SELECT
            id,
            player1_registration_id,
            player2_registration_id,
            result
        FROM matches
        WHERE tournament_id = ?
          AND result <> 'pending'
    ");
    $stmt->execute([$tournamentId]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Per match punten en wins/draws/losses verwerken
    foreach ($matches as $m) {
        $p1 = $m['player1_registration_id'];
        $p2 = $m['player2_registration_id'];
        $result = $m['result'];

        if ($result === 'bye') {
            // bye: speler 1 krijgt win + 3 punten
            if (isset($stats[$p1])) {
                $stats[$p1]['wins']   += 1;
                $stats[$p1]['points'] += 3;
            }
            continue;
        }

        if ($result === 'p1_win') {
            if (isset($stats[$p1])) {
                $stats[$p1]['wins']   += 1;
                $stats[$p1]['points'] += 3;
            }
            if (!empty($p2) && isset($stats[$p2])) {
                $stats[$p2]['losses'] += 1;
            }
        } elseif ($result === 'p2_win') {
            if (!empty($p2) && isset($stats[$p2])) {
                $stats[$p2]['wins']   += 1;
                $stats[$p2]['points'] += 3;
            }
            if (isset($stats[$p1])) {
                $stats[$p1]['losses'] += 1;
            }
        } elseif ($result === 'draw') {
            if (isset($stats[$p1])) {
                $stats[$p1]['draws']  += 1;
                $stats[$p1]['points'] += 1;
            }
            if (!empty($p2) && isset($stats[$p2])) {
                $stats[$p2]['draws']  += 1;
                $stats[$p2]['points'] += 1;
            }
        }
    }

    // 5. Sorteren op punten, wins, naam
    usort($stats, function ($a, $b) {
        // meer punten eerst
        if ($a['points'] !== $b['points']) {
            return $b['points'] <=> $a['points'];
        }
        // dan op meer wins
        if ($a['wins'] !== $b['wins']) {
            return $b['wins'] <=> $a['wins'];
        }
        // dan alfabetisch op naam
        return strcmp($a['student_name'], $b['student_name']);
    });

    return $stats;
}

/**
 * Haal toernooi + current_players op
 */
function getTournament(PDO $db, int $tournamentId): ?array {
    $stmt = $db->prepare("
        SELECT t.*,
               (SELECT COUNT(*) FROM registrations r WHERE r.tournament_id = t.id) AS current_players
        FROM tournaments t
        WHERE t.id = ?
    ");
    $stmt->execute([$tournamentId]);
    $t = $stmt->fetch(PDO::FETCH_ASSOC);

    return $t ?: null;
}

/**
 * Alle registrations (spelers) voor een toernooi
 */
function getPlayers(PDO $db, int $tournamentId): array {
    $stmt = $db->prepare("
        SELECT id, student_name, class_name
        FROM registrations
        WHERE tournament_id = ?
        ORDER BY registered_at
    ");
    $stmt->execute([$tournamentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Check of twee spelers al eerder tegen elkaar gespeeld hebben
 */
function havePlayedBefore(PDO $db, int $tournamentId, int $regId1, int $regId2): bool {
    $stmt = $db->prepare("
        SELECT COUNT(*) 
        FROM matches
        WHERE tournament_id = ?
          AND (
             (player1_registration_id = ? AND player2_registration_id = ?)
          OR (player1_registration_id = ? AND player2_registration_id = ?)
          )
    ");
    $stmt->execute([$tournamentId, $regId1, $regId2, $regId2, $regId1]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Simpele standings-functie om punten per speler te weten voor Swiss (matchmaking)
 */
function getStandingsSimple(PDO $db, int $tournamentId): array {
    // basislijst spelers
    $players = getPlayers($db, $tournamentId);
    if (empty($players)) return [];

    $stats = [];
    foreach ($players as $p) {
        $stats[$p['id']] = [
            'registration_id' => (int)$p['id'],
            'student_name'    => $p['student_name'],
            'points'          => 0,
            'wins'            => 0,
        ];
    }

    // gespeelde matches
    $stmt = $db->prepare("
        SELECT player1_registration_id, player2_registration_id, result
        FROM matches
        WHERE tournament_id = ?
          AND result <> 'pending'
    ");
    $stmt->execute([$tournamentId]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($matches as $m) {
        $p1 = $m['player1_registration_id'];
        $p2 = $m['player2_registration_id'];
        $result = $m['result'];

        if ($result === 'bye') {
            if (isset($stats[$p1])) {
                $stats[$p1]['points'] += 3;
                $stats[$p1]['wins']   += 1;
            }
        } elseif ($result === 'p1_win') {
            if (isset($stats[$p1])) {
                $stats[$p1]['points'] += 3;
                $stats[$p1]['wins']   += 1;
            }
        } elseif ($result === 'p2_win') {
            if (isset($stats[$p2])) {
                $stats[$p2]['points'] += 3;
                $stats[$p2]['wins']   += 1;
            }
        } elseif ($result === 'draw') {
            if (isset($stats[$p1])) {
                $stats[$p1]['points'] += 1;
            }
            if (isset($stats[$p2])) {
                $stats[$p2]['points'] += 1;
            }
        }
    }

    // sorteer op punten, dan wins
    usort($stats, function ($a, $b) {
        if ($a['points'] !== $b['points']) {
            return $b['points'] <=> $a['points'];
        }
        if ($a['wins'] !== $b['wins']) {
            return $b['wins'] <=> $a['wins'];
        }
        return strcmp($a['student_name'], $b['student_name']);
    });

    return $stats;
}

/**
 * Check: zijn alle matches van de opgegeven ronde al ingevuld?
 */
function allMatchesOfRoundFinished(PDO $db, int $tournamentId, int $round): bool {
    $stmt = $db->prepare("
        SELECT COUNT(*) 
        FROM matches
        WHERE tournament_id = ?
          AND round_number = ?
          AND result = 'pending'
    ");
    $stmt->execute([$tournamentId, $round]);
    return $stmt->fetchColumn() == 0;
}

/**
 * Ronde 1: random pairings
 */
function generateRound1(PDO $db, int $tournamentId): void {
    $players = getPlayers($db, $tournamentId);
    $ids = array_column($players, 'id');

    shuffle($ids);

    $round = 1;
    $phase = 'swiss';

    // pair per 2
    $insert = $db->prepare("
        INSERT INTO matches (tournament_id, round_number, phase, player1_registration_id, player2_registration_id)
        VALUES (?, ?, ?, ?, ?)
    ");

    while (count($ids) >= 2) {
        $p1 = array_pop($ids);
        $p2 = array_pop($ids);
        $insert->execute([$tournamentId, $round, $phase, $p1, $p2]);
    }

    // bye bij oneven aantal
    if (count($ids) === 1) {
        $p1 = array_pop($ids);
        $stmt = $db->prepare("
            INSERT INTO matches (tournament_id, round_number, phase, player1_registration_id, result, winner_registration_id)
            VALUES (?, ?, ?, ?, 'bye', ?)
        ");
        $stmt->execute([$tournamentId, $round, $phase, $p1, $p1]);
    }

    // toernooi updaten
    $upd = $db->prepare("
        UPDATE tournaments
        SET current_round = 1,
            phase = 'swiss',
            status = 'running'
        WHERE id = ?
    ");
    $upd->execute([$tournamentId]);
}

/**
 * Swiss ronde (2e ronde, evt 3/4 bij kleine toernooien)
 */
function generateSwissRound(PDO $db, int $tournamentId, int $round): void {
    $standings = getStandingsSimple($db, $tournamentId);
    if (empty($standings)) return;

    $ids = array_column($standings, 'registration_id');

    $pairings = [];
    $used = [];

    foreach ($ids as $i => $p1) {
        if (in_array($p1, $used, true)) continue;

        $opponent = null;

        foreach ($ids as $j => $p2) {
            if ($i === $j) continue;
            if (in_array($p2, $used, true)) continue;

            if (!havePlayedBefore($db, $tournamentId, $p1, $p2)) {
                $opponent = $p2;
                break;
            }
        }

        // als geen unieke matchup mogelijk is → neem eerste beschikbare
        if ($opponent === null) {
            foreach ($ids as $j => $p2) {
                if ($i === $j) continue;
                if (in_array($p2, $used, true)) continue;
                $opponent = $p2;
                break;
            }
        }

        if ($opponent !== null) {
            $pairings[] = [$p1, $opponent];
            $used[] = $p1;
            $used[] = $opponent;
        }
    }

    $phase = 'swiss';
    $insert = $db->prepare("
        INSERT INTO matches (tournament_id, round_number, phase, player1_registration_id, player2_registration_id)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($pairings as [$p1, $p2]) {
        $insert->execute([$tournamentId, $round, $phase, $p1, $p2]);
    }

    // bye (als er toch iemand over is)
    $leftover = array_diff($ids, $used);
    if (count($leftover) === 1) {
        $p1 = array_pop($leftover);
        $stmt = $db->prepare("
            INSERT INTO matches (tournament_id, round_number, phase, player1_registration_id, result, winner_registration_id)
            VALUES (?, ?, ?, ?, 'bye', ?)
        ");
        $stmt->execute([$tournamentId, $round, $phase, $p1, $p1]);
    }

    $upd = $db->prepare("
        UPDATE tournaments
        SET current_round = ?
        WHERE id = ?
    ");
    $upd->execute([$round, $tournamentId]);
}

/**
 * Start knockout (halve finales, ronde 3) – random pairings in top 4
 * 'Groot' toernooi = 8 of meer spelers
 */
function startKnockout(PDO $db, int $tournamentId): void {
    $standings = getStandingsSimple($db, $tournamentId);
    if (count($standings) < 4) {
        // te weinig spelers voor KO
        return;
    }

    $top4 = array_slice($standings, 0, 4);
    $ids = array_column($top4, 'registration_id');
    shuffle($ids); // random matchups zoals jij wilde

    $round = 3;
    $phase = 'knockout';

    $stmt = $db->prepare("
        INSERT INTO matches (tournament_id, round_number, phase, player1_registration_id, player2_registration_id)
        VALUES (?, ?, ?, ?, ?)
    ");

    // halve finales: 2 potjes
    $stmt->execute([$tournamentId, $round, $phase, $ids[0], $ids[1]]);
    $stmt->execute([$tournamentId, $round, $phase, $ids[2], $ids[3]]);

    $upd = $db->prepare("
        UPDATE tournaments
        SET current_round = 3,
            phase = 'knockout'
        WHERE id = ?
    ");
    $upd->execute([$tournamentId]);
}

/**
 * Finale genereren uit winnaars halve finale (ronde 4)
 */
function generateFinalFromSemis(PDO $db, int $tournamentId): void {
    // winnaars ronde 3
    $stmt = $db->prepare("
        SELECT winner_registration_id
        FROM matches
        WHERE tournament_id = ?
          AND round_number = 3
          AND phase = 'knockout'
          AND result IN ('p1_win','p2_win')
    ");
    $stmt->execute([$tournamentId]);
    $winners = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($winners) !== 2) {
        // nog niet alle halve finales ingevuld
        return;
    }

    $round = 4;
    $phase = 'knockout';

    $stmtIns = $db->prepare("
        INSERT INTO matches (tournament_id, round_number, phase, player1_registration_id, player2_registration_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmtIns->execute([$tournamentId, $round, $phase, $winners[0], $winners[1]]);

    $upd = $db->prepare("
        UPDATE tournaments
        SET current_round = 4
        WHERE id = ?
    ");
    $upd->execute([$tournamentId]);
}

/**
 * Bepaal of toernooi 'groot' is (hier: 8+ spelers)
 */
function isLargeTournament(array $tournament): bool {
    return ($tournament['current_players'] ?? 0) >= 8;
}

/**
 * Hoofdfunctie: genereer de VOLGENDE ronde op basis van huidige status
 */
function generateNextRound(PDO $db, int $tournamentId): string {
    $t = getTournament($db, $tournamentId);
    if (!$t) {
        return "Toernooi niet gevonden.";
    }

    $currentRound = (int)$t['current_round'];
    $phase        = $t['phase'];
    $playerCount  = (int)$t['current_players'];

    if ($playerCount < 2) {
        return "Er zijn minimaal 2 spelers nodig om een ronde te starten.";
    }

    // Ronde 0 → start toernooi met random ronde 1
    if ($currentRound === 0) {
        generateRound1($db, $tournamentId);
        return "Ronde 1 (random Swiss) gegenereerd.";
    }

    // ⛔ Nieuwe ronde blokkeren als huidige ronde nog open wedstrijden heeft
    if (!allMatchesOfRoundFinished($db, $tournamentId, $currentRound)) {
        return "Je moet eerst alle uitslagen van ronde {$currentRound} invullen.";
    }

    // Swiss fase
    if ($phase === 'swiss') {
        // Als het een groot toernooi is en ronde 2 is klaar → naar knockout
        if ($currentRound >= 2 && isLargeTournament($t)) {
            startKnockout($db, $tournamentId);
            return "Knock-out fase gestart (halve finales).";
        }

        // anders: nieuwe Swiss ronde (max 4 rondes totaal)
        $nextRound = $currentRound + 1;
        if ($nextRound > 4) {
            return "Maximum aantal rondes (4) is bereikt.";
        }

        generateSwissRound($db, $tournamentId, $nextRound);
        return "Swiss ronde {$nextRound} gegenereerd.";
    }

    // Knock-out fase
    if ($phase === 'knockout') {
        if ($currentRound === 3) {
            // van halve finales naar finale
            generateFinalFromSemis($db, $tournamentId);
            return "Finale (ronde 4) gegenereerd.";
        }

        if ($currentRound >= 4) {
            // toernooi klaar
            $upd = $db->prepare("
                UPDATE tournaments
                SET phase = 'completed',
                    status = 'closed'
                WHERE id = ?
            ");
            $upd->execute([$tournamentId]);
            return "Toernooi is afgerond.";
        }
    }

    return "Geen geldige volgende stap voor dit toernooi.";
}
