<?php

/**
 * scan_ajax.php  —  ResumeVault Resume Screener  (v6, name-only matching)
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * WHAT CHANGED FROM PREVIOUS VERSIONS
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Address logic REMOVED entirely:
 *   • The DB query no longer fetches the address column.
 *   • There is no strict/fuzzy mode toggle.
 *   • There is no address-token check, no AND/OR logic with address.
 *   • A resume is flagged DISCARD the moment ANY blacklisted company name
 *     is found anywhere in the extracted text — period.
 *
 * This makes the screener faster (one pattern per entry, no second pass),
 * simpler (no mode parameter, no address patterns), and more predictable.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * MATCHING LOGIC — NAME ONLY
 * ═══════════════════════════════════════════════════════════════════════════
 *
 *   verdict = DISCARD  ←  ANY blacklist company name found in the resume text
 *   verdict = SELECT   ←  NO  blacklist company name found
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * THE REGEX — buildNamePattern($name)  →  /pattern/iu
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Full assembled structure:
 *
 *   (?<![a-zA-Z0-9])  PART_1  SEP  PART_2  SEP … PART_N  (?![a-zA-Z0-9])
 *
 *
 * ── 1. BOUNDARY  (?<![a-zA-Z0-9])  …  (?![a-zA-Z0-9]) ───────────────────
 *
 *   A zero-width lookbehind and lookahead asserting that the character
 *   immediately before/after the match is NOT a letter or digit.
 *
 *   Why [a-zA-Z0-9] rather than \b or (?<!\w)?
 *     \w = [a-zA-Z0-9_] — underscore is a word char in PCRE, so
 *     (?<!\w) would treat "_Infosys" as word-adjacent and block the match.
 *     [a-zA-Z0-9] is precise: only alphanumerics block the boundary.
 *
 *   What it ALLOWS (preceding/following char is NOT in [a-zA-Z0-9]):
 *     "Employer: Infosys"   →  colon + space  →  MATCH ✓
 *     "Employer:Infosys"    →  colon          →  MATCH ✓  (no space needed)
 *     "(Infosys Ltd)"       →  bracket        →  MATCH ✓
 *     "\nInfosys\n"         →  newline        →  MATCH ✓
 *     "at 3i Infotech"      →  space + digit  →  MATCH ✓
 *
 *   What it BLOCKS (preceding/following char IS in [a-zA-Z0-9]):
 *     "InfosysBPO"          →  B after s      →  NO MATCH ✓ (partial word)
 *     "salary22Tech"        →  y before 2     →  NO MATCH ✓
 *
 *
 * ── 2. PART = preg_quote($word, '/')  [+ abbreviation optimisation] ───────
 *
 *   Every PCRE special character in the word is escaped so it is matched
 *   literally:  "Infosys (Pune)" → "Infosys \(Pune\)"
 *
 *   Abbreviation optimisation — triggered when ALL of:
 *     (a) the word contains at least one dot
 *     (b) the word stripped of dots is ≤ 8 characters
 *     (c) every dot-separated segment is ≤ 2 characters
 *   Examples that qualify:  C.G.A.T.S.   I.B.M.   T.C.S.   3i.
 *
 *   Action when triggered: replace every \. with \.?  (dot becomes optional)
 *   Result: "C.G.A.T.S." also matches "CGATS" (and vice-versa).
 *   Rationale: OCR, copy-paste and PDF extraction often strip dots from
 *   abbreviations; making them optional eliminates this source of misses.
 *
 *
 * ── 3. SEP = [\s\x{00A0}\-.,\/&]+ ────────────────────────────────────────
 *
 *   Required between every consecutive token pair.  Matches one or more
 *   characters from this class:
 *
 *   \s        ASCII whitespace family: 0x20 space, 0x09 tab, 0x0A line-feed,
 *             0x0D carriage-return, 0x0C form-feed, 0x0B vertical-tab.
 *             Covers multi-line PDF column extraction artefacts.
 *
 *   \x{00A0}  U+00A0 Non-Breaking Space (NBSP).
 *             Microsoft Word inserts NBSP between words in many built-in
 *             styles (e.g. the company name "Abweb Infotech" was stored as
 *             "Abweb\u00A0Infotech" in a real test DOCX).
 *             PHP PCRE \s does NOT match U+00A0 even with the /u flag —
 *             it must be listed in the character class explicitly.
 *             normaliseText() also converts NBSP → 0x20 as belt-and-braces.
 *
 *   \-        Hyphen / dash.  PDF two-column layout often produces
 *             "Infosys-Technologies" from "Infosys Technologies".
 *
 *   .         Literal dot.  OCR gives "Infosys.BPO".
 *
 *   ,         Comma.  Rare but present in Indian company address artefacts
 *             that bleed into the name field.
 *
 *   \/        Forward slash.  Dual-name entries "XYZ / ABC Solutions".
 *
 *   &         Ampersand.  "Smith & Jones" stored as two space-separated tokens.
 *
 *
 * ── 4. FLAGS /iu ──────────────────────────────────────────────────────────
 *
 *   i  =  case-insensitive.
 *         "infosys" = "Infosys" = "INFOSYS" = "INFOSYS" — all match.
 *
 *   u  =  UTF-8 Unicode mode.
 *         Required for \x{00A0} to work as a character class element,
 *         and for correct handling of multi-byte Indian script characters
 *         that sometimes appear in addresses leaking into name fields.
 *
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * normaliseText() — called ONCE on extracted text before any pattern runs
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * PHP PCRE \s matches only ASCII whitespace (0x09–0x0D, 0x20) even with /u.
 * Converting every Unicode whitespace variant to plain 0x20 here — once,
 * before any pattern runs — means every pattern sees clean ASCII spaces.
 *
 * Converted to 0x20:
 *   U+00A0  No-Break Space            (most common in Word DOCX)
 *   U+2009  Thin Space
 *   U+200A  Hair Space
 *   U+202F  Narrow No-Break Space
 *   U+2002  En Space
 *   U+2003  Em Space
 *   U+FEFF  BOM / Zero-Width No-Break Space (sometimes at file start)
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * UPLOAD
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * POST multipart/form-data  —  field "file"  —  PDF or DOCX, max 20 MB.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * RESPONSE JSON
 * ═══════════════════════════════════════════════════════════════════════════
 *
 *  {
 *    ok               : bool
 *    name             : string   original filename
 *    ext              : string   "pdf" | "docx"
 *    size             : int      bytes
 *    method           : string   extraction method used
 *    text_length      : int      characters in normalised text
 *    verdict          : string   "select" | "discard"
 *    matched_companies: string[] names that matched (unique, in order found)
 *    hit_count        : int      total merged match regions
 *    highlighted_html : string   full text with <mark class="bl-hit"> wraps
 *    match_summary    : array    [ {name, count, occurrences[]}, … ]
 *  }
 */

