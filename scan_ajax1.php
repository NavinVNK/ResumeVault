<?php

/**
 * scan_ajax.php
 * ─────────────────────────────────────────────────────────────────────────────
 * AJAX backend for fetch_files.php
 *
 * Accepts:  POST multipart/form-data
 *             file       → uploaded .pdf or .docx resume
 *             blacklist  → JSON-encoded array of company name strings
 *
 * Returns:  JSON
 *   {
 *     ok:               bool,
 *     error?:           string,
 *     name:             string,
 *     ext:              string,
 *     size:             int,
 *     method:           string,
 *     text_length:      int,
 *     verdict:          "select"|"discard",
 *     matched_companies: string[],
 *     hit_count:        int,
 *     highlighted_html: string,
 *     match_summary:    [{name, count, occurrences[]}],
 *   }
 *
 * SEQUENCE:
 *  1  Validate uploaded file (type, size, tmp path)
 *  2  Parse blacklist from POST body
 *  3  Build fuzzy regex per company          buildFuzzyPattern()
 *  4  Extract text from file
 *     4a PDF  → smalot/pdfparser → pdftotext CLI → pure-PHP BT/ET
 *     4b DOCX → phpoffice/phpword → ZipArchive fallback
 *  5  Normalise whitespace                   normaliseText()
 *  6  Find all matches with byte offsets     findMatchesWithOffsets()
 *  7  Build highlighted HTML                 buildHighlightedHtml()
 *  8  Build per-company match summary        buildMatchSummary()
 *  9  Decide verdict, return JSON
 * ─────────────────────────────────────────────────────────────────────────────
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// ── Autoloader ────────────────────────────────────────────────────────────────
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) require_once $autoload;

function jsonOut(array $data): never
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── 1. Validate uploaded file ─────────────────────────────────────────────────
if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $code = $_FILES['file']['error'] ?? -1;
    jsonOut(['ok' => false, 'error' => "Upload error code $code"]);
}

$tmp      = $_FILES['file']['tmp_name'];
$origName = basename($_FILES['file']['name']);
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
$size     = $_FILES['file']['size'];

if (!in_array($ext, ['pdf', 'docx'], true))
    jsonOut(['ok' => false, 'error' => "Unsupported file type: .$ext"]);

if ($size > 20 * 1024 * 1024)   // 20 MB guard
    jsonOut(['ok' => false, 'error' => "File too large ($size bytes). Max 20 MB."]);

// ── 2. Parse blacklist ────────────────────────────────────────────────────────
// [28-May-2026] NEW: Load ReHirelisted Companies from Session Storage (via POST)
$rehirelistJson = $_POST['rehirelist'] ?? '[]';
$blacklistNames = json_decode($rehirelistJson, true) ?? [];

// Clean and filter
$blacklistNames = array_values(array_filter(array_map('trim', $blacklistNames), fn($n) => $n !== ''));

// If no ReHirelisted companies, all files go to SELECT by default
if (empty($blacklistNames)) {
    $blacklistNames = []; // will result in 'select' verdict
}

/*$rawBl = $_POST['blacklist'] ?? '[]';
$blacklistNames = json_decode($rawBl, true);
if (!is_array($blacklistNames)) $blacklistNames = [];

// Also merge from blacklist.txt if present
$blFile = __DIR__ . '/blacklist.txt';
if (is_readable($blFile)) {
    foreach (file($blFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (!in_array($line, $blacklistNames, true)) $blacklistNames[] = $line;
    }
}*/

// ── 3. Build fuzzy regex patterns ─────────────────────────────────────────────
function buildFuzzyPattern(string $name): string
{
    static $sfx = [
        'inc',
        'incorporated',
        'ltd',
        'limited',
        'co',
        'corp',
        'corporation',
        'llc',
        'llp',
        'plc',
        'gmbh',
        'pvt',
        'private',
        'public',
        'company',
        'companies',
        'group',
        'holdings',
        'enterprises',
        'solutions',
        'services',
        'technologies',
        'tech',
        'systems',
        'industries',
        'international',
        'global',
        'associates',
        'partners',
        'consultants',
        'dynamics',
        'ventures',
    ];
    static $con = ['and', 'or', '&', 'the', 'a', 'an', 'of', 'in', 'at'];

    $name   = preg_replace('/\s+/', ' ', trim($name));
    $tokens = explode(' ', $name);
    $sep    = '[\s\.\,\-\/\&]+(?:(?:and|&)[\s\.\,\-\/\&]+)?';
    $parts  = [];

    foreach ($tokens as $tok) {
        $lo = strtolower($tok);
        if (in_array($lo, $con, true)) continue;
        $q = preg_quote($tok, '/');
        if (in_array($lo, $sfx, true)) {
            $parts[] = '(?:' . $q . '\.?)?';
        } elseif (strlen($tok) <= 5 && preg_match('/^[A-Z]{2,}$/', $tok)) {
            $parts[] = '(?:' . implode('\.?', array_map('preg_quote', str_split($tok))) . '|' . $q . ')';
        } else {
            $parts[] = $q;
        }
    }
    $ne = array_values(array_filter($parts));
    if (empty($ne)) return preg_quote($name, '/');
    return '\b' . implode($sep, $ne) . '[\.\,]?';
}

