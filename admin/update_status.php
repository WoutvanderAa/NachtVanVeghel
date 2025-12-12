<?php
require __DIR__ . '/../includes/db.php';

// Zelfde key als in admin.php en participants.php!
$ADMIN_KEY = "D4gVAnV3Gh3L";

// Controleer admin key
if (!isset($_POST['key']) || $_POST['key'] !== $ADMIN_KEY) {
    http_response_code(403);
    exit("Forbidden");
}

// CSRF-check
if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit("Ongeldige formulieractie.");
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'update_status':
        handleUpdateStatus($pdo);
        break;

    case 'update_registration':
        handleUpdateRegistration($pdo);
        break;

    case 'delete_registration':
        handleDeleteRegistration($pdo);
        break;

    default:
        http_response_code(400);
        exit("Onbekende actie.");
}

// ---- Handlers ----

function handleUpdateStatus(PDO $pdo): void {
    global $ADMIN_KEY;

    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $validStatuses = ['open','running','full','closed'];

    if ($id <= 0 || !in_array($status, $validStatuses, true)) {
        http_response_code(400);
        exit("Ongeldige invoer.");
    }

    $stmt = $pdo->prepare("
        UPDATE tournaments
        SET status = :status
        WHERE id = :id
    ");
    $stmt->execute([
        ':status' => $status,
        ':id'     => $id,
    ]);

    header("Location: admin.php?key=" . urlencode($ADMIN_KEY));
    exit;
}

function handleUpdateRegistration(PDO $pdo): void {
    global $ADMIN_KEY;

    $registration_id = (int)($_POST['registration_id'] ?? 0);
    $tournament_id   = (int)($_POST['tournament_id'] ?? 0);

    // rauwe input
    $student_name_raw = trim($_POST['student_name'] ?? '');
    $class_name_raw   = trim($_POST['class_name'] ?? '');

    // normalisatie
    $student_name = mb_strtolower($student_name_raw, 'UTF-8');
    $class_name   = mb_strtolower($class_name_raw, 'UTF-8');

    if ($registration_id <= 0 || $tournament_id <= 0 || $student_name === '') {
        http_response_code(400);
        exit("Ongeldige invoer.");
    }

    $stmt = $pdo->prepare("
        UPDATE registrations
        SET student_name = :name,
            class_name   = :class
        WHERE id = :id AND tournament_id = :tournament_id
    ");
    $stmt->execute([
        ':name'          => $student_name,
        ':class'         => $class_name,
        ':id'            => $registration_id,
        ':tournament_id' => $tournament_id,
    ]);

    header("Location: participants.php?key=" . urlencode($ADMIN_KEY) . "&tournament_id=" . $tournament_id);
    exit;
}

function handleDeleteRegistration(PDO $pdo): void {
    global $ADMIN_KEY;

    $registration_id = (int)($_POST['registration_id'] ?? 0);
    $tournament_id   = (int)($_POST['tournament_id'] ?? 0);

    if ($registration_id <= 0 || $tournament_id <= 0) {
        http_response_code(400);
        exit("Ongeldige invoer.");
    }

    $stmt = $pdo->prepare("
        DELETE FROM registrations
        WHERE id = :id AND tournament_id = :tournament_id
    ");
    $stmt->execute([
        ':id'            => $registration_id,
        ':tournament_id' => $tournament_id,
    ]);

    header("Location: participants.php?key=" . urlencode($ADMIN_KEY) . "&tournament_id=" . $tournament_id);
    exit;
}