// ── Content-Type header FIRST — before ob_start so browser always gets it ────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// ── Silence all notices and warnings — they must never corrupt JSON output ───
@error_reporting(0);
@ini_set('display_errors',       '0');
@ini_set('pcre.backtrack_limit', '10000000');  // raise PCRE limit for long texts

// ── Buffer stray output (session warnings, include notices, etc.) ─────────────
ob_start();

// ── Composer autoloader (smalot/pdfparser, phpoffice/phpword) ────────────────
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// ─────────────────────────────────────────────────────────────────────────────
// jsonOut — discard buffer, emit JSON, exit
// ─────────────────────────────────────────────────────────────────────────────
function jsonOut(array $d): void
{
    ob_end_clean();
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// Validate upload
// ─────────────────────────────────────────────────────────────────────────────
if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $code = $_FILES['file']['error'] ?? -1;
    $msgs = [
        1 => 'File exceeds server upload_max_filesize.',
        2 => 'File exceeds form MAX_FILE_SIZE.',
        3 => 'File only partially uploaded.',
        4 => 'No file uploaded.',
        6 => 'Missing temp folder on server.',
        7 => 'Failed to write file to disk.',
    ];
    jsonOut(['ok' => false, 'error' => $msgs[$code] ?? "Upload error (code $code)."]);
}

