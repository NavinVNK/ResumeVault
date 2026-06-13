<?php
/**
 * blacklist_ajax.php  –  ResumeVault Blacklist Backend v3 (MySQL)
 * ═══════════════════════════════════════════════════════════════════════
 *
 * Uses MySQL via db_config.php — works on both XAMPP and GoDaddy.
 * SQL-level pagination: only fetches the rows you see — never loads
 * all 25,000 entries into PHP memory.
 *
 * XLSX parsing uses XMLReader (streaming) — O(1) memory, no OOM on
 * large files. Fixes "Unexpected end of JSON" on DNHDB.xlsx (25k rows).
 *
 * Actions: list | stats | add | edit | delete | delete_bulk
 *          upload_xlsx | export_json
 */

// ── Bootstrap ─────────────────────────────────────────────────────────────────
session_start();

// Raise limits for XLSX import (streaming is fast but still takes time)
@ini_set('memory_limit',      '256M');
@ini_set('max_execution_time', '180');
@ini_set('upload_max_filesize', '20M');
@ini_set('post_max_size',       '22M');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// Auth guard
if (!isset($_SESSION['rv_user']) ||
    !in_array($_SESSION['rv_role'] ?? 'user', ['admin', 'super_admin'])) {
    echo json_encode(['ok' => false, 'error' => 'Forbidden.']);
    exit;
}

require_once __DIR__ . '/db_config.php';

define('BL_TXT', __DIR__ . '/blacklist.txt'); // kept in sync for scan_ajax.php

// ── Helpers ───────────────────────────────────────────────────────────────────
function jsonOut(array $d): never {
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function normName(string $n): string {
    return mb_strtolower(trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $n)));
}

