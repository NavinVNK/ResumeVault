<?php

/**
 * blacklist_ajax.php
 * ─────────────────────────────────────────────────────────────────────────────
 * JSON AJAX backend for blacklist.txt CRUD operations.
 *
 * Accepts: POST  { action, name?, old_name?, new_name? }
 *
 *  action = "list"   → return all entries
 *  action = "add"    → add   { name }
 *  action = "edit"   → edit  { old_name, new_name }
 *  action = "delete" → delete { name }
 *  action = "save"   → overwrite entire list { names: [] }
 *
 * Returns: { ok: bool, entries: string[], error?: string }
 * ─────────────────────────────────────────────────────────────────────────────
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

$BL_FILE = __DIR__ . '/rehirelist.txt';
$HEADER  = "# Resume Company Blacklist\n# One entry per line. Lines starting with # are comments.\n\n";

/* ── helpers ─────────────────────────────────────────────────────────────── */
function readEntries(string $path): array
{
    if (!is_readable($path)) return [];
    $entries = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        $entries[] = $line;
    }
    return $entries;
}

function writeEntries(string $path, array $entries, string $header): bool
{
    $content = $header . implode("\n", array_map('trim', array_filter($entries))) . "\n";
    return file_put_contents($path, $content) !== false;
}

function jsonOut(array $data): never
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── parse body ──────────────────────────────────────────────────────────── */
$raw    = file_get_contents('php://input');
$body   = $raw ? json_decode($raw, true) : [];
$body   = is_array($body) ? $body : [];
$action = trim($body['action'] ?? $_POST['action'] ?? '');

/* ── dispatch ────────────────────────────────────────────────────────────── */
switch ($action) {

    /* ── LIST ───────────────────────────────────────────────────────────── */
    case 'list':
        jsonOut(['ok' => true, 'entries' => readEntries($BL_FILE)]);

        /* ── ADD ────────────────────────────────────────────────────────────── */
    case 'add': {
            $name = trim($body['name'] ?? '');
            if ($name === '') jsonOut(['ok' => false, 'error' => 'Name is required.']);
            if ($name[0] === '#') jsonOut(['ok' => false, 'error' => 'Name cannot start with #.']);

            $entries = readEntries($BL_FILE);
            if (in_array($name, $entries, true))
                jsonOut(['ok' => false, 'error' => "\"$name\" already exists."]);

            $entries[] = $name;
            if (!writeEntries($BL_FILE, $entries, $HEADER))
                jsonOut(['ok' => false, 'error' => 'Could not write blacklist.txt.']);

            jsonOut(['ok' => true, 'entries' => $entries]);
        }

        /* ── EDIT ───────────────────────────────────────────────────────────── */
    case 'edit': {
            $old = trim($body['old_name'] ?? '');
            $new = trim($body['new_name'] ?? '');
            if ($old === '' || $new === '') jsonOut(['ok' => false, 'error' => 'Both old_name and new_name are required.']);
            if ($new[0] === '#') jsonOut(['ok' => false, 'error' => 'Name cannot start with #.']);

            $entries = readEntries($BL_FILE);
            $idx = array_search($old, $entries, true);
            if ($idx === false) jsonOut(['ok' => false, 'error' => "\"$old\" not found."]);
            if ($old !== $new && in_array($new, $entries, true))
                jsonOut(['ok' => false, 'error' => "\"$new\" already exists."]);

            $entries[$idx] = $new;
            if (!writeEntries($BL_FILE, $entries, $HEADER))
                jsonOut(['ok' => false, 'error' => 'Could not write blacklist.txt.']);

            jsonOut(['ok' => true, 'entries' => $entries]);
        }

        /* ── DELETE ─────────────────────────────────────────────────────────── */
    case 'delete': {
            $name = trim($body['name'] ?? '');
            if ($name === '') jsonOut(['ok' => false, 'error' => 'Name is required.']);

            $entries = readEntries($BL_FILE);
            $filtered = array_values(array_filter($entries, fn($e) => $e !== $name));
            if (count($filtered) === count($entries))
                jsonOut(['ok' => false, 'error' => "\"$name\" not found."]);

            if (!writeEntries($BL_FILE, $filtered, $HEADER))
                jsonOut(['ok' => false, 'error' => 'Could not write blacklist.txt.']);

            jsonOut(['ok' => true, 'entries' => $filtered]);
        }

        /* ── SAVE (bulk overwrite) ──────────────────────────────────────────── */
    case 'save': {
            $names = $body['names'] ?? [];
            if (!is_array($names)) jsonOut(['ok' => false, 'error' => 'names must be an array.']);

            $clean = array_values(array_unique(array_filter(
                array_map('trim', $names),
                fn($n) => $n !== '' && $n[0] !== '#'
            )));

            if (!writeEntries($BL_FILE, $clean, $HEADER))
                jsonOut(['ok' => false, 'error' => 'Could not write blacklist.txt.']);

            jsonOut(['ok' => true, 'entries' => $clean]);
        }

    default:
        jsonOut(['ok' => false, 'error' => "Unknown action: $action"]);
}
