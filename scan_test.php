<?php

/**
 * scan_ajax_test.php  -  ResumeVault Screener Diagnostic Tool  (v2)
 *
 * Behaviour:
 *   PAGE LOAD   : Connects to DB, fetches 5 random blacklist entries.
 *                 Shows each name with a Copy button so you can paste
 *                 the name into test.docx for a real match test.
 *   BUTTON CLICK: "Run Test" sends an AJAX POST back to this same file.
 *                 PHP then extracts test.docx, runs strictNamePat() for
 *                 each of the 5 entries, and returns JSON results.
 *                 Steps 2-4 render entirely in the browser from that JSON.
 *
 * Place this file in the same folder as scan_ajax.php + db_config.php.
 * Place test.docx (your test resume) in the same folder.
 * DELETE after testing - no auth check.
 */

session_start();
@error_reporting(E_ALL);
@ini_set('display_errors', '1');
require_once __DIR__ . '/db_config.php';
if (file_exists(__DIR__ . '/vendor/autoload.php')) require_once __DIR__ . '/vendor/autoload.php';

function strictNamePat(string $name): string
{
    $name  = trim(preg_replace('/\s+/', ' ', $name));
    $words = explode(' ', $name);
    $parts = [];
    foreach ($words as $word) {
        if ($word === '') continue;
        $q       = preg_quote($word, '/');
        $stripped = str_replace('.', '', $word);
        $segs    = explode('.', $word);
        $allShort = count(array_filter($segs, fn($s) => strlen($s) > 2)) === 0;
        if (strlen($stripped) <= 8 && strpos($word, '.') !== false && $allShort) {
            $q = str_replace('\\.', '\\.?', $q);
        }
        $parts[] = $q;
    }
    if (empty($parts)) return preg_quote($name, '/');
    $sep = '[\s\x{00A0}\-.,\/&]+';
    return '(?<![a-zA-Z0-9])' . implode($sep, $parts) . '(?![a-zA-Z0-9])';
}

function normaliseText(string $raw): string
{
    if (!mb_check_encoding($raw, 'UTF-8'))
        $raw = mb_convert_encoding($raw, 'UTF-8', 'auto');
    $t = preg_replace('/[\x{00A0}\x{2009}\x{200A}\x{202F}\x{2002}\x{2003}\x{FEFF}]/u', ' ', $raw);
    $t = preg_replace('/[ \t]{2,}/', ' ', $t);
    $t = preg_replace('/\n{3,}/', "\n\n", $t);
    return trim($t);
}

function extractDocx(string $path): array
{
    $text = '';
    $method = 'none';
    if (class_exists('\\PhpOffice\\PhpWord\\IOFactory') && extension_loaded('zip')) {
        try {
            $doc = \PhpOffice\PhpWord\IOFactory::load($path);
            $lines = [];
            foreach ($doc->getSections() as $sec) {
                foreach ($sec->getElements() as $el) walkEl($el, $lines);
                foreach ($sec->getHeaders() as $h) foreach ($h->getElements() as $el) walkEl($el, $lines);
                foreach ($sec->getFooters() as $f) foreach ($f->getElements() as $el) walkEl($el, $lines);
            }
            $text = implode("\n", $lines);
            $method = 'phpoffice/phpword';
        } catch (\Exception $e) {
            $method = 'phpword-err:' . $e->getMessage();
        }
    }
    if (trim($text) === '' && extension_loaded('zip')) {
        $zip = new ZipArchive();
        if ($zip->open($path) === true) {
            $raw = '';
            foreach (['word/document.xml', 'word/header1.xml', 'word/footer1.xml', 'word/endnotes.xml'] as $p) {
                $x = $zip->getFromName($p);
                if (!$x) continue;
                $x = preg_replace('/<w:p(?:\\s[^>]*)?>/', "\n", $x);
                $x = preg_replace('/<w:br[^>]*\/?>/', "\n", $x);
                $raw .= preg_replace('/<[^>]+>/', '', $x) . "\n";
            }
            $zip->close();
            $text = html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $method = ($method === 'none' ? '' : 'phpword-err + ') . 'ZipArchive';
        }
    }
    return ['text' => $text, 'method' => $method];
}