$tmpPath  = $_FILES['file']['tmp_name'];
$origName = basename($_FILES['file']['name']);
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
$size     = (int)$_FILES['file']['size'];

if (!in_array($ext, ['pdf', 'docx'], true)) {
    jsonOut([
        'ok' => false,
        'error' => "Unsupported file type .$ext. Upload a PDF or DOCX resume."
    ]);
}
if ($size > 20 * 1024 * 1024) {
    jsonOut(['ok' => false, 'error' => 'File too large (max 20 MB).']);
}

// ═════════════════════════════════════════════════════════════════════════════
// LOAD BLACKLIST — company NAMES only, address column NOT fetched
// ═════════════════════════════════════════════════════════════════════════════

$BL = [];   // flat array of company name strings

// Primary source: MySQL via db_config.php
if (is_readable(__DIR__ . '/db_config.php')) {
    try {
        require_once __DIR__ . '/db_config.php';
        $pdo  = getDB();
        // SELECT name only — address intentionally excluded
        $stmt = $pdo->query('SELECT name FROM blacklist ORDER BY name_lc');
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $n) {
            $n = trim($n);
            if ($n !== '') $BL[] = $n;
        }
    } catch (Exception $e) {
        // DB unavailable — fall through to txt file
    }
}

// Fallback: blacklist.txt (one name per line, synced by blacklist_ajax.php)
if (empty($BL) && is_readable(__DIR__ . '/blacklist.txt')) {
    foreach (
        file(
            __DIR__ . '/blacklist.txt',
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
        ) as $ln
    ) {
        $ln = trim($ln);
        if ($ln !== '' && $ln[0] !== '#') $BL[] = $ln;
    }
}

// ═════════════════════════════════════════════════════════════════════════════
// PATTERN BUILDER
// ═════════════════════════════════════════════════════════════════════════════

/**
 * buildNamePattern — produce the best PCRE pattern for a company name.
 *
 * Call as:  '/' . buildNamePattern($name) . '/iu'
 *
 * Full design rationale is in the file header above.
 *
 * @param  string $name  Raw company name from the database.
 * @return string        Pattern string WITHOUT delimiters or flags.
 */

/**
 * buildNamePattern — Enhanced with proper Strict vs Fuzzy logic
 */
function buildNamePattern(string $name, string $mode = 'strict'): string
{
    // Collapse whitespace
    $name = trim(preg_replace('/\s+/', ' ', $name));
    $words = explode(' ', $name);
    $parts = [];

    foreach ($words as $word) {
        if ($word === '') continue;
        $q = preg_quote($word, '/');

        // Abbreviation optimization (C.G.A.T.S. → CGATS)
        $stripped = str_replace('.', '', $word);
        $segs = explode('.', $word);
        $allShort = count(array_filter($segs, fn($s) => strlen($s) > 2)) === 0;

        if (strlen($stripped) <= 8 && strpos($word, '.') !== false && $allShort) {
            $q = str_replace('\.', '\.?', $q);
        }

        $parts[] = $q;
    }

    if (empty($parts)) {
        return preg_quote($name, '/');
    }

    // Base separator
    $sep = '[\s\x{00A0}\-.,\/&]+';

    // ── FUZZY MODE ENHANCEMENTS ─────────────────────────────────────
    if ($mode === 'fuzzy') {
        $fuzzyParts = [];

        foreach ($parts as $part) {
            // Make common suffixes optional
            $part = preg_replace(
                '/(Ltd|Ltd\.|Pvt|Pvt\.|Private|Limited|LLP|Inc|Corp|Technologies|Solutions|Systems|Group|India|Global)$/i',
                '(?:$1)?',
                $part
            );
            $fuzzyParts[] = $part;
        }

        $parts = $fuzzyParts;

        // Allow more flexible separators in fuzzy mode
        $sep = '[\s\x{00A0}\-.,\/&]+';
    }

    // Assemble with boundaries
    return '(?<![a-zA-Z0-9])' . implode($sep, $parts) . '(?![a-zA-Z0-9])';
}
/*function buildNamePattern(string $name): string
{

    // Collapse any internal whitespace in the stored name to single spaces
    $name  = trim(preg_replace('/\s+/', ' ', $name));
    $words = explode(' ', $name);
    $parts = [];

    foreach ($words as $word) {
        if ($word === '') continue;

        // Escape every PCRE special character so the word is matched literally
        $q = preg_quote($word, '/');

        // ── Abbreviation optimisation ─────────────────────────────────────
        // Criteria: (a) contains a dot, (b) ≤8 chars after dot-removal,
        //           (c) every dot-segment is ≤2 chars.
        // Action:   replace \. with \.?  → dot becomes optional in the regex.
        // Example:  "C.G.A.T.S." → also matches "CGATS".
        $stripped = str_replace('.', '', $word);
        $segs     = explode('.', $word);
        $allShort = count(array_filter($segs, fn($s) => strlen($s) > 2)) === 0;
        if (strlen($stripped) <= 8 && strpos($word, '.') !== false && $allShort) {
            $q = str_replace('\.', '\.?', $q);
        }

        $parts[] = $q;
    }

    // Edge case: name was empty or entirely whitespace
    if (empty($parts)) {
        return preg_quote($name, '/');
    }

    // ── Word separator: any combination of these characters, one or more ──
    // \s        ASCII whitespace (space tab LF CR FF VT)
    // \x{00A0}  U+00A0 NBSP  (PHP \s does NOT match this even with /u)
    // \-        hyphen/dash
    // .         dot
    // ,         comma
    // \/        slash
    // &         ampersand
    $sep = '[\s\x{00A0}\-.,\/&]+';

    // ── Assemble with explicit alphanumeric boundaries ────────────────────
    // (?<![a-zA-Z0-9]) : lookbehind — no letter/digit immediately before
    // (?![a-zA-Z0-9])  : lookahead  — no letter/digit immediately after
    return '(?<![a-zA-Z0-9])' . implode($sep, $parts) . '(?![a-zA-Z0-9])';
}*/