$patterns = [];
foreach ($blacklistNames as $n) $patterns[$n] = buildFuzzyPattern($n);

// ── 4a. PDF extraction ────────────────────────────────────────────────────────
function extractPdfViaSmalot(string $path): string
{
    if (!class_exists(\Smalot\PdfParser\Parser::class)) return '';
    try {
        $cfg = new \Smalot\PdfParser\Config();
        $cfg->setRetainImageContent(false);
        $pdf  = (new \Smalot\PdfParser\Parser([], $cfg))->parseFile($path);
        $text = '';
        foreach ($pdf->getPages() as $page) $text .= $page->getText() . "\n";
        return $text;
    } catch (\Exception $e) {
        return '';
    }
}

function extractPdfViaCli(string $path): string
{
    $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
    if (!function_exists('shell_exec') || in_array('shell_exec', $disabled)) return '';
    $bin = trim((string)@shell_exec('where pdftotext 2>nul'));
    if ($bin === '') $bin = trim((string)@shell_exec('which pdftotext 2>/dev/null'));
    if ($bin === '') return '';
    return trim((string)@shell_exec(escapeshellarg($bin) . ' -layout ' . escapeshellarg($path) . ' - 2>nul'));
}

function extractPdfFallback(string $path): string
{
    $raw = @file_get_contents($path);
    if (!$raw) return '';
    $text = '';
    preg_match_all('/BT\s+(.*?)\s+ET/s', $raw, $b);
    foreach ($b[1] as $blk) {
        preg_match_all('/\(([^)\\\\]*(?:\\\\.[^)\\\\]*)*)\)/', $blk, $s);
        foreach ($s[1] as $st) $text .= stripcslashes($st) . ' ';
    }
    preg_match_all('/\[([^\]]*)\]\s*TJ/s', $raw, $tj);
    foreach ($tj[1] as $blk) {
        preg_match_all('/\(([^)\\\\]*(?:\\\\.[^)\\\\]*)*)\)/', $blk, $s);
        foreach ($s[1] as $st) $text .= stripcslashes($st) . ' ';
    }
    return $text;
}

// ── 4b. DOCX extraction ───────────────────────────────────────────────────────
function phpWordElementText($el): string
{
    if ($el instanceof \PhpOffice\PhpWord\Element\Text) return $el->getText();
    if ($el instanceof \PhpOffice\PhpWord\Element\TextRun)
        return implode('', array_map('phpWordElementText', $el->getElements()));
    if ($el instanceof \PhpOffice\PhpWord\Element\Table) {
        $rows = [];
        foreach ($el->getRows() as $row) {
            $cells = [];
            foreach ($row->getCells() as $cell)
                $cells[] = implode(' ', array_filter(array_map('phpWordElementText', $cell->getElements())));
            $rows[] = implode("\t", array_filter($cells));
        }
        return implode("\n", array_filter($rows));
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\ListItem) return phpWordElementText($el->getTextObject());
    if ($el instanceof \PhpOffice\PhpWord\Element\Title) {
        $t = $el->getText();
        return is_string($t) ? $t : phpWordElementText($t);
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\Link) return $el->getText();
    if (method_exists($el, 'getElements')) return implode(' ', array_filter(array_map('phpWordElementText', $el->getElements())));
    return '';
}

// ── 5. Normalise ──────────────────────────────────────────────────────────────
function normaliseText(string $raw): string
{
    if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'auto');
    $t = preg_replace('/[ \t]{2,}/', ' ', $raw);
    $t = preg_replace('/\n{3,}/', "\n\n", $t);
    return trim($t);
}

// ── 6. Find matches with byte offsets ─────────────────────────────────────────
function findMatchesWithOffsets(string $text, array $patterns): array
{
    $ranges = [];
    foreach ($patterns as $company => $pattern) {
        if (@preg_match_all('/' . $pattern . '/iu', $text, $m, PREG_OFFSET_CAPTURE) === false) continue;
        foreach ($m[0] as [$str, $off]) {
            if ($str === '') continue;
            $ranges[] = ['start' => $off, 'end' => $off + strlen($str), 'company' => $company, 'match' => trim($str)];
        }
    }
    usort($ranges, fn($a, $b) => $a['start'] <=> $b['start']);
    $merged = [];
    foreach ($ranges as $r) {
        if (!empty($merged)) {
            $last = &$merged[count($merged) - 1];
            if ($r['start'] < $last['end']) {
                if ($r['end'] > $last['end']) $last['end'] = $r['end'];
                if ($last['company'] !== $r['company']) $last['company'] .= ', ' . $r['company'];
                continue;
            }
        }
        $merged[] = $r;
    }
    return $merged;
}