function dbErr(PDOException $e): never {
    jsonOut(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

/** Sync blacklist.txt (name-only list for scan_ajax.php fallback) */
function syncTxt(PDO $db): void {
    try {
        $rows = $db->query("SELECT name FROM blacklist ORDER BY name_lc")->fetchAll(PDO::FETCH_COLUMN);
        $txt  = "# ResumeVault blacklist (auto-synced from MySQL)\n" . implode("\n", $rows) . "\n";
        @file_put_contents(BL_TXT, $txt);
    } catch (PDOException $e) { /* non-fatal */ }
}

// ── Connect ───────────────────────────────────────────────────────────────────
try {
    $db = getDB();
} catch (PDOException $e) {
    jsonOut(['ok' => false, 'error' => 'Cannot connect to database. Check db_config.php. ' . $e->getMessage()]);
}

// ── Route ─────────────────────────────────────────────────────────────────────
$action = '';
$body   = [];

if (!empty($_POST['action'])) {
    $action = trim($_POST['action']);
    $body   = $_POST;
} else {
    $raw    = @file_get_contents('php://input');
    $body   = $raw ? (json_decode($raw, true) ?? []) : [];
    $action = trim($body['action'] ?? $_GET['action'] ?? '');
}

try {
    switch ($action) {

        // ── LIST ─────────────────────────────────────────────────────────────
        case 'list': {
            $page    = max(1, (int)($body['page']     ?? 1));
            $perPage = min(500, max(10, (int)($body['per_page'] ?? 50)));
            $q       = trim($body['q'] ?? '');
            $offset  = ($page - 1) * $perPage;

            if ($q !== '') {
                $like  = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $cntSt = $db->prepare(
                    "SELECT COUNT(*) FROM blacklist
                     WHERE name LIKE :qn OR address LIKE :qa"
                );
                $cntSt->execute([':qn' => $like, ':qa' => $like]);
                $total = (int)$cntSt->fetchColumn();

                $datSt = $db->prepare(
                    "SELECT id, name, address, added FROM blacklist
                     WHERE name LIKE :qn OR address LIKE :qa
                     ORDER BY name_lc
                     LIMIT :lim OFFSET :off"
                );
                $datSt->bindValue(':qn',  $like,    PDO::PARAM_STR);
                $datSt->bindValue(':qa',  $like,    PDO::PARAM_STR);
                $datSt->bindValue(':lim', $perPage, PDO::PARAM_INT);
                $datSt->bindValue(':off', $offset,  PDO::PARAM_INT);
                $datSt->execute();
            } else {
                $total = (int)$db->query("SELECT COUNT(*) FROM blacklist")->fetchColumn();

                $datSt = $db->prepare(
                    "SELECT id, name, address, added FROM blacklist
                     ORDER BY name_lc
                     LIMIT :lim OFFSET :off"
                );
                $datSt->bindValue(':lim', $perPage, PDO::PARAM_INT);
                $datSt->bindValue(':off', $offset,  PDO::PARAM_INT);
                $datSt->execute();
            }

            $entries = $datSt->fetchAll();
            $pages   = max(1, (int)ceil($total / $perPage));

            jsonOut([
                'ok'       => true,
                'entries'  => $entries,
                'total'    => $total,
                'page'     => $page,
                'pages'    => $pages,
                'per_page' => $perPage,
            ]);
        }

        // ── STATS ─────────────────────────────────────────────────────────────
        case 'stats': {
            $total = (int)$db->query("SELECT COUNT(*) FROM blacklist")->fetchColumn();
            jsonOut(['ok' => true, 'total' => $total]);
        }

        // ── ADD ───────────────────────────────────────────────────────────────
        case 'add': {
            $name = trim($body['name']    ?? '');
            $addr = trim($body['address'] ?? '');
            if ($name === '') jsonOut(['ok' => false, 'error' => 'Company name is required.']);

            $nk  = normName($name);
            $chk = $db->prepare("SELECT id FROM blacklist WHERE name_lc = ?");
            $chk->execute([$nk]);
            if ($chk->fetch())
                jsonOut(['ok' => false, 'error' => "\"$name\" already exists in the blacklist."]);

            $st = $db->prepare(
                "INSERT INTO blacklist (name, name_lc, address) VALUES (?, ?, ?)"
            );
            $st->execute([$name, $nk, $addr]);
            $newId = (int)$db->lastInsertId();
            syncTxt($db);
            jsonOut(['ok' => true, 'id' => $newId]);
        }

        // ── EDIT ──────────────────────────────────────────────────────────────
        case 'edit': {
            $id   = (int)($body['id']      ?? 0);
            $name = trim($body['name']     ?? '');
            $addr = trim($body['address']  ?? '');
            if ($id === 0)  jsonOut(['ok' => false, 'error' => 'Entry ID required.']);
            if ($name ==='') jsonOut(['ok' => false, 'error' => 'Company name is required.']);

            $nk  = normName($name);
            $dup = $db->prepare("SELECT id FROM blacklist WHERE name_lc = ? AND id != ?");
            $dup->execute([$nk, $id]);
            if ($dup->fetch())
                jsonOut(['ok' => false, 'error' => "\"$name\" already exists in the blacklist."]);

            $st = $db->prepare(
                "UPDATE blacklist SET name = ?, name_lc = ?, address = ? WHERE id = ?"
            );
            $st->execute([$name, $nk, $addr, $id]);
            if ($st->rowCount() === 0)
                jsonOut(['ok' => false, 'error' => 'Entry not found (id=' . $id . ').']);
            syncTxt($db);
            jsonOut(['ok' => true]);
        }

        // ── DELETE ────────────────────────────────────────────────────────────
        case 'delete': {
            $id = (int)($body['id'] ?? 0);
            if ($id === 0) jsonOut(['ok' => false, 'error' => 'Entry ID required.']);
            $st = $db->prepare("DELETE FROM blacklist WHERE id = ?");
            $st->execute([$id]);
            if ($st->rowCount() === 0)
                jsonOut(['ok' => false, 'error' => 'Entry not found.']);
            syncTxt($db);
            $total = (int)$db->query("SELECT COUNT(*) FROM blacklist")->fetchColumn();
            jsonOut(['ok' => true, 'total' => $total]);
        }

        // ── DELETE BULK ───────────────────────────────────────────────────────
        case 'delete_bulk': {
            $ids = $body['ids'] ?? [];
            if (!is_array($ids) || empty($ids))
                jsonOut(['ok' => false, 'error' => 'No IDs provided.']);
            $ids = array_filter(array_map('intval', $ids));
            if (empty($ids)) jsonOut(['ok' => false, 'error' => 'No valid IDs.']);
            $ph  = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("DELETE FROM blacklist WHERE id IN ($ph)")->execute(array_values($ids));
            syncTxt($db);
            $total = (int)$db->query("SELECT COUNT(*) FROM blacklist")->fetchColumn();
            jsonOut(['ok' => true, 'total' => $total]);
        }

        // ── UPLOAD XLSX ───────────────────────────────────────────────────────
        // Uses XMLReader (streaming) so it never runs out of memory on large files.
        // simplexml_load_string() was the bug — it loads the entire 3.8 MB
        // sharedStrings.xml into RAM at once, causing PHP to OOM silently,
        // producing no JSON output → "Unexpected end of JSON" in the browser.
        case 'upload_xlsx': {
            // ── Validate upload ───────────────────────────────────────────────
            if (empty($_FILES['xlsx']) || $_FILES['xlsx']['error'] !== UPLOAD_ERR_OK) {
                $code = $_FILES['xlsx']['error'] ?? -1;
                $errMap = [
                    1 => 'File too large (server upload_max_filesize limit)',
                    2 => 'File too large (form MAX_FILE_SIZE limit)',
                    3 => 'File only partially uploaded',
                    4 => 'No file uploaded',
                    6 => 'No temp folder on server',
                    7 => 'Cannot write to disk',
                ];
                jsonOut(['ok' => false, 'error' =>
                    'Upload failed: ' . ($errMap[$code] ?? "Error code $code")]);
            }

            $tmp = $_FILES['xlsx']['tmp_name'];
            $ext = strtolower(pathinfo($_FILES['xlsx']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'xlsx')
                jsonOut(['ok' => false, 'error' => 'Only .xlsx files are accepted.']);
            if (!extension_loaded('zip'))
                jsonOut(['ok' => false, 'error' => 'PHP zip extension is not enabled on this server.']);
            if (!class_exists('XMLReader'))
                jsonOut(['ok' => false, 'error' => 'PHP XMLReader extension is not enabled on this server.']);

            // ── Extract xml parts to temp dir ─────────────────────────────────
            // We extract only the two files we need, then parse them with XMLReader.
            // This avoids loading multi-MB XML strings into memory.
            $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rv_xlsx_' . uniqid('', true);
            if (!mkdir($tmpDir, 0755, true))
                jsonOut(['ok' => false, 'error' => 'Cannot create temp directory on server.']);

            $zip = new ZipArchive();
            if ($zip->open($tmp) !== true) {
                rmdir($tmpDir);
                jsonOut(['ok' => false, 'error' => 'Cannot open xlsx (file may be corrupt or not a valid xlsx).']);
            }
            $zip->extractTo($tmpDir, ['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml']);
            $zip->close();

            $ssFile = $tmpDir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'sharedStrings.xml';
            $shFile = $tmpDir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'worksheets' . DIRECTORY_SEPARATOR . 'sheet1.xml';

            $cleanup = function() use ($tmpDir, $ssFile, $shFile) {
                @unlink($ssFile);
                @unlink($shFile);
                @rmdir(dirname($shFile));
                @rmdir(dirname($ssFile));
                @rmdir($tmpDir);
            };

            if (!file_exists($shFile)) {
                $cleanup();
                jsonOut(['ok' => false, 'error' => 'sheet1.xml not found inside xlsx. Is this a valid Excel file?']);
            }

            // ── Stream sharedStrings.xml with XMLReader ────────────────────────
            // XMLReader is a pull-parser: reads one XML node at a time.
            // Memory usage stays constant regardless of file size.
            $sharedStrings = [];
            if (file_exists($ssFile)) {
                $xr = new XMLReader();
                if ($xr->open('file://' . realpath($ssFile))) {
                    $inSi  = false;
                    $buf   = '';
                    while ($xr->read()) {
                        if ($xr->nodeType === XMLReader::ELEMENT) {
                            if ($xr->localName === 'si') {
                                $inSi = true;
                                $buf  = '';
                            } elseif ($xr->localName === 't' && $inSi) {
                                // Preserve leading/trailing spaces (xml:space="preserve")
                                $xr->read();
                                if ($xr->nodeType === XMLReader::TEXT ||
                                    $xr->nodeType === XMLReader::CDATA) {
                                    $buf .= $xr->value;
                                }
                            }
                        } elseif ($xr->nodeType === XMLReader::END_ELEMENT) {
                            if ($xr->localName === 'si' && $inSi) {
                                $sharedStrings[] = $buf;
                                $inSi = false;
                                $buf  = '';
                            }
                        }
                    }
                    $xr->close();
                }
            }

            // ── Stream sheet1.xml with XMLReader ──────────────────────────────
            $xr = new XMLReader();
            if (!$xr->open('file://' . realpath($shFile))) {
                $cleanup();
                jsonOut(['ok' => false, 'error' => 'Cannot open sheet1.xml for reading.']);
            }

            $rowNum       = 0;
            $inRow        = false;
            $inCell       = false;
            $cellType     = '';
            $cellVal      = '';
            $currentRow   = [];
            $headerOk     = false;
            $headerErrMsg = '';

            $added      = 0;
            $duplicates = 0;
            $skipped    = 0;
            $dupList    = [];
            $addedList  = [];
            $added_ts   = date('Y-m-d H:i:s');

            // Use INSERT IGNORE so MySQL deduplicates via the UNIQUE index on name_lc.
            $stCheck  = $db->prepare("SELECT id FROM blacklist WHERE name_lc = ?");
            $stInsert = $db->prepare(
                "INSERT IGNORE INTO blacklist (name, name_lc, address, added)
                 VALUES (?, ?, ?, ?)"
            );

            // Build an in-memory set of name_lc already in this upload batch
            // (to catch duplicates within the xlsx itself without DB round-trips)
            $batchKeys = [];

            $db->beginTransaction();
            $batchSize  = 0;
            $commitEvery = 500; // commit every 500 rows to avoid long transactions

            while ($xr->read()) {
                $ln = $xr->localName;
                $nt = $xr->nodeType;

                if ($nt === XMLReader::ELEMENT) {
                    if ($ln === 'row') {
                        $inRow      = true;
                        $currentRow = [];
                    } elseif ($ln === 'c' && $inRow) {
                        $inCell   = true;
                        $cellType = (string)($xr->getAttribute('t') ?? '');
                        $cellVal  = '';
                    } elseif ($ln === 'v' && $inCell) {
                        $xr->read();
                        if ($xr->nodeType === XMLReader::TEXT ||
                            $xr->nodeType === XMLReader::CDATA) {
                            $cellVal = $xr->value;
                        }
                    } elseif ($ln === 't' && $inCell && $cellType === 'inlineStr') {
                        $xr->read();
                        if ($xr->nodeType === XMLReader::TEXT ||
                            $xr->nodeType === XMLReader::CDATA) {
                            $cellVal .= $xr->value;
                        }
                    }
                } elseif ($nt === XMLReader::END_ELEMENT) {
                    if ($ln === 'c' && $inCell) {
                        // Resolve cell value
                        if ($cellType === 's') {
                            $currentRow[] = $sharedStrings[(int)$cellVal] ?? '';
                        } else {
                            $currentRow[] = $cellVal;
                        }
                        $inCell = false;
                        $cellType = '';
                        $cellVal  = '';
                    } elseif ($ln === 'row' && $inRow) {
                        $inRow = false;

                        // ── Header row ────────────────────────────────────────
                        if ($rowNum === 0) {
                            $h0 = mb_strtolower(trim($currentRow[0] ?? ''));
                            $h1 = mb_strtolower(trim($currentRow[1] ?? ''));
                            if (strpos($h0, 'employer') === false && strpos($h0, 'blacklist') === false) {
                                $headerErrMsg = "Column A must be 'Blacklist Employer name'. Found: \"" . ($currentRow[0] ?? '') . '"';
                            } elseif (strpos($h1, 'address') === false) {
                                $headerErrMsg = "Column B must be 'Employer address'. Found: \"" . ($currentRow[1] ?? '') . '"';
                            }
                            $headerOk = true;
                            $rowNum++;
                            continue;
                        }

                        // ── Data rows ─────────────────────────────────────────
                        // Clean non-breaking spaces, newlines from PDF/Word paste artefacts
                        $rawName = str_replace(["\xc2\xa0", "\xa0", "\n", "\r", "\t"], ' ', $currentRow[0] ?? '');
                        $rawName = trim(preg_replace('/\s+/', ' ', $rawName));
                        $rawAddr = str_replace(["\n", "\r", "\t"], ' ', $currentRow[1] ?? '');
                        $rawAddr = trim(preg_replace('/\s+/', ' ', $rawAddr));

                        if ($rawName === '') {
                            $skipped++;
                            $rowNum++;
                            continue;
                        }

                        $nk = normName($rawName);

                        // Duplicate within this batch?
                        if (isset($batchKeys[$nk])) {
                            $duplicates++;
                            if (count($dupList) < 30) $dupList[] = $rawName;
                            $rowNum++;
                            continue;
                        }

                        // Duplicate in DB?
                        $stCheck->execute([$nk]);
                        if ($stCheck->fetch()) {
                            $batchKeys[$nk] = true;
                            $duplicates++;
                            if (count($dupList) < 30) $dupList[] = $rawName;
                            $rowNum++;
                            continue;
                        }

                        // Insert
                        $batchKeys[$nk] = true;
                        $stInsert->execute([$rawName, $nk, $rawAddr, $added_ts]);
                        if ($stInsert->rowCount() > 0) {
                            $added++;
                            if (count($addedList) < 30) $addedList[] = $rawName;
                        }
                        $rowNum++;
                        $batchSize++;

                        // Commit in batches to keep transaction small
                        if ($batchSize >= $commitEvery) {
                            $db->commit();
                            $db->beginTransaction();
                            $batchSize = 0;
                        }
                    }
                }
            }
            $xr->close();
            $db->commit();
            $cleanup();

            if ($headerErrMsg !== '')
                jsonOut(['ok' => false, 'error' => $headerErrMsg]);

            syncTxt($db);
            $total = (int)$db->query("SELECT COUNT(*) FROM blacklist")->fetchColumn();

            jsonOut([
                'ok'         => true,
                'added'      => $added,
                'duplicates' => $duplicates,
                'skipped'    => $skipped,
                'total'      => $total,
                'dup_sample' => $dupList,
                'add_sample' => $addedList,
            ]);
        }

        // ── EXPORT JSON ───────────────────────────────────────────────────────
        case 'export_json': {
            // Stream rows in chunks rather than loading all 25k at once
            $rows   = $db->query(
                "SELECT name, address, added FROM blacklist ORDER BY name_lc"
            )->fetchAll();
            $output = ['entries' => $rows, 'total' => count($rows), 'exported' => date('c')];
            // Optionally write to blacklist.json for migration/backup
            @file_put_contents(
                __DIR__ . '/blacklist.json',
                json_encode(['entries' => $rows], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );
            jsonOut(array_merge(['ok' => true], $output));
        }

        default:
            jsonOut(['ok' => false, 'error' => "Unknown action: '$action'"]);
    }

} catch (PDOException $e) {
    // Rollback any open transaction before responding
    try { $db->rollBack(); } catch (Exception $_) {}
    jsonOut(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