// ═════════════════════════════════════════════════════════════════════════════
// TEXT NORMALISATION
// ═════════════════════════════════════════════════════════════════════════════

/**
 * normaliseText — convert all Unicode whitespace to 0x20 before matching.
 *
 * PHP PCRE \s only matches ASCII whitespace even with the /u flag.
 * Normalising everything to 0x20 once here means no per-pattern handling.
 *
 * @param  string $raw  Raw extracted text (may be any encoding).
 * @return string       Clean UTF-8 text ready for pattern matching.
 */
function normaliseText(string $raw): string
{

    // Guard: ensure valid UTF-8 before applying UTF-8-aware operations
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'auto');
    }

    // Step 1: Replace all Unicode whitespace variants with plain 0x20 space
    $t = preg_replace(
        '/[\x{00A0}\x{2009}\x{200A}\x{202F}\x{2002}\x{2003}\x{FEFF}]/u',
        ' ',
        $raw
    );

    // Step 2: Collapse runs of spaces and tabs to a single space
    //         (avoids false misses when PDF adds padding spaces)
    $t = preg_replace('/[ \t]{2,}/', ' ', $t);

    // Step 3: Collapse runs of 3+ blank lines to 2
    //         (keeps structure readable without bloating context excerpts)
    $t = preg_replace('/\n{3,}/', "\n\n", $t);

    return trim($t);
}

// ═════════════════════════════════════════════════════════════════════════════
// SAFE PCRE WRAPPER
// ═════════════════════════════════════════════════════════════════════════════

/**
 * safePregAll — run preg_match_all without throwing on malformed patterns.
 *
 * Returns array of [matchString, byteOffset] pairs.
 * Returns empty array on pattern error or zero matches.
 */
function safePregAll(string $pattern, string $text): array
{
    $r = @preg_match_all($pattern, $text, $m, PREG_OFFSET_CAPTURE);
    if ($r === false || $r === 0) return [];
    return array_values(array_filter($m[0], fn($h) => $h[0] !== ''));
}

// ═════════════════════════════════════════════════════════════════════════════
// MATCH ENGINE
// ═════════════════════════════════════════════════════════════════════════════

