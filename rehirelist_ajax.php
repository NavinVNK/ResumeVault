<?php

/**
 * rehirelist_ajax.php
 * [13-Jun-2026] Added sessionStorage sync support for edit/delete
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once __DIR__ . '/db_config.php';
session_start();

$pdo = getDB();
$currentUser = $_SESSION['rv_user'] ?? null;

if (!$currentUser) {
    echo json_encode(['ok' => false, 'error' => 'Not logged in']);
    exit;
}

// ── Helpers ─────────────────────────────────────────────────────
function getUserRehirelist(PDO $pdo, string $username): array
{
    $stmt = $pdo->prepare("SELECT rehirefulllist FROM user WHERE username = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['rehirefulllist'])) {
        $list = json_decode($row['rehirefulllist'], true);
        return is_array($list) ? $list : [];
    }
    return [];
}

function saveUserRehirelist(PDO $pdo, string $username, array $list): bool
{
    $list = array_slice(array_unique(array_map('trim', $list)), 0, 10);
    $json = json_encode($list);
    $stmt = $pdo->prepare("UPDATE user SET rehirefulllist = ? WHERE username = ?");
    return $stmt->execute([$json, $username]);
}

// ── Input Parsing ───────────────────────────────────────────────
$input = [];
if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

$action = trim($input['action'] ?? '');

// ── Main Handler ────────────────────────────────────────────────
switch ($action) {

    case 'list':
        $entries = getUserRehirelist($pdo, $currentUser);
        echo json_encode(['ok' => true, 'entries' => $entries]);
        break;

    case 'add':
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            echo json_encode(['ok' => false, 'error' => 'Name is required.']);
            break;
        }
        $entries = getUserRehirelist($pdo, $currentUser);
        if (in_array($name, $entries)) {
            echo json_encode(['ok' => false, 'error' => 'Already exists.']);
            break;
        }
        $entries[] = $name;
        $saved = saveUserRehirelist($pdo, $currentUser, $entries);
        echo json_encode(['ok' => $saved, 'entries' => $entries]);
        break;

    case 'edit':
        $old = trim($input['old_name'] ?? '');
        $new = trim($input['new_name'] ?? '');

        if (empty($old) || empty($new)) {
            echo json_encode(['ok' => false, 'error' => 'Both names required.']);
            break;
        }

        $entries = getUserRehirelist($pdo, $currentUser);
        $index = array_search($old, $entries, true);

        if ($index === false) {
            // Loose fallback
            foreach ($entries as $i => $e) {
                if (trim($e) === $old) {
                    $index = $i;
                    break;
                }
            }
        }

        if ($index === false) {
            echo json_encode(['ok' => false, 'error' => 'Entry not found.']);
            break;
        }

        $entries[$index] = $new;
        $saved = saveUserRehirelist($pdo, $currentUser, $entries);

        echo json_encode([
            'ok' => $saved,
            'entries' => $entries,
            'changed' => ['type' => 'edit', 'old' => $old, 'new' => $new]
        ]);
        break;

    case 'delete':
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            echo json_encode(['ok' => false, 'error' => 'Name required.']);
            break;
        }

        $entries = getUserRehirelist($pdo, $currentUser);
        $filtered = array_values(array_filter($entries, fn($e) => trim($e) !== $name));

        $saved = saveUserRehirelist($pdo, $currentUser, $filtered);

        echo json_encode([
            'ok' => $saved,
            'entries' => $filtered,
            'changed' => ['type' => 'delete', 'name' => $name]
        ]);
        break;

    default:
        echo json_encode(['ok' => false, 'error' => "Unknown action: " . htmlspecialchars($action)]);
}