function walkEl($el, array &$out): void
{
    if ($el instanceof \PhpOffice\PhpWord\Element\Text) {
        $t = $el->getText();
        if ($t !== '') $out[] = $t;
        return;
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\TextRun) {
        $out[] = implode('', array_filter(array_map('elTxt', $el->getElements())));
        return;
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\Table) {
        foreach ($el->getRows() as $row) {
            $cells = [];
            foreach ($row->getCells() as $c) {
                $cl = [];
                foreach ($c->getElements() as $ce) walkEl($ce, $cl);
                $cells[] = implode(' ', $cl);
            }
            $out[] = implode(' | ', array_filter($cells));
        }
        return;
    }
    if ($el instanceof \PhpOffice\PhpWord\Element\ListItem) {
        walkEl($el->getTextObject(), $out);
        return;
    }
    if (method_exists($el, 'getElements')) foreach ($el->getElements() as $c) walkEl($c, $out);
}
function elTxt($el): string
{
    if ($el instanceof \PhpOffice\PhpWord\Element\Text) return $el->getText();
    if (method_exists($el, 'getElements')) return implode('', array_filter(array_map('elTxt', $el->getElements())));
    return '';
}

// ── AJAX: run_test ─────────────────────────────────────────────────────────
if (($_POST['action'] ?? '') === 'run_test') {
    header('Content-Type: application/json; charset=utf-8');

    // Receive entry list from client (ids + names already fetched on page load)
    $raw   = json_decode(file_get_contents('php://input'), true) ?? [];
    $names = $raw['names'] ?? [];   // array of ['id'=>..,'name'=>..,'address'=>..]

    // Re-build entries with patterns
    $entries = [];
    foreach ($names as $n) {
        $entries[] = [
            'id'      => $n['id'],
            'name'    => $n['name'],
            'address' => $n['address'],
            'pattern' => strictNamePat($n['name']),
        ];
    }

    // Extract test.docx
    $docxPath = __DIR__ . '/test.docx';
    if (!file_exists($docxPath)) {
        echo json_encode(['ok' => false, 'error' => 'test.docx not found in ' . __DIR__]);
        exit;
    }

    try {
        $ex       = extractDocx($docxPath);
        $rawText  = $ex['text'];
        $method   = $ex['method'];
        $normText = normaliseText($rawText);
    } catch (\Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }

    $nbsp    = substr_count($rawText, "\xc2\xa0");
    $results = [];
    $allRanges = [];

    foreach ($entries as $e) {
        $pat   = '/' . ($e['pattern']) . '/iu';
        $hits  = [];
        $valid = @preg_match_all($pat, $normText, $m, PREG_OFFSET_CAPTURE);
        if ($valid !== false && !empty($m[0])) {
            foreach ($m[0] as $hit) {
                if ($hit[0] === '') continue;
                $s = $hit[1];
                $e2 = $s + strlen($hit[0]);
                $ctxS = max(0, $s - 80);
                $ctx  = substr($normText, $ctxS, ($e2 - $s) + 160);
                $rs   = $s - $ctxS;
                $re = $e2 - $ctxS;
                $hits[] = ['matched' => $hit[0], 'ctx' => $ctx, 'rs' => $rs, 're' => $re];
                $allRanges[] = ['s' => $s, 'e' => $e2, 'company' => $e['name']];
            }
        }
        $results[] = [
            'id'     => $e['id'],
            'name'   => $e['name'],
            'address' => $e['address'],
            'pattern' => $e['pattern'],
            'hits'   => $hits,
            'valid'  => ($valid !== false),
            'patErr' => ($valid === false) ? (error_get_last()['message'] ?? 'PCRE error') : '',
        ];
    }

    // Build highlighted full text
    usort($allRanges, fn($a, $b) => $a['s'] - $b['s']);
    $merged = [];
    foreach ($allRanges as $r) {
        if (!empty($merged)) {
            $last = &$merged[count($merged) - 1];
            if ($r['s'] < $last['e']) {
                if ($r['e'] > $last['e']) $last['e'] = $r['e'];
                continue;
            }
        }
        $merged[] = $r;
    }

    // Build highlighted HTML
    $hlHtml = '';
    $cur = 0;
    $len = strlen($normText);
    foreach ($merged as $r) {
        if ($r['s'] > $cur) $hlHtml .= htmlspecialchars(substr($normText, $cur, $r['s'] - $cur), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hit = substr($normText, $r['s'], $r['e'] - $r['s']);
        $co = htmlspecialchars($r['company'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hlHtml .= '<mark class="hl" title="' . $co . '">' . htmlspecialchars($hit, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</mark>';
        $cur = $r['e'];
    }
    if ($cur < $len) $hlHtml .= htmlspecialchars(substr($normText, $cur), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $hlHtml = nl2br($hlHtml);

    echo json_encode([
        'ok'       => true,
        'method'   => $method,
        'chars'    => strlen($normText),
        'lines'    => substr_count($normText, "\n") + 1,
        'nbsp'     => $nbsp,
        'normText' => htmlspecialchars($normText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'results'  => $results,
        'hlHtml'   => $hlHtml,
        'hitCount' => count($merged),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Page load: fetch 5 random entries ─────────────────────────────────────
$dbError = '';
$entries = [];
$dbTotal = 0;
try {
    $pdo = getDB();
    $dbTotal = (int)$pdo->query('SELECT COUNT(*) FROM blacklist')->fetchColumn();
    $rows = $pdo->query('SELECT id,name,address FROM blacklist ORDER BY RAND() LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $entries[] = ['id' => $r['id'], 'name' => $r['name'], 'address' => $r['address'], 'pattern' => strictNamePat($r['name'])];
    }
} catch (PDOException $ex) {
    $dbError = $ex->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>ResumeVault - Screener Diagnostic</title>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        html,
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f0f4f8;
            color: #1a1d2e;
            font-size: 15px
        }

        :root {
            --or: #e87722;
            --cy: #48CAE4;
            --gn: #16a06e;
            --rd: #e63946;
            --sr: #fff;
            --bd: #e4e8f0;
            --t2: #5a6072;
            --t3: #9098b5
        }

        .hdr {
            background: linear-gradient(135deg, #87CEEB 0%, #48CAE4 50%, #e87722 100%);
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 0 24px;
            height: 62px;
            box-shadow: 0 2px 12px rgba(72, 202, 228, .3)
        }

        .logo-wrap {
            height: 42px;
            padding: 4px 10px;
            background: rgba(255, 255, 255, .95);
            border-radius: 8px;
            display: flex;
            align-items: center
        }

        .logo-wrap img {
            height: 32px
        }

        .hdr-t {
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            text-shadow: 0 1px 3px rgba(0, 0, 0, .3)
        }

        .hdr-s {
            color: rgba(255, 255, 255, .8);
            font-size: .68rem;
            font-family: 'Courier New', monospace
        }

        .hdr-b {
            margin-left: auto;
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .35);
            border-radius: 100px;
            padding: 4px 14px;
            color: #fff;
            font-size: .7rem;
            font-weight: 600
        }

        .wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 20px
        }

        .sec {
            background: var(--sr);
            border: 1px solid var(--bd);
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .06)
        }

        .sec-hdr {
            background: linear-gradient(90deg, #1a1d2e, #2b3050);
            color: #fff;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .step {
            background: var(--or);
            color: #fff;
            border-radius: 50%;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: .8rem;
            flex-shrink: 0
        }

        .step.dim {
            background: #4a5270
        }

        .sec-hdr h2 {
            font-size: .95rem;
            font-weight: 700
        }

        .sec-hdr .m {
            margin-left: auto;
            font-size: .72rem;
            opacity: .75;
            font-family: 'Courier New', monospace
        }

        .sec-body {
            padding: 20px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: .82rem
        }

        thead th {
            background: #f0f4f8;
            padding: 9px 12px;
            text-align: left;
            font-size: .67rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--t3);
            border-bottom: 2px solid var(--bd);
            font-weight: 700
        }

        tbody td {
            padding: 9px 12px;
            border-bottom: 1px solid var(--bd);
            vertical-align: middle
        }

        tbody tr:last-child td {
            border-bottom: none
        }

        tbody tr:hover td {
            background: #f8f9fc
        }

        .cid {
            color: var(--t3);
            font-family: 'Courier New', monospace;
            font-size: .75rem
        }

        .cnm {
            font-weight: 700;
            font-size: .88rem
        }

        .cad {
            color: var(--t2);
            font-size: .76rem
        }

        .pat {
            background: #1e2235;
            border-radius: 6px;
            padding: 7px 11px;
            font-family: 'Courier New', monospace;
            font-size: .7rem;
            color: #7dd3fc;
            word-break: break-all;
            margin-top: 4px;
            border: 1px solid #2d3555
        }

        /* copy button */
        .copy-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f0f4f8;
            border: 1px solid var(--bd);
            border-radius: 6px;
            padding: 4px 10px;
            font-size: .72rem;
            font-weight: 600;
            color: var(--t2);
            cursor: pointer;
            font-family: 'Segoe UI', Arial, sans-serif;
            transition: all .15s;
            white-space: nowrap
        }

        .copy-btn:hover {
            background: var(--cy);
            color: #fff;
            border-color: var(--cy)
        }

        .copy-btn.copied {
            background: var(--gn);
            color: #fff;
            border-color: var(--gn)
        }

        /* run button */
        .run-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--or);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 11px 28px;
            font-size: .9rem;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Segoe UI', Arial, sans-serif;
            transition: opacity .15s;
            box-shadow: 0 2px 8px rgba(232, 119, 34, .3)
        }

        .run-btn:hover {
            opacity: .88
        }

        .run-btn:disabled {
            opacity: .5;
            cursor: not-allowed
        }

        .run-btn .spin {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, .4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: rot .6s linear infinite
        }

        @keyframes rot {
            to {
                transform: rotate(360deg)
            }
        }

        /* step panels 2-4 (hidden until run) */
        .deferred {
            display: none
        }

        .deferred.visible {
            display: block
        }

        .mr {
            border: 1px solid var(--bd);
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 12px;
            background: #fafbfd
        }

        .mr.hit {
            border-left: 4px solid var(--gn);
            background: #ecfdf6
        }

        .mr.miss {
            border-left: 4px solid var(--rd);
            background: #fef2f2
        }

        .mr.err {
            border-left: 4px solid var(--or);
            background: #fffbeb
        }

        .bdg {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 100px;
            padding: 3px 12px;
            font-size: .72rem;
            font-weight: 700
        }

        .bh {
            background: var(--gn);
            color: #fff
        }

        .bm {
            background: var(--rd);
            color: #fff
        }

        .be {
            background: var(--or);
            color: #fff
        }

        .mn {
            font-weight: 700;
            font-size: .9rem;
            margin-bottom: 3px
        }

        .ma {
            font-size: .75rem;
            color: var(--t2);
            margin-bottom: 7px
        }

        .exc {
            background: #fff;
            border: 1px solid var(--bd);
            border-radius: 5px;
            padding: 8px 12px;
            font-size: .78rem;
            line-height: 1.7;
            margin-top: 8px;
            font-family: 'Courier New', monospace;
            white-space: pre-wrap;
            word-break: break-word
        }

        .tp {
            background: #fafbfd;
            border: 1px solid var(--bd);
            border-radius: 7px;
            padding: 14px 16px;
            font-size: .75rem;
            line-height: 1.8;
            max-height: 420px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-break: break-word;
            font-family: 'Courier New', monospace
        }

        .hp {
            background: #fff;
            border: 1px solid var(--bd);
            border-radius: 7px;
            padding: 14px 16px;
            font-size: .82rem;
            line-height: 1.9;
            max-height: 520px;
            overflow-y: auto;
            word-break: break-word
        }

        mark.hl {
            background: #fed7aa;
            color: #92400e;
            border-radius: 3px;
            padding: 1px 4px;
            font-weight: 700;
            border: 1px solid #fb923c;
            cursor: default
        }

        .stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px
        }

        .pill {
            background: #f0f4f8;
            border: 1px solid var(--bd);
            border-radius: 8px;
            padding: 7px 14px;
            font-size: .8rem
        }

        .pill b {
            color: var(--or)
        }

        .al {
            border-radius: 8px;
            padding: 11px 15px;
            font-size: .82rem;
            margin-bottom: 12px;
            line-height: 1.6
        }

        .ae {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b
        }

        .aw {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            color: #92400e
        }

        .ag {
            background: #ecfdf6;
            border: 1px solid #6de0b4;
            color: #065f46
        }

        .ai {
            background: #e8f0fb;
            border: 1px solid #a8c0e8;
            color: #1e40af
        }

        .mt {
            display: inline-block;
            background: #e8f0fb;
            color: #1e40af;
            border: 1px solid #a8c0e8;
            border-radius: 4px;
            padding: 1px 7px;
            font-size: .7rem;
            font-weight: 600;
            font-family: 'Courier New', monospace
        }

        .dw {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            border-radius: 6px;
            padding: 10px 16px;
            font-size: .78rem;
            color: #92400e;
            margin-top: 16px
        }

        code {
            background: #f0f0f0;
            padding: 1px 5px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: .85em
        }

        /* instruction box */
        .inst-box {
            background: #f0f9ff;
            border: 1.5px solid #48CAE4;
            border-radius: 9px;
            padding: 14px 18px;
            margin-bottom: 16px;
            font-size: .82rem;
            line-height: 1.8;
            color: #0c4a6e
        }

        .inst-box ol {
            padding-left: 18px;
            margin-top: 6px
        }

        .inst-box li {
            margin-bottom: 4px
        }

        .inst-box strong {
            color: #0e7490
        }
    </style>
</head>

<body>
    <div class="hdr">
        <div class="logo-wrap"><img src="data:image/png;base64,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" alt="7hillsTS"></div>
        <div>
            <div class="hdr-t">Screener Diagnostic Tool</div>
            <div class="hdr-s">scan_ajax_test.php &mdash; delete after testing</div>
        </div>
        <div class="hdr-b">&#128295; Debug Mode</div>
    </div>
    <div class="wrap">
        <?php if ($dbError): ?>
            <div class="al ae">&#10060; <strong>Database error:</strong> <?= htmlspecialchars($dbError) ?><br>Check <code>db_config.php</code> and run <code>setup_db.php</code>.</div>
        <?php endif; ?>

        <!-- ===== STEP 1: DB Entries ===== -->
        <div class="sec">
            <div class="sec-hdr">
                <div class="step">1</div>
                <h2>Blacklist DB &mdash; 5 Random Entries</h2>
                <span class="m">Total: <?= number_format($dbTotal) ?> &nbsp;|&nbsp; Reload = new random set</span>
            </div>
            <div class="sec-body">
                <div class="inst-box">
                    <strong>How to test with these companies:</strong>
                    <ol>
                        <li>Click <strong>Copy</strong> next to any company name below.</li>
                        <li>Open <code>test.docx</code> in Microsoft Word (or create a new one).</li>
                        <li>Paste the copied name into the document and save.</li>
                        <li>Click <strong>&quot;Run Test on test.docx&quot;</strong> below to scan and see results.</li>
                    </ol>
                    You can copy multiple names &mdash; paste all of them into <code>test.docx</code> for a richer test.
                </div>
                <?php if (empty($entries) && !$dbError): ?>
                    <div class="al aw">No entries found. Run <code>setup_db.php</code> first.</div>
                <?php elseif (!empty($entries)): ?>
                    <table id="entryTable">
                        <thead>
                            <tr>
                                <th style="width:52px">ID</th>
                                <th style="width:26%">Company Name</th>
                                <th style="width:27%">Address</th>
                                <th>PCRE Pattern <span style="text-transform:none;font-weight:400;opacity:.7">(applied as /pattern/iu)</span></th>
                                <th style="width:90px;text-align:center">Copy</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entries as $e): ?>
                                <tr>
                                    <td class="cid"><?= htmlspecialchars($e['id']) ?></td>
                                    <td class="cnm"><?= htmlspecialchars($e['name']) ?></td>
                                    <td class="cad"><?= htmlspecialchars($e['address'] ?: '&mdash;') ?></td>
                                    <td>
                                        <div class="pat">/<?= htmlspecialchars($e['pattern']) ?>/iu</div>
                                    </td>
                                    <td style="text-align:center">
                                        <button class="copy-btn" onclick="copyName(this,'<?= addslashes(htmlspecialchars($e['name'])) ?>');" title="Copy company name to clipboard">
                                            &#128203; Copy
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <div style="margin-top:20px;display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                    <button class="run-btn" id="runBtn" onclick="runTest()" <?php if (empty($entries) || $dbError) echo 'disabled'; ?>>
                        <svg id="runIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polygon points="5 3 19 12 5 21 5 3" />
                        </svg>
                        Run Test on test.docx
                    </button>
                    <span id="runStatus" style="font-size:.82rem;color:var(--t2)"></span>
                </div>
            </div><!-- /.sec-body -->
        </div><!-- /.sec step 1 -->

        <!-- ===== STEP 2: Extraction (deferred) ===== -->
        <div class="sec deferred" id="step2">
            <div class="sec-hdr">
                <div class="step dim" id="step2Badge">2</div>
                <h2>DOCX Text Extraction &mdash; <code style="font-size:.85rem;color:#7dd3fc">test.docx</code></h2>
                <span class="m" id="step2Meta"></span>
            </div>
            <div class="sec-body" id="step2Body"></div>
        </div>

        <!-- ===== STEP 3: Match Results (deferred) ===== -->
        <div class="sec deferred" id="step3">
            <div class="sec-hdr">
                <div class="step dim" id="step3Badge">3</div>
                <h2>Strict Match Results &nbsp;<span style="font-weight:400;font-size:.82rem;opacity:.8">/iu &mdash; case-insensitive, flexible separator</span></h2>
                <span class="m" id="step3Meta"></span>
            </div>
            <div class="sec-body" id="step3Body"></div>
        </div>

        <!-- ===== STEP 4: Highlighted (deferred) ===== -->
        <div class="sec deferred" id="step4">
            <div class="sec-hdr">
                <div class="step dim" id="step4Badge">4</div>
                <h2>Full Document Text &mdash; Matches Highlighted</h2>
                <span class="m" id="step4Meta"></span>
            </div>
            <div class="sec-body" id="step4Body"></div>
        </div>

        <div class="dw">&#9888; <strong>Security:</strong> Delete <code>scan_ajax_test.php</code> from your server after testing &mdash; no authentication check.</div>
    </div><!-- /.wrap -->

    <script>
        'use strict';

        // Entries fetched at page-load time — sent back to server during run
        var ENTRIES = <?php echo json_encode($entries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;


        // ── Copy company name to clipboard ──────────────────────────────────────────
        function copyName(btn, name) {
            // Decode HTML entities the PHP addslashes/htmlspecialchars may have added
            var tmp = document.createElement('textarea');
            tmp.innerHTML = name;
            var plain = tmp.value;

            navigator.clipboard.writeText(plain).then(function() {
                btn.textContent = '\u2713 Copied!';
                btn.classList.add('copied');
                setTimeout(function() {
                    btn.innerHTML = '&#128203; Copy';
                    btn.classList.remove('copied');
                }, 2000);
            }).catch(function() {
                // Fallback for browsers that block clipboard
                tmp.style.position = 'fixed';
                tmp.style.opacity = '0';
                document.body.appendChild(tmp);
                tmp.select();
                document.execCommand('copy');
                document.body.removeChild(tmp);
                btn.textContent = '\u2713 Copied!';
                btn.classList.add('copied');
                setTimeout(function() {
                    btn.innerHTML = '&#128203; Copy';
                    btn.classList.remove('copied');
                }, 2000);
            });
        }

        // ── Escape for safe innerHTML insertion ─────────────────────────────────────
        function esc(s) {
            var d = document.createElement('div');
            d.textContent = String(s == null ? '' : s);
            return d.innerHTML;
        }

        // ── Activate a step panel ───────────────────────────────────────────────────
        function showStep(n) {
            var sec = document.getElementById('step' + n);
            var badge = document.getElementById('step' + n + 'Badge');
            sec.classList.add('visible');
            if (badge) {
                badge.classList.remove('dim');
            }
            sec.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        // ── Main: Run Test button ────────────────────────────────────────────────────
        async function runTest() {
            var btn = document.getElementById('runBtn');
            var status = document.getElementById('runStatus');
            btn.disabled = true;
            document.getElementById('runIcon').outerHTML =
                '<span class="spin" id="runIcon"></span>';
            status.textContent = 'Extracting text and running match\u2026';

            // Reset steps
            ['2', '3', '4'].forEach(function(n) {
                var s = document.getElementById('step' + n);
                s.classList.remove('visible');
                var b = document.getElementById('step' + n + 'Badge');
                if (b) b.classList.add('dim');
                document.getElementById('step' + n + 'Body').innerHTML = '';
                document.getElementById('step' + n + 'Meta').textContent = '';
            });

            var payload = {
                action: 'run_test',
                names: ENTRIES.map(function(e) {
                    return {
                        id: e.id,
                        name: e.name,
                        address: e.address
                    };
                })
            };

            var resp, data;
            try {
                resp = await fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                var text = await resp.text();
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    status.textContent = 'Server returned invalid JSON.';
                    status.style.color = 'var(--rd)';
                    console.error('Raw response:', text.slice(0, 600));
                    resetBtn();
                    return;
                }
            } catch (e) {
                status.textContent = 'Network error: ' + e.message;
                status.style.color = 'var(--rd)';
                resetBtn();
                return;
            }

            if (!data.ok) {
                status.textContent = '\u274c ' + (data.error || 'Test failed.');
                status.style.color = 'var(--rd)';
                resetBtn();
                return;
            }

            status.textContent = '\u2713 Done \u2014 ' + data.hitCount + ' region(s) matched.';
            status.style.color = 'var(--gn)';
            resetBtn();

            renderStep2(data);
            renderStep3(data);
            renderStep4(data);
        }

        function resetBtn() {
            var btn = document.getElementById('runBtn');
            btn.disabled = false;
            var spin = document.getElementById('runIcon');
            if (spin) {
                spin.outerHTML =
                    '<svg id="runIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
                    '<polygon points="5 3 19 12 5 21 5 3"/></svg>';
            }
        }

        // ── STEP 2 renderer ──────────────────────────────────────────────────────────
        function renderStep2(data) {
            document.getElementById('step2Meta').textContent = 'Method: ' + data.method;

            var nbspWarn = '';
            if (data.nbsp > 0) {
                nbspWarn = '<div class="al aw">' +
                    '\u26a0 <strong>' + data.nbsp + ' non-breaking space(s)</strong> (U+00A0) found in raw text. ' +
                    'Converted to 0x20 by normaliseText() before matching \u2014 ' +
                    'so \u201cAbweb\u00a0Infotech\u201d (NBSP between words) is correctly detected.' +
                    '</div>';
            }

            var html =
                '<div class="stats">' +
                '<div class="pill">Chars: <b>' + data.chars.toLocaleString() + '</b></div>' +
                '<div class="pill">Lines: <b>' + data.lines.toLocaleString() + '</b></div>' +
                '<div class="pill">Method: <span class="mt">' + esc(data.method) + '</span></div>' +
                '</div>' +
                nbspWarn +
                '<div class="al ag">\u2713 Extraction OK. Unicode whitespace normalised. Full text below.</div>' +
                '<div class="tp">' + data.normText + '</div>';

            document.getElementById('step2Body').innerHTML = html;
            showStep(2);
        }

        // ── STEP 3 renderer ──────────────────────────────────────────────────────────
        function renderStep3(data) {
            var matched = data.results.filter(function(r) {
                return r.hits.length > 0;
            }).length;
            document.getElementById('step3Meta').textContent =
                matched + ' / ' + data.results.length + ' matched';

            var regexInfo =
                '<div class="al ai" style="margin-bottom:14px">' +
                '<strong>Regex design:</strong><br>' +
                '\u2022 <strong>Flag <code>/iu</code></strong> \u2014 case-insensitive + UTF-8 Unicode<br>' +
                '\u2022 <strong>Boundary</strong> <code>(?&lt;![a-zA-Z0-9])</code> \u2026 <code>(?![a-zA-Z0-9])</code>' +
                ' \u2014 punctuation/newline allowed adjacent to company name; partial-word matches blocked<br>' +
                '\u2022 <strong>Separator</strong> <code>[\\s\\x{00A0}\\-.,\\/&amp;]+</code>' +
                ' \u2014 ASCII whitespace + NBSP + hyphen + comma + dot + slash + ampersand<br>' +
                '\u2022 <strong>Abbreviation dots optional</strong> \u2014 C.G.A.T.S. also matches CGATS' +
                '</div>';

            var rows = '';
            data.results.forEach(function(e) {
                var hasHit = e.hits.length > 0;
                var hasErr = !e.valid;
                var cls = hasErr ? 'err' : (hasHit ? 'hit' : 'miss');
                var badge = hasErr ?
                    '<span class="bdg be">\u26a0 REGEX ERROR</span>' :
                    (hasHit ?
                        '<span class="bdg bh">\u2713 MATCH \xd7' + e.hits.length + '</span>' :
                        '<span class="bdg bm">\u2715 MISS</span>');

                var excerpts = '';
                e.hits.slice(0, 3).forEach(function(h) {
                    var ctx = h.ctx;
                    var before = ctx.slice(0, h.rs);
                    var match = ctx.slice(h.rs, h.re);
                    var after = ctx.slice(h.re);
                    excerpts +=
                        '<div class="exc">' +
                        esc(before) +
                        '<mark class="hl">' + esc(match) + '</mark>' +
                        esc(after) +
                        '</div>';
                });
                if (e.hits.length > 3) {
                    excerpts += '<div style="font-size:.72rem;color:var(--t2);margin-top:4px">&hellip; and ' +
                        (e.hits.length - 3) + ' more</div>';
                }

                var missMsg = !hasHit && !hasErr ?
                    '<div style="font-size:.78rem;color:var(--rd);margin-top:6px">' +
                    '\u2715 Not found. Paste this company name into test.docx and re-run.</div>' :
                    '';
                var errMsg = hasErr ?
                    '<div class="al ae" style="margin-top:8px">Pattern error: ' + esc(e.patErr) + '</div>' :
                    '';

                rows +=
                    '<div class="mr ' + cls + '">' +
                    '<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:8px">' +
                    '<div>' +
                    '<div class="mn">' + esc(e.name) + '</div>' +
                    (e.address ? '<div class="ma">\uD83D\uDCCD ' + esc(e.address) + '</div>' : '') +
                    '</div>' +
                    badge +
                    '</div>' +
                    '<div style="margin-top:8px">' +
                    '<div style="font-size:.68rem;color:var(--t3);font-weight:700;letter-spacing:.05em;margin-bottom:2px">PCRE PATTERN:</div>' +
                    '<div class="pat">/' + esc(e.pattern) + '/iu</div>' +
                    '</div>' +
                    errMsg + excerpts + missMsg +
                    '</div>';
            });

            document.getElementById('step3Body').innerHTML = regexInfo + rows;
            showStep(3);
        }

        // ── STEP 4 renderer ──────────────────────────────────────────────────────────
        function renderStep4(data) {
            document.getElementById('step4Meta').textContent = data.hitCount + ' highlighted region(s)';

            var html;
            if (data.hitCount === 0) {
                html =
                    '<div class="al aw">\u26a0 No matches. Paste company names from Step 1 into test.docx and re-run.</div>' +
                    '<div class="hp">' + data.normText + '</div>';
            } else {
                html =
                    '<div class="al ag">' +
                    '\u2713 <strong>' + data.hitCount + '</strong> region(s) highlighted. ' +
                    '<mark class="hl" style="font-size:.78rem">Orange</mark> = blacklisted company detected.' +
                    '</div>' +
                    '<div class="hp">' + data.hlHtml + '</div>';
            }

            document.getElementById('step4Body').innerHTML = html;
            showStep(4);
        }
    </script>
</body>

</html>