/**
 * findMatchRanges — locate every blacklist company name in the resume text.
 *
 * For each name in $BL:
 *   1. Build pattern:  '/' . buildNamePattern($name) . '/iu'
 *   2. Run safePregAll() — returns every match with its byte offset.
 *   3. Store each hit as [start, end, company].
 *
 * After all names are checked:
 *   4. Sort all hits by start position (ascending byte offset).
 *   5. Merge overlapping ranges — if two matches overlap, keep the larger
 *      span and concatenate company names in the data-company attribute.
 *
 * @param  string   $text  Normalised resume text.
 * @param  string[] $BL    Array of blacklist company name strings.
 * @return array           [['start'=>int,'end'=>int,'company'=>string],…]
 */
//function findMatchRanges(string $text, array $BL): array
function findMatchRanges(string $text, array $BL, string $mode = 'strict'): array
{
    $ranges = [];

    foreach ($BL as $name) {
        // $pat  = '/' . buildNamePattern($name) . '/iu';
        $pat = '/' . buildNamePattern($name, $mode) . '/iu';   // ← Updated
        $hits = safePregAll($pat, $text);
        foreach ($hits as $hit) {
            $ranges[] = [
                'start'   => $hit[1],
                'end'     => $hit[1] + strlen($hit[0]),
                'company' => $name,
            ];
        }
    }

    // Sort ascending by start position
    usort($ranges, fn($a, $b) => $a['start'] - $b['start']);

    // Merge overlapping ranges into the smallest covering span
    $merged = [];
    foreach ($ranges as $r) {
        if (!empty($merged)) {
            $last = &$merged[count($merged) - 1];
            if ($r['start'] < $last['end']) {
                // Overlapping — extend end if needed, append company name
                if ($r['end'] > $last['end']) $last['end'] = $r['end'];
                if ($last['company'] !== $r['company'])
                    $last['company'] .= ', ' . $r['company'];
                continue;
            }
        }
        $merged[] = $r;
    }

    return $merged;
}

// ─────────────────────────────────────────────────────────────────────────────

/**
 * buildHighlightedHtml — wrap every match range in a <mark class="bl-hit">.
 *
 * Text between ranges is HTML-escaped and passed through nl2br().
 * The mark element carries data-company and title for the frontend modal.
 */