// ── 7. Build highlighted HTML ─────────────────────────────────────────────────
function buildHighlightedHtml(string $text, array $ranges): string
{
    $html = '';
    $cur = 0;
    $len = strlen($text);
    foreach ($ranges as $r) {
        if ($r['start'] > $cur) $html .= nl2br(htmlspecialchars(substr($text, $cur, $r['start'] - $cur), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $mt = substr($text, $r['start'], $r['end'] - $r['start']);
        $co = htmlspecialchars($r['company'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html .= '<mark class="bl-hit" data-company="' . $co . '" title="Blacklisted: ' . $co . '">' . nl2br(htmlspecialchars($mt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</mark>';
        $cur = $r['end'];
    }
    if ($cur < $len) $html .= nl2br(htmlspecialchars(substr($text, $cur), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    return $html;
}

// ── 8. Match summary ──────────────────────────────────────────────────────────
function buildMatchSummary(string $text, array $blacklistNames, array $patterns): array
{
    $out = [];
    foreach ($blacklistNames as $name) {
        $count = 0;
        $occs = [];
        if (@preg_match_all('/' . $patterns[$name] . '/iu', $text, $m, PREG_OFFSET_CAPTURE) && !empty($m[0])) {
            foreach ($m[0] as [$str, $off]) {
                if ($str === '') continue;
                $count++;
                $cs = max(0, $off - 35);
                $ctx = preg_replace('/\s+/', ' ', substr($text, $cs, min(strlen($text) - $cs, strlen($str) + 70)));
                $occs[] = trim($ctx);
            }
        }
        $out[] = ['name' => $name, 'count' => $count, 'occurrences' => $occs];
    }
    return $out;
}

// ── 9. Extract + screen + respond ────────────────────────────────────────────
$text = '';
$method = 'none';

if ($ext === 'pdf') {
    $t = extractPdfViaSmalot($tmp);
    if (trim($t) !== '') {
        $text = $t;
        $method = 'smalot/pdfparser';
    } else {
        $t = extractPdfViaCli($tmp);
        if (trim($t) !== '') {
            $text = $t;
            $method = 'pdftotext CLI';
        } else {
            $t = extractPdfFallback($tmp);
            if (trim($t) !== '') {
                $text = $t;
                $method = 'Pure-PHP BT/ET';
            }
        }
    }
} else {
    // DOCX — phpoffice/phpword
    if (class_exists(\PhpOffice\PhpWord\IOFactory::class) && extension_loaded('zip')) {
        try {
            $doc = \PhpOffice\PhpWord\IOFactory::load($tmp);
            $lines = [];
            foreach ($doc->getSections() as $sec) {
                foreach ($sec->getElements() as $el) {
                    $t = phpWordElementText($el);
                    if ($t !== '') $lines[] = $t;
                }
                foreach ($sec->getHeaders() as $h) foreach ($h->getElements() as $el) {
                    $t = phpWordElementText($el);
                    if ($t !== '') $lines[] = $t;
                }
                foreach ($sec->getFooters() as $f) foreach ($f->getElements() as $el) {
                    $t = phpWordElementText($el);
                    if ($t !== '') $lines[] = $t;
                }
            }
            $text = implode("\n", $lines);
            $method = 'phpoffice/phpword';
        } catch (\Exception $e) { /* fall through */
        }
    }
    // ZipArchive fallback
    if (trim($text) === '' && extension_loaded('zip')) {
        $zip = new ZipArchive();
        if ($zip->open($tmp) === true) {
            $raw = '';
            foreach (['word/document.xml', 'word/header1.xml', 'word/footer1.xml', 'word/endnotes.xml'] as $p) {
                $x = $zip->getFromName($p);
                if (!$x) continue;
                $x = preg_replace('/<w:p[ >\/]/', "\n", $x);
                $x = preg_replace('/<w:br[^>]*\/>/', "\n", $x);
                $raw .= strip_tags($x) . "\n";
            }
            $zip->close();
            $text = html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $method = 'ZipArchive';
        }
    }
}

$text   = normaliseText($text);
$ranges = findMatchesWithOffsets($text, $patterns);
$hlHtml = buildHighlightedHtml($text, $ranges);
$summary = buildMatchSummary($text, $blacklistNames, $patterns);
$companies = array_values(array_unique(array_column($ranges, 'company')));
$verdict   = empty($ranges) ? 'select' : 'discard';

jsonOut([
    'ok'               => true,
    'name'             => $origName,
    'ext'              => $ext,
    'size'             => $size,
    'method'           => $method,
    'text_length'      => strlen($text),
    'verdict'          => $verdict,
    'matched_companies' => $companies,
    'hit_count'        => count($ranges),
    'highlighted_html' => $hlHtml,
    'match_summary'    => $summary,
]);
