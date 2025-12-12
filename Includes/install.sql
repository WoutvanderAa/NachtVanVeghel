-- Optioneel: eerst droppen als je echt schoon wilt beginnen
DROP DATABASE IF EXISTS kerst_toernooien;

CREATE DATABASE IF NOT EXISTS kerst_toernooien
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE kerst_toernooien;

-- ============================================
-- Toernooien
-- ============================================
CREATE TABLE IF NOT EXISTS tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    game_type ENUM('videogame', 'bordspel', 'kaartspel', 'anders') NOT NULL,
    location VARCHAR(100) NOT NULL,
    start_time DATETIME NOT NULL,
    max_players INT NOT NULL,

    -- Nieuw: voortgang van het toernooi
    current_round TINYINT NOT NULL DEFAULT 0,  -- 0 = nog niet gestart, 1–4 actief
    phase ENUM('registration','swiss','knockout','completed')
        NOT NULL DEFAULT 'registration',

    status ENUM('open','full','running','closed') NOT NULL DEFAULT 'open',
    description TEXT,
    organizer_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Registraties (spelers in een toernooi)
-- ============================================
CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    class_name VARCHAR(50) NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (tournament_id)
        REFERENCES tournaments(id)
        ON DELETE CASCADE,

    -- één student + klas kan zich maar één keer per toernooi inschrijven
    UNIQUE KEY uq_tournament_student (tournament_id, student_name, class_name)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Wedstrijden (Swiss + Knockout)
-- ============================================
CREATE TABLE IF NOT EXISTS matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,

    round_number TINYINT NOT NULL, -- 1 t/m 4
    phase ENUM('swiss','knockout') NOT NULL,

    -- We gebruiken registration_id als 'speler-id' binnen het toernooi
    player1_registration_id INT NULL,
    player2_registration_id INT NULL,

    -- Uitslag & scores
    result ENUM('pending','p1_win','p2_win','draw','bye') NOT NULL DEFAULT 'pending',
    player1_score TINYINT DEFAULT 0,
    player2_score TINYINT DEFAULT 0,
    winner_registration_id INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reported_at TIMESTAMP NULL,

    FOREIGN KEY (tournament_id)
        REFERENCES tournaments(id)
        ON DELETE CASCADE,

    FOREIGN KEY (player1_registration_id)
        REFERENCES registrations(id)
        ON DELETE SET NULL,

    FOREIGN KEY (player2_registration_id)
        REFERENCES registrations(id)
        ON DELETE SET NULL,

    FOREIGN KEY (winner_registration_id)
        REFERENCES registrations(id)
        ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