function buildHighlightedHtml(string $text, array $ranges): string
{
    $html = '';
    $cur  = 0;
    $len  = strlen($text);

    foreach ($ranges as $r) {
        // Text before this match — escape and preserve newlines
        if ($r['start'] > $cur) {
            $html .= nl2br(htmlspecialchars(
                substr($text, $cur, $r['start'] - $cur),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ));
        }
        // Matched text — wrap in mark
        $hit = substr($text, $r['start'], $r['end'] - $r['start']);
        $co  = htmlspecialchars($r['company'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html .= '<mark class="bl-hit" data-company="' . $co
            . '" title="Blacklisted: ' . $co . '">'
            . nl2br(htmlspecialchars($hit, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
            . '</mark>';
        $cur = $r['end'];
    }

    // Remaining text after last match
    if ($cur < $len) {
        $html .= nl2br(htmlspecialchars(
            substr($text, $cur),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        ));
    }

    return $html;
}

// ─────────────────────────────────────────────────────────────────────────────

/**
 * buildMatchSummary — per-company hit count and short context excerpts.
 *
 * Used by the frontend preview modal to show detail rows.
 * Entries with count == 0 confirm the company was checked and not found.
 */
//function buildMatchSummary(string $text, array $BL): array
function buildMatchSummary(string $text, array $BL, string $mode = 'strict'): array
{
    $out = [];
    foreach ($BL as $name) {
        //$hits  = safePregAll('/' . buildNamePattern($name) . '/iu', $text);
        $hits = safePregAll('/' . buildNamePattern($name, $mode) . '/iu', $text);
        $count = count($hits);
        $occs  = [];
        foreach ($hits as $hit) {
            $s      = max(0, $hit[1] - 35);
            $occs[] = trim(preg_replace(
                '/\s+/',
                ' ',
                substr($text, $s, strlen($hit[0]) + 70)
            ));
        }
        $out[] = ['name' => $name, 'count' => $count, 'occurrences' => $occs];
    }
    return $out;
}

// ═════════════════════════════════════════════════════════════════════════════
// TEXT EXTRACTION — PDF
// ═════════════════════════════════════════════════════════════════════════════

function extractPdfViaSmalot(string $path): string
{
    if (!class_exists('\Smalot\PdfParser\Parser')) return '';
    try {
        $cfg = new \Smalot\PdfParser\Config();
        $cfg->setRetainImageContent(false);
        $pdf  = (new \Smalot\PdfParser\Parser([], $cfg))->parseFile($path);
        $text = '';
        foreach ($pdf->getPages() as $pg) $text .= $pg->getText() . "\n";
        return $text;
    } catch (\Exception $e) {
        return '';
    }
}

function extractPdfViaCli(string $path): string
{
    $dis = array_map('trim', explode(',', ini_get('disable_functions')));
    if (!function_exists('shell_exec') || in_array('shell_exec', $dis)) return '';
    $bin = trim((string)@shell_exec('where pdftotext 2>nul'));
    if ($bin === '') $bin = trim((string)@shell_exec('which pdftotext 2>/dev/null'));
    if ($bin === '') return '';
    return trim((string)@shell_exec(
        escapeshellarg($bin) . ' -layout ' . escapeshellarg($path) . ' - 2>/dev/null'
    ));
}

function extractPdfFallback(string $path): string
{
    $raw = @file_get_contents($path);
    if (!$raw) return '';
    $text = '';
    // Extract strings from BT … ET (text object) blocks
    preg_match_all('/BT\s+(.*?)\s+ET/s', $raw, $bt);
    foreach ($bt[1] as $blk) {
        preg_match_all('/\(([^)\\\\]*(?:\\\\.[^)\\\\]*)*)\)/', $blk, $ss);
        foreach ($ss[1] as $s) $text .= stripcslashes($s) . ' ';
    }
    // TJ array operator strings
    preg_match_all('/\[([^\]]*)\]\s*TJ/s', $raw, $tj);
    foreach ($tj[1] as $blk) {
        preg_match_all('/\(([^)\\\\]*(?:\\\\.[^)\\\\]*)*)\)/', $blk, $ss);
        foreach ($ss[1] as $s) $text .= stripcslashes($s) . ' ';
    }
    return $text;
}

// ═════════════════════════════════════════════════════════════════════════════
// TEXT EXTRACTION — DOCX
// ═════════════════════════════════════════════════════════════════════════════

function extractDocxElement($el): string
{
    if ($el instanceof \PhpOffice\PhpWord\Element\Text)
        return $el->getText();
    if ($el instanceof \PhpOffice\PhpWord\Element\TextRun)
        return implode('', array_map('extractDocxElement', $el->getElements()));
    if ($el instanceof \PhpOffice\PhpWord\Element\Table) {
        $rows = [];
        foreach ($el->getRows() as $row) {
            $cells = [];
            foreach ($row->getCells() as $cell)
                $cells[] = implode(' ', array_filter(
                    array_map('extractDocxElement', $cell->getElements())
                ));
            $rows[] = implode("\t", array_filter($cells));
        }
        return implode("\n", array_filter($rows));
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\ListItem)
        return extractDocxElement($el->getTextObject());
    if ($el instanceof \PhpOffice\PhpWord\Element\Title) {
        $t = $el->getText();
        return is_string($t) ? $t : extractDocxElement($t);
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\Link)
        return $el->getText();
    if (method_exists($el, 'getElements'))
        return implode(' ', array_filter(
            array_map('extractDocxElement', $el->getElements())
        ));
    return '';
}

// ═════════════════════════════════════════════════════════════════════════════
// EXTRACT TEXT FROM UPLOADED FILE
// ═════════════════════════════════════════════════════════════════════════════

$text   = '';
$method = 'none';

if ($ext === 'pdf') {

    // Method 1: smalot/pdfparser — best quality, handles encrypted / complex PDFs
    $t = extractPdfViaSmalot($tmpPath);
    if (trim($t) !== '') {
        $text = $t;
        $method = 'smalot/pdfparser';
    }

    // Method 2: pdftotext CLI — fast, high quality when binary is available
    if (trim($text) === '') {
        $t = extractPdfViaCli($tmpPath);
        if (trim($t) !== '') {
            $text = $t;
            $method = 'pdftotext-cli';
        }
    }

    // Method 3: Pure-PHP BT/ET stream parser — works without any extension
    if (trim($text) === '') {
        $t = extractPdfFallback($tmpPath);
        if (trim($t) !== '') {
            $text = $t;
            $method = 'pure-php-bt/et';
        }
    }
} else {
    // DOCX — Method 1: phpoffice/phpword (tables, headers, footers, lists)
    if (class_exists('\PhpOffice\PhpWord\IOFactory') && extension_loaded('zip')) {
        try {
            $doc = \PhpOffice\PhpWord\IOFactory::load($tmpPath);
            $ls  = [];
            foreach ($doc->getSections() as $sec) {
                foreach ($sec->getElements() as $el) {
                    $t = extractDocxElement($el);
                    if ($t !== '') $ls[] = $t;
                }
                foreach ($sec->getHeaders() as $h)
                    foreach ($h->getElements() as $el) {
                        $t = extractDocxElement($el);
                        if ($t !== '') $ls[] = $t;
                    }
                foreach ($sec->getFooters() as $f)
                    foreach ($f->getElements() as $el) {
                        $t = extractDocxElement($el);
                        if ($t !== '') $ls[] = $t;
                    }
            }
            $text   = implode("\n", $ls);
            $method = 'phpoffice/phpword';
        } catch (\Exception $e) { /* fall through */
        }
    }

    // DOCX — Method 2: ZipArchive XML strip
    // Replaces the ENTIRE <w:p …> opening tag (including all XML attributes)
    // with \n.  The old pattern /<w:p[ >\/]/ only replaced the first 5 bytes,
    // leaving attribute text such as rsidR="00631FC4" in the extracted content.
    if (trim($text) === '' && extension_loaded('zip')) {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $raw = '';
            foreach (
                [
                    'word/document.xml',
                    'word/header1.xml',
                    'word/footer1.xml',
                    'word/endnotes.xml'
                ] as $p
            ) {
                $x = $zip->getFromName($p);
                if (!$x) continue;
                $x   = preg_replace('/<w:p(?:\s[^>]*)?>/',  "\n", $x);
                $x   = preg_replace('/<w:br[^>]*\/?>/', "\n", $x);
                $raw .= strip_tags($x) . "\n";
            }
            $zip->close();
            $text   = html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $method = 'ZipArchive';
        }
    }
}

// ═════════════════════════════════════════════════════════════════════════════
// SCREEN AND RESPOND
// ═════════════════════════════════════════════════════════════════════════════

// Normalise once — converts Unicode whitespace to 0x20, collapses runs
$text = normaliseText($text);
// Get mode from POST (default to strict)
$mode = $_POST['mode'] ?? 'strict';
if (!in_array($mode, ['strict', 'fuzzy'], true)) {
    $mode = 'strict';
}

// Find all blacklisted company name occurrences in the normalised text
//$ranges = findMatchRanges($text, $BL);
$ranges = findMatchRanges($text, $BL, $mode);


// Build full-text HTML with matched spans wrapped in <mark class="bl-hit">
$hlHtml = buildHighlightedHtml($text, $ranges);

// Per-company detail summary for the frontend preview modal
//$summary = buildMatchSummary($text, $BL);
$summary = buildMatchSummary($text, $BL, $mode);

// Unique list of company names that matched, in order first seen
$matched = array_values(array_unique(array_column($ranges, 'company')));

// Verdict: discard on any match, select otherwise
$verdict = empty($ranges) ? 'select' : 'discard';

jsonOut([
    'ok'                => true,
    'name'              => $origName,
    'ext'               => $ext,
    'size'              => $size,
    'method'            => $method,
    'text_length'       => strlen($text),
    'verdict'           => $verdict,
    'matched_companies' => $matched,
    'hit_count'         => count($ranges),
    'highlighted_html'  => $hlHtml,
    'match_summary'     => $summary,
]);
