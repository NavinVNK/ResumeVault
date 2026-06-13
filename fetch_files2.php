<?php
session_start();
if (!isset($_SESSION['rv_user'])) {
    header('Location: login.php');
    exit;
}
$rv_user  = $_SESSION['rv_user'];
$rv_role  = $_SESSION['rv_role'] ?? 'user';
// Only 'admin' and 'super_admin' may use full fetch_files.php
// Regular users land here (fetch_files1.php) — no blacklist CRUD

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>7hillsTS — ResumeVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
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
            height: 100%;
            overflow: hidden
        }

        :root {
            --bg: #f4f6fa;
            --surface: #fff;
            --surface2: #f8f9fc;
            --border: #e4e8f0;
            --border2: #d0d5e0;
            --text: #1a1d2e;
            --text2: #5a6072;
            --text3: #9098b5;
            --accent: #1a1d2e;
            --orange: #e87722;
            --orange-light: #fdf0e6;
            --orange-border: #f5c397;
            --sel: #16a06e;
            --sel-bg: #ecfdf6;
            --sel-border: #6de0b4;
            --disc: #e63946;
            --disc-bg: #fef2f2;
            --disc-border: #fca5a5;
            --amber: #f59e0b;
            --amber-bg: #fffbeb;
            --r: 10px;
            --r-sm: 6px;
            --r-xs: 4px;
            --shadow: 0 1px 3px rgba(0, 0, 0, .07), 0 4px 12px rgba(0, 0, 0, .05);
            --shadow-lg: 0 8px 32px rgba(0, 0, 0, .14);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            flex-direction: column
        }

        /* ─ Header ── */
        .hdr {
            background: linear-gradient(135deg, #87CEEB 0%, #48CAE4 50%, #e87722 100%);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            height: 68px;
            flex-shrink: 0;
            box-shadow: 0 2px 16px rgba(72, 202, 228, .35);
            position: relative;
            overflow: hidden;
        }

        /* subtle shine overlay */
        .hdr::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(255, 255, 255, .06) 0%, transparent 100%);
            pointer-events: none
        }

        .hdr-left {
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
            z-index: 1
        }

        /* white-background logo box with transparent logo feel */
        .hdr-logo-wrap {
            height: 50px;
            padding: 5px 12px;
            background: rgba(255, 255, 255, .95);
            border: 1px solid rgba(255, 255, 255, .6);
            border-radius: 9px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .18);
        }

        .hdr-logo {
            height: 38px;
            width: auto;
            display: block;
            filter: drop-shadow(0 1px 3px rgba(0, 0, 0, .15));
            opacity: 1
        }

        .hdr-divider {
            width: 1px;
            height: 34px;
            background: rgba(255, 255, 255, .5)
        }

        .hdr-appname {
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .hdr-title {
            font-size: .95rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -.01em;
            text-shadow: 0 1px 4px rgba(0, 0, 0, .35)
        }

        .hdr-sub {
            font-size: .62rem;
            color: rgba(255, 255, 255, .85);
            font-family: 'JetBrains Mono', monospace;
            text-shadow: 0 1px 2px rgba(0, 0, 0, .2)
        }

        .hdr-right {
            display: flex;
            align-items: center;
            gap: 10px;
            position: relative;
            z-index: 1
        }

        .hdr-pill {
            font-size: .6rem;
            font-family: 'JetBrains Mono', monospace;
            background: rgba(255, 255, 255, .25);
            color: #fff;
            padding: 3px 10px;
            border-radius: 100px;
            border: 1px solid rgba(255, 255, 255, .4);
            font-weight: 600
        }

        .hdr-badge-sel {
            font-size: .6rem;
            font-family: 'JetBrains Mono', monospace;
            background: rgba(22, 160, 110, .3);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, .4);
            padding: 3px 10px;
            border-radius: 100px;
            display: none;
            font-weight: 600
        }

        .hdr-badge-disc {
            font-size: .6rem;
            font-family: 'JetBrains Mono', monospace;
            background: rgba(180, 30, 40, .35);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, .4);
            padding: 3px 10px;
            border-radius: 100px;
            display: none;
            font-weight: 600
        }

        /* ─ Toolbar ── */
        .toolbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 9px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
            flex-wrap: wrap
        }

        .btn-browse {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 18px;
            border-radius: var(--r-sm);
            background: var(--orange);
            color: #fff;
            font-size: .8rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: background .15s, transform .1s;
            white-space: nowrap;
            flex-shrink: 0
        }

        .btn-browse:hover {
            background: #c9661a
        }

        .btn-browse:active {
            transform: scale(.98)
        }

        .btn-browse:disabled {
            opacity: .5;
            cursor: not-allowed
        }

        .btn-browse svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0
        }

        .scan-path {
            flex: 1;
            min-width: 160px;
            max-width: 480px;
            font-size: .72rem;
            font-family: 'JetBrains Mono', monospace;
            color: var(--text2);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 7px 11px
        }

        #folderPicker {
            display: none
        }

        .progress-wrap {
            flex: 1;
            min-width: 120px;
            display: none;
            flex-direction: column;
            gap: 3px
        }

        .progress-label {
            font-size: .64rem;
            color: var(--text2);
            font-family: 'JetBrains Mono', monospace
        }

        .progress-bar-track {
            height: 5px;
            background: var(--border);
            border-radius: 100px;
            overflow: hidden
        }

        .progress-bar-fill {
            height: 100%;
            background: var(--orange);
            border-radius: 100px;
            width: 0%;
            transition: width .25s ease
        }

        .btn-cancel {
            display: none;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: var(--r-sm);
            background: var(--disc-bg);
            color: var(--disc);
            border: 1px solid var(--disc-border);
            font-size: .74rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap
        }

        .btn-cancel:hover {
            background: #fee2e2
        }

        /* ─ Shell ── */
        .shell {
            display: flex;
            flex: 1;
            overflow: hidden;
            min-height: 0
        }

        /* ─ Sidebar ── */
        .sidebar {
            width: 290px;
            flex-shrink: 0;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            overflow: hidden
        }

        .sidebar-inner {
            flex: 1;
            overflow-y: auto;
            padding: 16px 14px;
            display: flex;
            flex-direction: column;
            gap: 16px
        }

        .sidebar-inner::-webkit-scrollbar {
            width: 3px
        }

        .sidebar-inner::-webkit-scrollbar-thumb {
            background: var(--border2)
        }

        .s-section {
            display: flex;
            flex-direction: column;
            gap: 8px
        }

        .s-label {
            font-size: .58rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--text3);
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: space-between
        }

        hr.dv {
            border: none;
            border-top: 1px solid var(--border)
        }

        /* summary cards */
        .sum-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px
        }

        .sum-card {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 10px 11px;
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .sum-card-val {
            font-size: 1.3rem;
            font-weight: 700;
            line-height: 1;
            font-family: 'JetBrains Mono', monospace
        }

        .sum-card-lbl {
            font-size: .58rem;
            color: var(--text3);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: .06em
        }

        .c-sel .sum-card-val {
            color: var(--sel)
        }

        .c-disc .sum-card-val {
            color: var(--disc)
        }

        .c-bl .sum-card-val {
            color: var(--orange)
        }

        .c-tot .sum-card-val {
            color: var(--text)
        }

        /* ─ Blacklist manager ── */
        .bl-toolbar {
            display: flex;
            gap: 5px;
            margin-bottom: 5px
        }

        .bl-search-box {
            flex: 1;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 5px 9px;
            font-size: .7rem;
            font-family: 'JetBrains Mono', monospace;
            color: var(--text);
            outline: none;
            transition: border-color .12s
        }

        .bl-search-box:focus {
            border-color: var(--orange)
        }

        .bl-search-box::placeholder {
            color: var(--text3)
        }

        .btn-bl-add-new {
            padding: 5px 10px;
            border-radius: var(--r-sm);
            background: var(--orange);
            color: #fff;
            border: none;
            font-size: .72rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 4px;
            flex-shrink: 0;
            transition: background .12s
        }

        .btn-bl-add-new:hover {
            background: #c9661a
        }

        .bl-scroll {
            max-height: 200px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .bl-scroll::-webkit-scrollbar {
            width: 3px
        }

        .bl-scroll::-webkit-scrollbar-thumb {
            background: var(--border2)
        }

        .bl-entry {
            display: flex;
            align-items: center;
            gap: 5px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 5px 8px;
            transition: border-color .12s
        }

        .bl-entry:hover {
            border-color: var(--orange-border)
        }

        .bl-entry.editing {
            border-color: var(--orange);
            background: var(--orange-light)
        }

        .bl-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--orange);
            flex-shrink: 0
        }

        .bl-name {
            flex: 1;
            font-family: 'JetBrains Mono', monospace;
            font-size: .67rem;
            color: var(--text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap
        }

        .bl-edit-input {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            font-family: 'JetBrains Mono', monospace;
            font-size: .67rem;
            color: var(--text);
            display: none
        }

        .bl-entry.editing .bl-name {
            display: none
        }

        .bl-entry.editing .bl-edit-input {
            display: block
        }

        .bl-actions {
            display: flex;
            gap: 2px;
            flex-shrink: 0
        }

        .bl-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: .75rem;
            line-height: 1;
            transition: all .12s;
            color: var(--text3)
        }

        .bl-btn:hover {
            background: var(--border)
        }

        .bl-btn.edit:hover {
            color: var(--orange)
        }

        .bl-btn.save:hover {
            color: var(--sel)
        }

        .bl-btn.cancel-edit:hover {
            color: var(--disc)
        }

        .bl-btn.del:hover {
            color: var(--disc);
            background: var(--disc-bg)
        }

        .bl-btn.edit-only {
            display: none
        }

        .bl-entry.editing .bl-btn.normal-only {
            display: none
        }

        .bl-entry.editing .bl-btn.edit-only {
            display: inline-flex
        }

        /* [28-May-2026] Selected ReHirelisted Items - Light Amber Highlight */
        .bl-entry {
            background: var(--surface2);
            border: 1px solid var(--border);
            transition: all 0.25s ease;
        }

        .bl-entry.selected {
            background: var(--amber-bg) !important;
            /* Light Amber */
            border-color: var(--amber) !important;
            box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.15);
        }

        .bl-entry.selected .bl-dot {
            background: var(--amber);
        }

        .bl-entry.selected .bl-name {
            color: #92400e;
            font-weight: 600;
        }

        /* [28-May-2026] Selected ReHirelisted Items - Light Amber Highlight */
        .bl-empty {
            font-size: .68rem;
            color: var(--text3);
            padding: 8px 4px;
            text-align: center
        }

        .bl-status {
            font-size: .62rem;
            padding: 4px 8px;
            border-radius: var(--r-sm);
            margin-top: 4px;
            display: none;
            text-align: center
        }

        .bl-status.ok {
            background: var(--sel-bg);
            color: #065f46;
            border: 1px solid var(--sel-border);
            display: block
        }

        .bl-status.err {
            background: var(--disc-bg);
            color: #991b1b;
            border: 1px solid var(--disc-border);
            display: block
        }

        .bl-count-badge {
            font-size: .6rem;
            font-family: 'JetBrains Mono', monospace;
            background: var(--orange-light);
            color: var(--orange);
            border: 1px solid var(--orange-border);
            padding: 1px 6px;
            border-radius: 100px;
            font-weight: 600
        }

        .bl-note {
            font-size: .6rem;
            color: var(--text3);
            line-height: 1.5;
            margin-top: 2px
        }

        /* ─ Panels ── */
        .panels {
            flex: 1;
            display: flex;
            overflow: hidden;
            min-width: 0
        }

        .panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden
        }

        .panel+.panel {
            border-left: 1px solid var(--border)
        }

        .panel-hdr {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 16px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            flex-shrink: 0
        }

        .panel-hdr-left {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .panel-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%
        }

        .panel-dot-sel {
            background: var(--sel)
        }

        .panel-dot-disc {
            background: var(--disc)
        }

        .panel-title {
            font-size: .82rem;
            font-weight: 700
        }

        .panel-badge {
            font-size: .62rem;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            padding: 2px 8px;
            border-radius: 100px
        }

        .panel-badge-sel {
            background: var(--sel-bg);
            color: var(--sel);
            border: 1px solid var(--sel-border)
        }

        .panel-badge-disc {
            background: var(--disc-bg);
            color: var(--disc);
            border: 1px solid var(--disc-border)
        }

        .panel-search {
            padding: 8px 12px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            flex-shrink: 0
        }

        .panel-search input {
            width: 100%;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 6px 10px;
            font-size: .72rem;
            font-family: 'JetBrains Mono', monospace;
            color: var(--text);
            outline: none;
            transition: border-color .12s
        }

        .panel-search input:focus {
            border-color: var(--orange)
        }

        .panel-search input::placeholder {
            color: var(--text3)
        }

        .file-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            background: var(--bg)
        }

        .file-list::-webkit-scrollbar {
            width: 4px
        }

        .file-list::-webkit-scrollbar-thumb {
            background: var(--border2);
            border-radius: 2px
        }

        /* ─ File card ── */
        .file-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--r);
            padding: 11px 13px;
            display: flex;
            align-items: flex-start;
            gap: 11px;
            cursor: pointer;
            transition: all .15s;
            position: relative;
            box-shadow: var(--shadow)
        }

        .file-card:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg)
        }

        .file-card.sel:hover {
            border-color: var(--sel)
        }

        .file-card.disc:hover {
            border-color: var(--disc)
        }

        .file-card:hover .fc-preview {
            opacity: 1
        }

        .file-card.scanning {
            opacity: .7;
            cursor: default;
            background: linear-gradient(90deg, var(--surface) 25%, var(--surface2) 50%, var(--surface) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.4s infinite
        }

        @keyframes shimmer {
            0% {
                background-position: 200% 0
            }

            100% {
                background-position: -200% 0
            }
        }

        .fc-icon {
            width: 36px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 5px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1px;
            font-size: .6rem;
            font-weight: 700;
            letter-spacing: .03em
        }

        .fc-icon-pdf {
            background: #fff0f0;
            color: #EC1C24;
            border: 1.5px solid #f7a0a4
        }

        .fc-icon-docx {
            background: #e8f0fb;
            color: #2b579a;
            border: 1.5px solid #a8c0e8
        }

        .fc-body {
            flex: 1;
            min-width: 0
        }

        .fc-name {
            font-size: .8rem;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 3px
        }

        .fc-meta {
            font-size: .62rem;
            color: var(--text3);
            font-family: 'JetBrains Mono', monospace;
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
            align-items: center
        }

        .fc-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 6px
        }

        .fc-tag {
            font-size: .58rem;
            padding: 2px 7px;
            border-radius: 100px;
            font-weight: 600;
            background: var(--disc-bg);
            color: #991b1b;
            border: 1px solid var(--disc-border)
        }

        .fc-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
            flex-shrink: 0
        }

        .fc-idx {
            font-size: .62rem;
            color: var(--text3);
            font-family: 'JetBrains Mono', monospace
        }

        .fc-preview {
            font-size: .6rem;
            color: var(--text3);
            opacity: 0;
            transition: opacity .15s;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 3px;
            padding: 2px 6px;
            white-space: nowrap
        }

        .fc-scan-label {
            font-size: .7rem;
            color: var(--text3);
            font-family: 'JetBrains Mono', monospace;
            display: flex;
            align-items: center;
            gap: 6px
        }

        .fc-spin {
            width: 11px;
            height: 11px;
            border: 2px solid var(--border);
            border-top-color: var(--text2);
            border-radius: 50%;
            animation: rot .7s linear infinite;
            flex-shrink: 0
        }

        @keyframes rot {
            to {
                transform: rotate(360deg)
            }
        }

        /* ─ Empty state ── */
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 40px 20px;
            text-align: center;
            flex: 1;
            color: var(--text3)
        }

        .empty-state svg {
            width: 44px;
            height: 44px;
            opacity: .25
        }

        .empty-state h3 {
            font-size: .85rem;
            font-weight: 700;
            color: var(--text2)
        }

        .empty-state p {
            font-size: .7rem;
            max-width: 190px;
            line-height: 1.7
        }

        /* ─ Modal ── */
        .overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 900;
            background: rgba(10, 12, 22, .65);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 20px
        }

        .overlay.open {
            display: flex
        }

        .modal {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            width: 100%;
            max-width: 880px;
            max-height: 92vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            animation: modal-in .22s cubic-bezier(.2, .8, .3, 1) both
        }

        @keyframes modal-in {
            from {
                opacity: 0;
                transform: translateY(16px) scale(.97)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        .m-hdr {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding: 15px 20px 11px;
            border-bottom: 1px solid var(--border);
            flex-shrink: 0
        }

        .m-hl {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0
        }

        .m-fname {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap
        }

        .m-badges {
            display: flex;
            gap: 5px;
            flex-wrap: wrap
        }

        .m-badge {
            font-size: .6rem;
            font-family: 'JetBrains Mono', monospace;
            padding: 2px 8px;
            border-radius: 100px;
            border: 1px solid var(--border);
            color: var(--text3)
        }

        .m-badge.ext-pdf {
            border-color: #f7a0a4;
            color: #EC1C24;
            background: #fff0f0
        }

        .m-badge.ext-docx {
            border-color: #a8c0e8;
            color: #2b579a;
            background: #e8f0fb
        }

        .m-badge.v-sel {
            border-color: var(--sel-border);
            color: var(--sel);
            background: var(--sel-bg)
        }

        .m-badge.v-disc {
            border-color: var(--disc-border);
            color: var(--disc);
            background: var(--disc-bg)
        }

        .m-badge.amber {
            border-color: #fcd34d;
            color: #92400e;
            background: var(--amber-bg)
        }

        .m-cls {
            background: none;
            border: 1px solid var(--border);
            color: var(--text3);
            cursor: pointer;
            font-size: .9rem;
            line-height: 1;
            padding: 5px 7px;
            border-radius: var(--r-sm);
            flex-shrink: 0;
            transition: all .12s;
            font-weight: 600
        }

        .m-cls:hover {
            background: var(--disc-bg);
            border-color: var(--disc-border);
            color: var(--disc)
        }

        .m-verdict {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            font-size: .8rem;
            font-weight: 700;
            flex-shrink: 0
        }

        .m-verdict.sel {
            background: var(--sel-bg);
            border-bottom: 2px solid var(--sel);
            color: #065f46
        }

        .m-verdict.disc {
            background: var(--disc-bg);
            border-bottom: 2px solid var(--disc);
            color: #991b1b
        }

        .m-verdict-sub {
            font-weight: 400;
            font-size: .72rem;
            margin-left: 3px;
            opacity: .85
        }

        .m-legend {
            display: none;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
            padding: 7px 20px;
            background: var(--amber-bg);
            border-bottom: 1px solid #fcd34d;
            flex-shrink: 0;
            font-size: .67rem;
            color: #92400e
        }

        .m-legend.show {
            display: flex
        }

        .hl-swatch {
            width: 13px;
            height: 11px;
            background: #fef3c7;
            border: 1.5px solid var(--amber);
            border-radius: 2px;
            flex-shrink: 0
        }

        .lchip {
            font-size: .6rem;
            padding: 2px 7px;
            border-radius: 100px;
            background: var(--disc-bg);
            border: 1px solid var(--disc-border);
            color: #991b1b;
            font-weight: 600
        }

        .m-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 7px 20px;
            background: var(--surface2);
            border-bottom: 1px solid var(--border);
            flex-shrink: 0;
            gap: 10px;
            flex-wrap: wrap
        }

        .m-nav {
            display: flex;
            align-items: center;
            gap: 6px
        }

        .nbtn {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 4px 11px;
            font-size: .7rem;
            cursor: pointer;
            color: var(--text);
            transition: all .12s;
            font-family: 'Inter', sans-serif
        }

        .nbtn:hover:not(:disabled) {
            border-color: var(--amber);
            color: #92400e;
            background: var(--amber-bg)
        }

        .nbtn:disabled {
            opacity: .3;
            cursor: not-allowed
        }

        .hit-info {
            font-size: .68rem;
            color: var(--text3);
            font-family: 'JetBrains Mono', monospace
        }

        .hit-info b {
            color: var(--disc);
            font-weight: 700
        }

        .m-srch-wrap {
            display: flex;
            align-items: center;
            gap: 5px
        }

        .m-srch-wrap input {
            width: 165px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--r-sm);
            padding: 5px 9px;
            font-size: .7rem;
            font-family: 'JetBrains Mono', monospace;
            color: var(--text);
            outline: none;
            transition: border-color .12s
        }

        .m-srch-wrap input:focus {
            border-color: var(--orange)
        }

        .m-srch-wrap input::placeholder {
            color: var(--text3)
        }

        .s-cnt {
            font-size: .62rem;
            color: var(--text3);
            white-space: nowrap;
            font-family: 'JetBrains Mono', monospace
        }

        .m-table-wrap {
            flex-shrink: 0;
            overflow: auto;
            border-bottom: 1px solid var(--border);
            max-height: 170px
        }

        .m-table-wrap::-webkit-scrollbar {
            width: 3px;
            height: 3px
        }

        .m-table-wrap::-webkit-scrollbar-thumb {
            background: var(--border2)
        }

        .mtbl {
            width: 100%;
            border-collapse: collapse;
            font-size: .68rem
        }

        .mtbl th {
            background: var(--surface2);
            padding: 6px 11px;
            text-align: left;
            border: 1px solid var(--border);
            font-size: .58rem;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: var(--text3);
            font-weight: 600
        }

        .mtbl td {
            padding: 7px 11px;
            border: 1px solid var(--border);
            vertical-align: top
        }

        .mtbl tr:nth-child(even) td {
            background: var(--surface2)
        }

        .co-name {
            font-weight: 700;
            color: var(--text)
        }

        .co-pat {
            font-family: 'JetBrains Mono', monospace;
            font-size: .57rem;
            color: var(--text3);
            word-break: break-all;
            margin-top: 2px
        }

        .co-hits {
            font-weight: 700;
            color: var(--disc)
        }

        .co-match {
            font-family: 'JetBrains Mono', monospace;
            font-size: .64rem;
            color: var(--disc);
            font-weight: 700
        }

        .co-ctx {
            font-size: .61rem;
            color: var(--text2);
            border-left: 2px solid var(--amber);
            padding-left: 6px;
            margin-top: 3px;
            line-height: 1.5
        }

        .m-body {
            flex: 1;
            overflow-y: auto;
            padding: 18px 22px;
            font-family: 'JetBrains Mono', monospace;
            font-size: .74rem;
            line-height: 1.9;
            color: var(--text);
            white-space: pre-wrap;
            word-break: break-word;
            background: #fafbfd
        }

        .m-body::-webkit-scrollbar {
            width: 4px
        }

        .m-body::-webkit-scrollbar-thumb {
            background: var(--border2);
            border-radius: 2px
        }

        mark.bl-hit {
            background: #fef3c7;
            color: #78350f;
            border-radius: 3px;
            padding: 0 3px;
            border-bottom: 2px solid var(--amber);
            font-weight: 700;
            cursor: help;
            position: relative
        }

        mark.bl-hit:hover {
            background: #fde68a
        }

        mark.bl-hit.active-hit {
            background: #fcd34d;
            color: #451a03;
            outline: 2px solid var(--amber);
            border-radius: 3px
        }

        mark.bl-hit::after {
            content: attr(data-company);
            position: absolute;
            bottom: calc(100% + 6px);
            left: 50%;
            transform: translateX(-50%);
            background: var(--accent);
            color: #d4f53c;
            font-size: .6rem;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            padding: 4px 9px;
            border-radius: 5px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity .12s;
            z-index: 10
        }

        mark.bl-hit:hover::after {
            opacity: 1
        }

        mark.sh {
            background: #ecfdf6;
            color: #065f46;
            border-radius: 2px;
            padding: 0 2px;
            border-bottom: 1px solid var(--sel-border)
        }

        mark.sh.active-sh {
            background: var(--sel-border);
            outline: 1.5px solid var(--sel)
        }

        .m-loading {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: var(--text3)
        }

        .big-spin {
            width: 28px;
            height: 28px;
            border: 3px solid var(--border);
            border-top-color: var(--orange);
            border-radius: 50%;
            animation: rot .8s linear infinite
        }

        /* ─ Confirm dialog ── */
        .confirm-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1000;
            background: rgba(10, 12, 22, .55);
            backdrop-filter: blur(3px);
            align-items: center;
            justify-content: center
        }

        .confirm-overlay.open {
            display: flex
        }

        .confirm-box {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--r);
            padding: 24px 28px;
            max-width: 360px;
            width: 100%;
            box-shadow: var(--shadow-lg);
            animation: modal-in .18s ease both
        }

        .confirm-box h3 {
            font-size: .9rem;
            font-weight: 700;
            margin-bottom: 8px
        }

        .confirm-box p {
            font-size: .78rem;
            color: var(--text2);
            line-height: 1.6;
            margin-bottom: 18px
        }

        .confirm-box p strong {
            color: var(--disc)
        }

        .confirm-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end
        }

        .btn-confirm-del {
            padding: 7px 16px;
            border-radius: var(--r-sm);
            background: var(--disc);
            color: #fff;
            border: none;
            font-size: .78rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .12s
        }

        .btn-confirm-del:hover {
            background: #c02d3a
        }

        .btn-confirm-cancel {
            padding: 7px 14px;
            border-radius: var(--r-sm);
            background: var(--surface2);
            color: var(--text);
            border: 1px solid var(--border);
            font-size: .78rem;
            font-weight: 600;
            cursor: pointer
        }

        .btn-confirm-cancel:hover {
            background: var(--bg)
        }

        /* ─ Floating action button ── */
        .fab-wrap {
            position: fixed;
            bottom: 28px;
            right: 28px;
            z-index: 800;
            display: none;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
        }

        .fab-wrap.visible {
            display: flex;
            animation: fab-in .35s cubic-bezier(.2, .8, .3, 1) both
        }

        @keyframes fab-in {
            from {
                opacity: 0;
                transform: translateY(24px) scale(.85)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        .fab-main {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 20px;
            border-radius: 50px;
            background: linear-gradient(135deg, #1a1d2e, #2d3460);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: .82rem;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 6px 24px rgba(26, 29, 46, .45);
            transition: transform .15s, box-shadow .15s;
            white-space: nowrap;
        }

        .fab-main:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 32px rgba(26, 29, 46, .55)
        }

        .fab-main:active {
            transform: translateY(0)
        }

        .fab-main svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0
        }

        .fab-secondary {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 50px;
            background: var(--orange);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: .78rem;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 4px 18px rgba(232, 119, 34, .4);
            transition: transform .15s, box-shadow .15s;
            white-space: nowrap;
        }

        .fab-secondary:hover {
            transform: translateY(-2px);
            background: #c9661a;
            box-shadow: 0 8px 24px rgba(232, 119, 34, .5)
        }

        .fab-secondary:active {
            transform: translateY(0)
        }

        .fab-secondary svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0
        }

        /* ─ Copy modal ── */
        .copy-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1100;
            background: rgba(10, 12, 22, .7);
            backdrop-filter: blur(6px);
            align-items: center;
            justify-content: center;
            padding: 20px
        }

        .copy-overlay.open {
            display: flex
        }

        .copy-box {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            width: 100%;
            max-width: 480px;
            box-shadow: var(--shadow-lg);
            animation: modal-in .22s cubic-bezier(.2, .8, .3, 1) both;
            overflow: hidden;
        }

        .copy-box-hdr {
            background: linear-gradient(135deg, #1a1d2e, #2d3460);
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .copy-box-hdr svg {
            width: 20px;
            height: 20px;
            color: rgba(255, 255, 255, .8);
            flex-shrink: 0
        }

        .copy-box-hdr h3 {
            font-size: .92rem;
            font-weight: 700;
            color: #fff
        }

        .copy-box-body {
            padding: 22px
        }

        .copy-step {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px
        }

        .copy-step:last-child {
            margin-bottom: 0
        }

        .copy-step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: var(--orange);
            color: #fff;
            font-size: .62rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px
        }

        .copy-step-body {
            flex: 1
        }

        .copy-step-label {
            font-size: .78rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 2px
        }

        .copy-step-desc {
            font-size: .68rem;
            color: var(--text2);
            line-height: 1.55
        }

        /* progress inside copy modal */
        .copy-progress {
            display: none;
            margin-top: 16px;
            flex-direction: column;
            gap: 8px
        }

        .copy-progress.show {
            display: flex
        }

        .copy-prog-label {
            font-size: .7rem;
            color: var(--text2);
            font-family: 'JetBrains Mono', monospace
        }

        .copy-prog-track {
            height: 6px;
            background: var(--border);
            border-radius: 100px;
            overflow: hidden
        }

        .copy-prog-fill {
            height: 100%;
            background: var(--orange);
            border-radius: 100px;
            width: 0%;
            transition: width .3s ease
        }

        .copy-file-list {
            max-height: 140px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 3px;
            margin-top: 4px
        }

        .copy-file-list::-webkit-scrollbar {
            width: 3px
        }

        .copy-file-list::-webkit-scrollbar-thumb {
            background: var(--border2)
        }

        .copy-file-row {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: .65rem;
            font-family: 'JetBrains Mono', monospace;
            padding: 3px 6px;
            border-radius: 4px;
            background: var(--surface2)
        }

        .copy-file-row .cf-icon {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0
        }

        .cf-ok {
            background: var(--sel)
        }

        .cf-skip {
            background: var(--amber)
        }

        .cf-err {
            background: var(--disc)
        }

        .copy-file-name {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: var(--text)
        }

        .copy-file-status {
            color: var(--text3);
            flex-shrink: 0
        }

        .copy-box-footer {
            padding: 14px 22px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 8px;
            justify-content: flex-end
        }

        .btn-copy-start {
            padding: 9px 20px;
            border-radius: var(--r-sm);
            background: var(--orange);
            color: #fff;
            border: none;
            font-size: .8rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .12s
        }

        .btn-copy-start:hover {
            background: #c9661a
        }

        .btn-copy-start:disabled {
            opacity: .5;
            cursor: not-allowed
        }

        .btn-copy-close {
            padding: 9px 16px;
            border-radius: var(--r-sm);
            background: var(--surface2);
            color: var(--text);
            border: 1px solid var(--border);
            font-size: .8rem;
            font-weight: 600;
            cursor: pointer
        }

        .btn-copy-close:hover {
            background: var(--bg)
        }

        /* ─ Toast notification ── */
        .toast {
            position: fixed;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%) translateY(80px);
            z-index: 1200;
            background: var(--accent);
            color: #fff;
            padding: 12px 22px;
            border-radius: 50px;
            font-size: .78rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .3);
            display: flex;
            align-items: center;
            gap: 9px;
            transition: transform .35s cubic-bezier(.2, .8, .3, 1), opacity .35s;
            opacity: 0;
            pointer-events: none;
            white-space: nowrap;
        }

        .toast.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1
        }

        .toast svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0
        }

        .toast.ok {
            background: var(--sel)
        }

        .toast.warn {
            background: var(--orange)
        }

        .toast.err {
            background: var(--disc)
        }

        /* ─ Scan Mode Toggle ── */
        .mode-toggle-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            margin-left: auto
        }

        .mode-toggle-label {
            font-size: .7rem;
            font-weight: 600;
            color: var(--text2);
            white-space: nowrap
        }

        .mode-toggle {
            position: relative;
            display: inline-flex;
            align-items: center;
            background: var(--surface2);
            border: 1.5px solid var(--border2);
            border-radius: 100px;
            padding: 3px;
            cursor: pointer;
            user-select: none;
            transition: border-color .2s;
            gap: 0
        }

        .mode-toggle:hover {
            border-color: var(--orange)
        }

        .mode-btn {
            position: relative;
            z-index: 1;
            padding: 4px 12px;
            font-size: .67rem;
            font-weight: 700;
            border-radius: 100px;
            cursor: pointer;
            border: none;
            background: none;
            font-family: 'Inter', sans-serif;
            transition: color .18s;
            white-space: nowrap;
            letter-spacing: .02em
        }

        .mode-btn.active {
            color: #fff
        }

        .mode-btn:not(.active) {
            color: var(--text3)
        }

        .mode-btn:not(.active):hover {
            color: var(--text2)
        }

        .mode-slider {
            position: absolute;
            top: 3px;
            bottom: 3px;
            border-radius: 100px;
            background: linear-gradient(135deg, var(--disc) 0%, #b52a35 100%);
            transition: left .22s cubic-bezier(.4, 0, .2, 1), width .22s cubic-bezier(.4, 0, .2, 1);
            box-shadow: 0 2px 6px rgba(230, 57, 70, .35);
            z-index: 0
        }

        .mode-slider.fuzzy {
            background: linear-gradient(135deg, var(--orange) 0%, #c9661a 100%);
            box-shadow: 0 2px 6px rgba(232, 119, 34, .35)
        }

        .mode-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 9px;
            border-radius: 100px;
            font-size: .6rem;
            font-weight: 700;
            margin-left: 6px;
            border: 1px solid;
            letter-spacing: .03em;
            vertical-align: middle;
            flex-shrink: 0
        }

        .mode-badge.strict {
            background: var(--disc-bg);
            color: var(--disc);
            border-color: var(--disc-border)
        }

        .mode-badge.fuzzy {
            background: var(--orange-light);
            color: var(--orange);
            border-color: var(--orange-border)
        }

        /* ─ Picker-mode toggle ── */
        .picker-toggle-wrap {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-shrink: 0
        }

        .picker-toggle-label {
            font-size: .7rem;
            color: var(--text2);
            font-weight: 600;
            white-space: nowrap
        }

        .picker-switch {
            position: relative;
            width: 44px;
            height: 22px;
            flex-shrink: 0
        }

        .picker-switch input {
            opacity: 0;
            width: 0;
            height: 0
        }

        .picker-slider {
            position: absolute;
            inset: 0;
            background: var(--orange);
            border-radius: 22px;
            cursor: pointer;
            transition: background .2s
        }

        .picker-slider::before {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            left: 3px;
            top: 3px;
            background: #fff;
            border-radius: 50%;
            transition: transform .2s
        }

        .picker-switch input:checked+.picker-slider {
            background: var(--sel)
        }

        .picker-switch input:checked+.picker-slider::before {
            transform: translateX(22px)
        }

        .picker-mode-label {
            font-size: .7rem;
            font-weight: 700;
            color: var(--orange);
            min-width: 60px;
            transition: color .2s;
            white-space: nowrap
        }

        .picker-mode-label.folder {
            color: var(--orange)
        }

        .picker-mode-label.files {
            color: var(--sel)
        }

        /* 9526 Add this after existing .panel-title styles */
        /* Loading Spinner for Panel Title */
        .panel-title.processing {
            color: var(--orange);
            display: flex;
            align-items: center;
            gap: 8px;
            animation: pulse 1.8s infinite;
        }

        .panel-title.processing::after {
            content: '';
            width: 16px;
            height: 16px;
            border: 2px solid var(--border);
            border-top-color: var(--orange);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            flex-shrink: 0;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* [28-May-2026] ReHirelisted Button Styles with Conditional Transition */
        .rehire-btn {
            background: none;
            border: none;
            font-size: .58rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--text3);
            cursor: pointer;
            padding: 2px 8px;
            border-radius: var(--r-sm);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Default: No transition when zero items */
        .rehire-btn.zero {
            transition: none;
        }

        /* Active: Smooth transition when items > 0 */
        .rehire-btn.has-items {
            transition: all 0.3s ease;
            color: var(--orange);
        }

        .rehire-btn:hover {
            background: var(--orange-light);
            transform: scale(1.02);
        }

        .rehire-btn:active {
            transform: scale(0.98);
        }

        /* Pulse Animation (only when has items) */
        @keyframes rehirePulse {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(232, 119, 34, 0.5);
            }

            50% {
                box-shadow: 0 0 0 8px rgba(232, 119, 34, 0);
            }
        }

        .rehire-btn.has-items {
            animation: rehirePulse 2s infinite;
        }

        .rehire-btn.has-items:hover {
            animation: none;
        }
    </style>
</head>

<body>

    <?php
    // Load blacklist count from JSON (preferred) or txt for sidebar stats
    //$blJsonFile = __DIR__ . '/blacklist.json';
    $blTxtFile  = __DIR__ . '/rehirelist.txt';
    $defaultBlacklist = [];
    /*if (is_readable($blJsonFile)) {
        $blData = json_decode(@file_get_contents($blJsonFile), true);
        if (is_array($blData['entries'] ?? null)) {
            foreach ($blData['entries'] as $e) {
                $n = trim($e['name'] ?? '');
                if ($n !== '') $defaultBlacklist[] = $n;
            }
        }
    }*/
    if (empty($defaultBlacklist) && is_readable($blTxtFile)) {
        foreach (file($blTxtFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            $defaultBlacklist[] = $line;
        }
    }
    ?>

    <!-- ─ Header ─ -->
    <div class="hdr">
        <div class="hdr-left">
            <div class="hdr-logo-wrap">
                <img class="hdr-logo"
                    src="assets/7_hills_logo.png">
            </div>
            <div class="hdr-divider"></div>
            <div class="hdr-appname">
                <div class="hdr-title">ResumeVault Screener</div>
                <div class="hdr-sub">PDF &amp; DOCX &nbsp;·&nbsp; Rehirelist matching &nbsp;·&nbsp; Click filename to preview</div>
            </div>
        </div>
        <div class="hdr-right">
            <span class="hdr-badge-sel" id="hdrBadgeSel">0 Selected</span>
            <span class="hdr-badge-disc" id="hdrBadgeDisc">0 Discarded</span>
            <span class="hdr-pill" style="background:rgba(255,255,255,.2)">
                <?= htmlspecialchars($rv_user) ?> &nbsp;·&nbsp; <?= $rv_role ?>
            </span> <a href="users.php" style="font-size:.6rem;font-family:'JetBrains Mono',monospace;background:rgba(255,255,255,.18);color:#fff;padding:3px 10px;border-radius:100px;border:1px solid rgba(255,255,255,.38);text-decoration:none;font-weight:600">&#9670; Admin</a>
            <a href="#" id="logoutLink" style="font-size:.6rem;font-family:'JetBrains Mono',monospace;background:rgba(230,57,70,.3);color:#fff;padding:3px 10px;border-radius:100px;border:1px solid rgba(252,165,165,.4);text-decoration:none;font-weight:600">Logout</a>
            <span class="hdr-pill"> <!-- Refresh Button -->

                <button id="refreshBtn"
                    style="width:100%; padding:2px 2px; background: transparent; border:0px solid var(--border); 
           border-radius:var(--r-sm); font-weight:600; color:whitesmoke; cursor:pointer; 
           display:flex; align-items:center; justify-content:center; gap:8px; 
           transition:all .2s;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12a9 9 0 0 1-9 9 9 9 0 0 1-9-9 9 9 0 0 1 9-9" />
                        <path d="M16 3L21 8L16 13" />
                        <path d="M8 21L3 16L8 11" />
                    </svg>
                    ReLoad
                </button>

            </span>
        </div>
    </div>

    <!-- ─ Toolbar ─ -->
    <div class="toolbar">
        <!-- hidden inputs — swapped by JS based on picker mode -->
        <input type="file" id="folderPicker" webkitdirectory multiple accept=".pdf,.docx" style="display:none">
        <input type="file" id="filePicker" multiple accept=".pdf,.docx" style="display:none">

        <!-- Picker-mode toggle: Folder | File -->
        <div class="picker-toggle-wrap" title="Toggle between scanning a whole folder or individual files">
            <span class="picker-toggle-label">Pick:</span>
            <label class="picker-switch">
                <input type="checkbox" id="pickerToggle" onchange="onPickerToggle(this)">
                <span class="picker-slider"></span>
            </label>
            <span class="picker-mode-label folder" id="pickerModeLabel">Folder</span>
        </div>

        <button class="btn-browse" id="browseBtn" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
            </svg>
            <span id="browseBtnLabel">Browse Folder</span>
        </button>
        <div class="scan-path" id="scanPath">No folder selected — click Browse Folder</div>
        <div class="progress-wrap" id="progressWrap">
            <div class="progress-label" id="progressLabel">Scanning…</div>
            <div class="progress-bar-track">
                <div class="progress-bar-fill" id="progressFill"></div>
            </div>
        </div>
        <button class="btn-cancel" id="cancelBtn" type="button">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:12px;height:12px">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
            Cancel
        </button>

        <!-- ─ Screening Mode Toggle ─ -->
        <div class="mode-toggle-wrap">
            <span class="mode-toggle-label">Mode:</span>
            <div class="mode-toggle" id="modeToggle" title="Switch screening mode">
                <div class="mode-slider" id="modeSlider"></div>
                <button class="mode-btn active" id="modeStrictBtn" type="button" onclick="setMode('strict')">
                    &#9679; Strict
                </button>
                <button class="mode-btn" id="modeFuzzyBtn" type="button" onclick="setMode('fuzzy')">
                    &#10070; Fuzzy
                </button>
            </div>
            <span class="mode-badge strict" id="modeBadge" title="Strict: exact case-sensitive match only">STRICT</span>
        </div>
    </div>

    <div class="shell">
        <!-- ─ Sidebar ─ -->
        <aside class="sidebar">
            <div class="sidebar-inner">
                <div class="s-section">
                    <div class="s-label">Summary</div>
                    <div class="sum-cards">
                        <div class="sum-card c-tot">
                            <div class="sum-card-val" id="sc-total">0</div>
                            <div class="sum-card-lbl">Total</div>
                        </div>
                        <div class="sum-card c-bl">
                            <div class="sum-card-val" id="sc-bl"><?= count($defaultBlacklist) ?></div>
                            <div class="sum-card-lbl">Rehirelist</div>
                        </div>
                        <div class="sum-card c-sel">
                            <div class="sum-card-val" id="sc-sel">0</div>
                            <div class="sum-card-lbl">Selected</div>
                        </div>
                        <div class="sum-card c-disc">
                            <div class="sum-card-val" id="sc-disc">0</div>
                            <div class="sum-card-lbl">Discarded</div>
                        </div>
                    </div>
                </div>
                <hr class="dv">

                <div class="s-section">
                    <div class="s-label">
                        <button id="rehireBtn" class="rehire-btn" type="button">
                            ReHirelisted Companies
                            <span class="bl-count-badge" id="blCountBadge">0</span>
                        </button>
                    </div>

                    <div class="bl-toolbar">
                        <input class="bl-search-box" id="blSearch" type="text" placeholder="&#128269; Search entries…">
                        <button class="btn-bl-add-new" id="blAddNewBtn" type="button">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="width:11px;height:11px">
                                <line x1="12" y1="5" x2="12" y2="19" />
                                <line x1="5" y1="12" x2="19" y2="12" />
                            </svg>
                            Add
                        </button>
                    </div>

                    <div id="blAddRow" style="display:none;flex-direction:column;gap:4px;margin-bottom:4px">
                        <div style="display:flex;gap:4px">
                            <input id="blNewInput" class="bl-search-box" type="text" placeholder="Company name…" style="flex:1">
                            <button id="blSaveNewBtn" style="padding:5px 10px;border-radius:var(--r-sm);background:var(--sel);color:#fff;border:none;font-size:.72rem;font-weight:700;cursor:pointer">Save</button>
                            <button id="blCancelNewBtn" style="padding:5px 10px;border-radius:var(--r-sm);background:var(--text3);color:#fff;border:none;font-size:.72rem;font-weight:700;cursor:pointer">&#10005;</button>
                        </div>
                    </div>

                    <div class="bl-scroll" id="blList">
                        <?php foreach ($defaultBlacklist as $nm): ?>
                            <div class="bl-entry" data-name="<?= htmlspecialchars($nm, ENT_QUOTES) ?>">
                                <div class="bl-dot"></div>
                                <span class="bl-name" title="<?= htmlspecialchars($nm, ENT_QUOTES) ?>"><?= htmlspecialchars($nm) ?></span>
                                <input class="bl-edit-input" type="text" value="<?= htmlspecialchars($nm, ENT_QUOTES) ?>">
                                <div class="bl-actions">
                                    <button class="bl-btn edit normal-only" title="Edit">&#9998;</button>
                                    <button class="bl-btn save edit-only" title="Save changes">&#10003;</button>
                                    <button class="bl-btn cancel-edit edit-only" title="Cancel">&#10005;</button>
                                    <button class="bl-btn del normal-only" title="Delete">&#128465;</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($defaultBlacklist)): ?>
                            <div class="bl-empty">No entries yet. Click + Add.</div>
                        <?php endif; ?>
                    </div>

                    <div class="bl-status" id="blStatus"></div>
                    <div class="bl-note" style="margin-top:4px">Changes saved to <code>rehirelist.txt</code> immediately.</div>
                </div>
            </div>
        </aside>

        <!-- ─ Panels ─ -->
        <div class="panels">
            <div class="panel">
                <div class="panel-hdr">
                    <div class="panel-hdr-left">
                        <div class="panel-dot panel-dot-sel"></div>
                        <div class="panel-title">EFH — Eligible for Hire</div>
                    </div>
                    <span class="panel-badge panel-badge-sel" id="cnt-sel">0</span>
                </div>
                <div class="panel-search"><input type="text" placeholder="&#128269; Filter by filename…" oninput="filterList('sel',this.value)"></div>
                <div class="file-list" id="list-sel">
                    <div class="empty-state" id="empty-sel">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
                        </svg>
                        <h3>No folder selected</h3>
                        <p>Click Browse Folder to pick a folder of resumes.</p>
                    </div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-hdr">
                    <div class="panel-hdr-left">
                        <div class="panel-dot panel-dot-disc"></div>
                        <div class="panel-title">DNH — Do Not Hire</div>
                    </div>
                    <span class="panel-badge panel-badge-disc" id="cnt-disc">0</span>
                </div>
                <div class="panel-search"><input type="text" placeholder="&#128269; Filter by filename…" oninput="filterList('disc',this.value)"></div>
                <div class="file-list" id="list-disc">
                    <div class="empty-state" id="empty-disc">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                        </svg>
                        <h3>Not scanned yet</h3>
                        <p>Flagged resumes appear here after scanning.</p>
                    </div>
                </div>
            </div>
        </div>
    </div><!-- /.shell -->

    <!-- ─ Preview Modal ─ -->
    <div class="overlay" id="overlay">
        <div class="modal">
            <div class="m-hdr">
                <div class="m-hl">
                    <div class="m-fname" id="mFname">—</div>
                    <div class="m-badges" id="mBadges"></div>
                </div>
                <button class="m-cls" id="mCls" title="Close (Esc)">&#10005;</button>
            </div>
            <div class="m-verdict" id="mVerdict"></div>
            <div class="m-legend" id="mLegend">
                <div class="hl-swatch"></div>
                <strong>Blacklisted matches:</strong>
                <div id="mLegendChips" style="display:flex;gap:4px;flex-wrap:wrap"></div>
            </div>
            <div class="m-toolbar">
                <div class="m-nav" id="mHitNav">
                    <button class="nbtn" id="prevHit">&#8593; Prev</button>
                    <button class="nbtn" id="nextHit">&#8595; Next</button>
                    <span class="hit-info">Hit <b id="hCur">0</b> / <b id="hTot">0</b></span>
                </div>
                <div class="m-srch-wrap">
                    <input id="mSrch" type="text" placeholder="Search in resume…">
                    <span class="s-cnt" id="sCnt"></span>
                </div>
            </div>
            <div class="m-table-wrap" id="mTableWrap" style="display:none">
                <table class="mtbl">
                    <thead>
                        <tr>
                            <th style="width:26%">Company</th>
                            <th style="width:7%;text-align:center">Hits</th>
                            <th style="width:20%">Matched text</th>
                            <th>Context</th>
                        </tr>
                    </thead>
                    <tbody id="mTableBody"></tbody>
                </table>
            </div>
            <div class="m-body" id="mBody">
                <div class="m-loading">
                    <div class="big-spin"></div>Loading…
                </div>
            </div>
        </div>
    </div>

    <!-- ─ Confirm delete ─ -->
    <div class="confirm-overlay" id="confirmOverlay">
        <div class="confirm-box">
            <h3>Delete entry?</h3>
            <p>Remove <strong id="confirmName"></strong> from the rehirelist?<br>This updates <code>rehirelist.txt</code> immediately.</p>
            <div class="confirm-actions">
                <button class="btn-confirm-cancel" id="confirmCancel">Cancel</button>
                <button class="btn-confirm-del" id="confirmOk">Delete</button>
            </div>
        </div>
    </div>

    <!-- ─ Floating Action Buttons ─ -->
    <div class="fab-wrap" id="fabWrap">
        <button class="fab-secondary" id="fabCopy" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            Segregate Files to Folders
        </button>
        <button class="fab-main" id="fabDownload" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            Download Scan Report (CSV)
        </button>
    </div>

    <!-- ─ Copy/Segregate Modal ─ -->
    <div class="copy-overlay" id="copyOverlay">
        <div class="copy-box">
            <div class="copy-box-hdr">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
                    <line x1="12" y1="11" x2="12" y2="17" />
                    <polyline points="9 14 12 17 15 14" />
                </svg>
                <h3>Segregate Resumes into Folders</h3>
            </div>
            <div class="copy-box-body">
                <!-- Mode note — updated by JS based on secure context detection -->
                <div id="fsapi-mode-note" style="font-size:.73rem;font-weight:600;margin-bottom:12px;padding:7px 12px;border-radius:6px;background:var(--surface2);border:1px solid var(--border)">
                    Detecting environment…
                </div>
                <div class="copy-step">
                    <div class="copy-step-num">1</div>
                    <div class="copy-step-body">
                        <div class="copy-step-label">Secure context (HTTPS / localhost)</div>
                        <div class="copy-step-desc">Browser asks you to <strong>pick a destination folder</strong>. Creates <strong>Selected_Resumes</strong> and <strong>Discarded_Resumes</strong> sub-folders and copies files directly. Existing files are skipped.</div>
                    </div>
                </div>
                <div class="copy-step">
                    <div class="copy-step-num">2</div>
                    <div class="copy-step-body">
                        <div class="copy-step-label">HTTP only (e.g. GoDaddy without SSL)</div>
                        <div class="copy-step-desc">Files are bundled into a <strong>ZIP archive</strong> in your browser (no upload to server) with <code>Selected_Resumes/</code> and <code>Discarded_Resumes/</code> folders inside. Download and extract to segregate.</div>
                    </div>
                </div>
                <div class="copy-step">
                    <div class="copy-step-num">3</div>
                    <div class="copy-step-body">
                        <div class="copy-step-label">Done notification</div>
                        <div class="copy-step-desc">A summary toast shows how many files were copied/zipped. The floating button disappears on completion. To enable folder-picker mode on GoDaddy, enable a free SSL certificate.</div>
                    </div>
                </div>

                <!-- Progress section (shown during copy) -->
                <div class="copy-progress" id="copyProgress">
                    <div class="copy-prog-label" id="copyProgLabel">Preparing…</div>
                    <div class="copy-prog-track">
                        <div class="copy-prog-fill" id="copyProgFill"></div>
                    </div>
                    <div class="copy-file-list" id="copyFileList"></div>
                </div>
            </div>
            <div class="copy-box-footer">
                <button class="btn-copy-close" id="btnCopyClose" type="button">Cancel</button>
                <button class="btn-copy-start" id="btnCopyStart" type="button">
                    Pick Destination &amp; Copy
                </button>
            </div>
        </div>
    </div>

    <!-- ─ Toast ─ -->
    <div class="toast" id="toast">
        <svg id="toastIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12" />
        </svg>
        <span id="toastMsg"></span>
    </div>

    <!-- [22-May-2026] ReHirelisted Selected Items Popup -->
    <div class="overlay" id="rehirePopup" style="z-index:950">
        <div class="modal" style="max-width:520px">
            <div class="m-hdr">
                <div class="m-hl">
                    <div class="m-fname" id="rehirePopupTitle">ReHirelisted Companies</div>
                </div>
                <button class="m-cls" id="rehirePopupClose">&#10005;</button>
            </div>
            <div class="m-body" id="rehireListBody" style="padding:20px; font-size:0.8rem; line-height:1.7">
                <!-- Populated by JS -->
            </div>
            <div style="padding:12px 20px; border-top:1px solid var(--border); text-align:right">
                <button class="btn-confirm-cancel" id="rehirePopupCloseBtn">Close</button>
            </div>
        </div>
    </div>
    <script>
        'use strict';
        const AJAX_BL = 'rehirelist_ajax.php';
        const AJAX_SCAN = 'scan_ajax1.php';
        let FILES = {
                sel: [],
                disc: []
            },
            cancelled = false,
            ACTIVE_XHR = null,
            pendingDeleteName = null;
        /* ── Screening Mode ────────────────────────────────────────────────────────── */
        let SCAN_MODE = 'strict'; // default

        function setMode(m) {
            SCAN_MODE = m;
            const strictBtn = document.getElementById('modeStrictBtn');
            const fuzzyBtn = document.getElementById('modeFuzzyBtn');
            const slider = document.getElementById('modeSlider');
            const badge = document.getElementById('modeBadge');
            const toggle = document.getElementById('modeToggle');
            if (m === 'strict') {
                strictBtn.classList.add('active');
                fuzzyBtn.classList.remove('active');
                slider.classList.remove('fuzzy');
                // Animate slider to strict (left side)
                const sw = strictBtn.offsetWidth;
                slider.style.left = '3px';
                slider.style.width = sw + 'px';
                badge.textContent = 'STRICT';
                badge.className = 'mode-badge strict';
                badge.title = 'Strict: exact case-sensitive match only';
            } else {
                fuzzyBtn.classList.add('active');
                strictBtn.classList.remove('active');
                slider.classList.add('fuzzy');
                // Animate slider to fuzzy (right side)
                const sw = fuzzyBtn.offsetWidth;
                slider.style.left = (strictBtn.offsetWidth + 3) + 'px';
                slider.style.width = sw + 'px';
                badge.textContent = 'FUZZY';
                badge.className = 'mode-badge fuzzy';
                badge.title = 'Fuzzy: case-insensitive + suffix variations';
            }
        }

        // Init slider position once DOM is ready
        window.addEventListener('load', () => {
            setMode(SCAN_MODE);
        });


        function esc(s) {
            const d = document.createElement('div');
            d.textContent = s;
            return d.innerHTML;
        }

        function fmtSz(b) {
            if (b < 1024) return b + ' B';
            if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
            return (b / 1048576).toFixed(2) + ' MB';
        }

        /* ── Blacklist status toast ── */



        // [28-May-2026] Modular function to apply Light Amber selection highlight



        /* ── Summary + header badges ── */
        function updateSummary() {
            const tot = FILES.sel.length + FILES.disc.length;
            document.getElementById('sc-total').textContent = tot;
            document.getElementById('sc-sel').textContent = FILES.sel.length;
            document.getElementById('sc-disc').textContent = FILES.disc.length;
            document.getElementById('cnt-sel').textContent = FILES.sel.length;
            document.getElementById('cnt-disc').textContent = FILES.disc.length;
            // Header badges
            const bSel = document.getElementById('hdrBadgeSel');
            const bDisc = document.getElementById('hdrBadgeDisc');
            if (FILES.sel.length > 0) {
                bSel.textContent = FILES.sel.length + ' Selected';
                bSel.style.display = 'inline-flex';
            } else bSel.style.display = 'none';
            if (FILES.disc.length > 0) {
                bDisc.textContent = FILES.disc.length + ' Discarded';
                bDisc.style.display = 'inline-flex';
            } else bDisc.style.display = 'none';
        }

        /* ── Cards ── */
        function buildCard(f, list, idx) {
            const isDisc = list === 'disc';
            const div = document.createElement('div');
            div.className = 'file-card ' + list;
            div.dataset.list = list;
            div.dataset.idx = idx;
            div.onclick = () => openPreview(list, idx);
            const tags = isDisc && f.matched_companies.length ? '<div class="fc-tags">' + f.matched_companies.map(c => `<span class="fc-tag">&#9888; ${esc(c)}</span>`).join('') + '</div>' : '';
            div.innerHTML = `<div class="fc-icon fc-icon-${f.ext}"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>${f.ext.toUpperCase()}</div>
    <div class="fc-body"><div class="fc-name" title="${esc(f.name)}">${esc(f.name)}</div><div class="fc-meta"><span>${fmtSz(f.size)}</span><span>${esc(f.modified)}</span><span>${esc(f.method)}</span></div>${tags}</div>
    <div class="fc-right"><div class="fc-idx">${String(idx+1).padStart(2,'0')}</div><div class="fc-preview">&#128065; Preview</div></div>`;
            return div;
        }

        function appendCard(list, f) {
            const c = document.getElementById('list-' + list);
            const emp = document.getElementById('empty-' + list);
            if (emp) emp.remove();
            const idx = FILES[list].length;
            FILES[list].push(f);
            c.appendChild(buildCard(f, list, idx));
            updateSummary();
        }

        function addSkeleton(name, ext, panelId) {
            const c = document.getElementById(panelId);
            const emp = document.getElementById('empty-' + panelId.replace('list-', ''));
            if (emp) emp.style.display = 'none';
            const div = document.createElement('div');
            div.className = 'file-card scanning';
            div.id = 'skel-' + name.replace(/[^a-z0-9]/gi, '_');
            div.innerHTML = `<div class="fc-icon fc-icon-${ext}"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>${ext.toUpperCase()}</div>
    <div class="fc-body"><div class="fc-name">${esc(name)}</div><div class="fc-scan-label"><div class="fc-spin"></div>Scanning…</div></div>`;
            c.appendChild(div);
            return div.id;
        }

        function removeSkeleton(id) {
            const el = document.getElementById(id);
            if (el) el.remove();
        }

        function filterList(list, q) {
            q = q.toLowerCase();
            document.querySelectorAll('#list-' + list + ' .file-card').forEach(card => {
                card.style.display = card.querySelector('.fc-name').textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }

        function setProgress(done, total) {
            const pct = total ? Math.round(done / total * 100) : 0;
            document.getElementById('progressFill').style.width = pct + '%';
            document.getElementById('progressLabel').textContent = done < total ? `Scanning ${done} / ${total}… (${pct}%)` : `Done — ${done} file${done!==1?'s':''} scanned`;
        }


        /* ── Scan ── */
        document.getElementById('browseBtn').onclick = () => {
            const isFile = document.getElementById('pickerToggle').checked;
            document.getElementById(isFile ? 'filePicker' : 'folderPicker').click();
        };
        /* ── Picker toggle ──────────────────────────────────────────────────────────
           Folder mode (toggle OFF): webkitdirectory — picks all .pdf/.docx in a folder.
           File mode   (toggle ON) : standard multi-file select — pick individual files.
           Both share the same scan pipeline; the only difference is how files arrive.
           ─────────────────────────────────────────────────────────────────────────── */
        function onPickerToggle(cb) {
            const isFile = cb.checked;
            const label = document.getElementById('pickerModeLabel');
            const btn = document.getElementById('browseBtnLabel');
            const path = document.getElementById('scanPath');
            if (isFile) {
                label.textContent = 'File(s)';
                label.className = 'picker-mode-label files';
                btn.textContent = 'Browse File';
                path.textContent = 'No files selected — click Browse File';
            } else {
                label.textContent = 'Folder';
                label.className = 'picker-mode-label folder';
                btn.textContent = 'Browse Folder';
                path.textContent = 'No folder selected — click Browse Folder';
            }
        }

        async function handleFiles(fileList) {
            const valid = Array.from(fileList).filter(f => /\.(pdf|docx)$/i.test(f.name));
            const isFile = document.getElementById('pickerToggle').checked;
            if (!valid.length) {
                alert('No .pdf or .docx files found.');
                document.getElementById('folderPicker').value = '';
                document.getElementById('filePicker').value = '';
                return;
            }
            // ===9526 START SCANNING ANIMATION ===
            const panelTitle = document.querySelector('.panel-hdr .panel-title'); // First panel title
            if (panelTitle) {
                panelTitle.textContent = "Processing Eligible for Hire";
                panelTitle.classList.add('processing');
            }
            cancelled = false;
            FILES = {
                sel: [],
                disc: []
            };
            ORIGINAL_FILES.clear();
            ['sel', 'disc'].forEach(p => {
                const l = document.getElementById('list-' + p);
                l.innerHTML = '';
                const es = document.createElement('div');
                es.className = 'empty-state';
                es.id = 'empty-' + p;
                es.style.display = 'none';
                l.appendChild(es);
            });
            updateSummary();

            // Display path/label in the toolbar
            if (isFile) {
                const names = valid.map(f => f.name).join(', ');
                document.getElementById('scanPath').textContent =
                    valid.length === 1 ? valid[0].name : valid.length + ' files selected';
            } else {
                const folderName = valid[0].webkitRelativePath.split('/')[0];
                document.getElementById('scanPath').textContent =
                    folderName + '  (' + valid.length + ' file' + (valid.length !== 1 ? 's' : '') + ')';
            }

            document.getElementById('progressWrap').style.display = 'flex';
            document.getElementById('cancelBtn').style.display = 'flex';
            document.getElementById('browseBtn').disabled = true;
            hideFAB();
            valid.sort((a, b) => a.name.localeCompare(b.name));
            valid.forEach(f => ORIGINAL_FILES.set(f.name, f));
            // [28-May-2026] Get ReHirelisted companies from sessionStorage
            let rehirelist = [];
            try {
                const storageKey = 'rehirelist_' + '<?= $rv_user ?>';
                rehirelist = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
                console.log('[28-May-2026] ReHirelist loaded from sessionStorage:', rehirelist); // DEBUG LOG
            } catch (e) {
                console.warn('[28-May-2026] Failed to parse rehirelist from sessionStorage', e);
            }

            // Legacy blacklist (kept for compatibility)
            const blacklist = getBlacklist();
            console.log('[28-May-2026] Traditional Blacklist count:', blacklist.length); // DEBUG LOG
            let done = 0;
            setProgress(0, valid.length);
            for (const file of valid) {
                if (cancelled) break;
                const ext = file.name.split('.').pop().toLowerCase();
                const d = new Date(file.lastModified);
                const pad = n => String(n).padStart(2, '0');
                const mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const modified = pad(d.getDate()) + ' ' + mon[d.getMonth()] + ' ' + d.getFullYear() +
                    ', ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
                const skelId = addSkeleton(file.name, ext, 'list-sel');
                const fd = new FormData();
                fd.append('file', file, file.name);
                fd.append('blacklist', JSON.stringify(blacklist));
                fd.append('rehirelist', JSON.stringify(rehirelist)); // [28-May-2026] MAIN SOURCE
                fd.append('mode', SCAN_MODE);
                console.log(`[28-May-2026] Scanning ${file.name} | ReHirelist items: ${rehirelist.length}`); // DEBUG
                let result = null;
                try {
                    result = await new Promise((resolve, reject) => {
                        const xhr = new XMLHttpRequest();
                        ACTIVE_XHR = xhr;
                        xhr.open('POST', AJAX_SCAN);
                        xhr.onload = () => {
                            try {
                                resolve(JSON.parse(xhr.responseText));
                            } catch (e) {
                                reject(new Error('JSON error'));
                            }
                        };
                        xhr.onerror = () => reject(new Error('Network error'));
                        xhr.onabort = () => reject(new Error('cancelled'));
                        xhr.send(fd);
                    });
                } catch (err) {
                    removeSkeleton(skelId);
                    if (err.message === 'cancelled') break;
                    appendCard('sel', {
                        name: file.name,
                        ext,
                        size: file.size,
                        modified,
                        method: 'Error: ' + err.message,
                        matched_companies: [],
                        hit_count: 0,
                        highlighted_html: '',
                        match_summary: [],
                        text_length: 0,
                        verdict: 'select'
                    });
                    done++;
                    setProgress(done, valid.length);
                    continue;
                }
                removeSkeleton(skelId);
                if (!result.ok) {
                    appendCard('sel', {
                        name: file.name,
                        ext,
                        size: file.size,
                        modified,
                        method: 'Error: ' + (result.error || 'unknown'),
                        matched_companies: [],
                        hit_count: 0,
                        highlighted_html: '',
                        match_summary: [],
                        text_length: 0,
                        verdict: 'select'
                    });
                } else {
                    appendCard(result.verdict === 'discard' ? 'disc' : 'sel', {
                        name: file.name,
                        ext: result.ext,
                        size: file.size,
                        modified,
                        method: result.method,
                        mode: result.mode || SCAN_MODE,
                        text_length: result.text_length,
                        verdict: result.verdict,
                        matched_companies: result.matched_companies,
                        hit_count: result.hit_count,
                        highlighted_html: result.highlighted_html,
                        match_summary: result.match_summary
                    });
                }
                done++;
                setProgress(done, valid.length);
            }
            document.getElementById('cancelBtn').style.display = 'none';
            document.getElementById('browseBtn').disabled = false;
            document.getElementById('folderPicker').value = '';
            document.getElementById('filePicker').value = '';
            ACTIVE_XHR = null;
            // === RESTORE ORIGINAL TITLE AFTER SCAN ===
            // const panelTitle = document.querySelector('.panel-hdr .panel-title');
            if (panelTitle) {
                panelTitle.textContent = "EFH — Eligible for Hire";
                panelTitle.classList.remove('processing');
            }
            if (!cancelled && (FILES.sel.length + FILES.disc.length) > 0) showFAB();
            ['sel', 'disc'].forEach(p => {
                if (!document.querySelectorAll('#list-' + p + ' .file-card').length) {
                    const es = document.getElementById('empty-' + p);
                    if (es) {
                        es.style.display = '';
                        es.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">' +
                            (p === 'sel' ?
                                '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>' :
                                '<circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>') +
                            '</svg><h3>' + (p === 'sel' ? 'All flagged' : 'All clean') + '</h3>' +
                            '<p>' + (p === 'sel' ? 'All files matched blacklisted companies.' : 'No blacklisted companies found.') + '</p>';
                    }
                }
            });
        }

        document.getElementById('folderPicker').onchange = async function() {
            await handleFiles(this.files);
        };
        document.getElementById('filePicker').onchange = async function() {
            await handleFiles(this.files);
        };
        document.getElementById('cancelBtn').onclick = () => {
            cancelled = true;
            if (ACTIVE_XHR) ACTIVE_XHR.abort();
            document.getElementById('cancelBtn').style.display = 'none';
            document.getElementById('browseBtn').disabled = false;
        };

        /* ── Modal ── */
        let hitMarks = [],
            hitIdx = -1,
            srchMarks = [],
            srchIdx = -1;

        function openPreview(list, idx) {
            const f = FILES[list][idx],
                isDisc = list === 'disc';
            hitMarks = [];
            hitIdx = -1;
            srchMarks = [];
            srchIdx = -1;
            document.getElementById('mSrch').value = '';
            document.getElementById('sCnt').textContent = '';
            document.getElementById('mFname').textContent = f.name;
            document.getElementById('mBadges').innerHTML = `<span class="m-badge ext-${f.ext}">${f.ext.toUpperCase()}</span><span class="m-badge">${fmtSz(f.size)}</span><span class="m-badge">${esc(f.modified)}</span><span class="m-badge amber">${esc(f.method)}</span><span class="m-badge ${isDisc?'v-disc':'v-sel'}">${isDisc?'&#9888; DISCARD':'&#10003; SELECT'}</span>`;
            const vEl = document.getElementById('mVerdict');
            vEl.className = 'm-verdict ' + (isDisc ? 'disc' : 'sel');
            vEl.innerHTML = isDisc ? `&#9888; DISCARD — Blacklisted company found<span class="m-verdict-sub"> · ${esc(f.matched_companies.join(', '))} · ${f.hit_count} hit${f.hit_count!==1?'s':''}</span>` : '&#10003; SELECT — No blacklisted companies found';
            const leg = document.getElementById('mLegend');
            if (isDisc && f.matched_companies.length) {
                document.getElementById('mLegendChips').innerHTML = f.matched_companies.map(c => `<span class="lchip">${esc(c)}</span>`).join('');
                leg.classList.add('show');
            } else leg.classList.remove('show');
            document.getElementById('mHitNav').style.display = isDisc ? 'flex' : 'none';
            const tw = document.getElementById('mTableWrap');
            if (isDisc && f.match_summary && f.match_summary.some(m => m.count > 0)) {
                document.getElementById('mTableBody').innerHTML = f.match_summary.filter(ms => ms.count > 0).map(ms => `<tr><td><div class="co-name">${esc(ms.name)}</div></td><td style="text-align:center"><span class="co-hits">${ms.count}</span></td><td><div class="co-match">"${esc(ms.name)}"</div></td><td>${ms.occurrences.slice(0,2).map(o=>`<div class="co-ctx">…${esc(o)}…</div>`).join('')}</td></tr>`).join('');
                tw.style.display = 'block';
            } else tw.style.display = 'none';
            const body = document.getElementById('mBody');
            body.innerHTML = '<div class="m-loading"><div class="big-spin"></div>Rendering…</div>';
            setTimeout(() => {
                if (!f.text_length) {
                    body.innerHTML = '<div style="color:var(--text3);font-size:.75rem;padding:10px">No text extracted.</div>';
                    return;
                }
                body.innerHTML = isDisc && f.highlighted_html ? '<div>' + f.highlighted_html + '</div>' : '<div style="white-space:pre-wrap">' + f.highlighted_html + '</div>';
                hitMarks = Array.from(body.querySelectorAll('mark.bl-hit'));
                document.getElementById('hTot').textContent = hitMarks.length;
                document.getElementById('hCur').textContent = hitMarks.length ? 1 : 0;
                hitIdx = hitMarks.length ? 0 : -1;
                updateHitNav();
                if (hitMarks.length) scrollToHit(0);
            }, 55);
            document.getElementById('overlay').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('overlay').classList.remove('open');
            document.body.style.overflow = '';
        }

        function scrollToHit(i) {
            hitMarks.forEach(m => m.classList.remove('active-hit'));
            hitMarks[i].classList.add('active-hit');
            hitMarks[i].scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            hitIdx = i;
            updateHitNav();
        }

        function updateHitNav() {
            document.getElementById('hCur').textContent = hitMarks.length ? hitIdx + 1 : 0;
            document.getElementById('prevHit').disabled = hitIdx <= 0;
            document.getElementById('nextHit').disabled = hitIdx >= hitMarks.length - 1;
        }
        document.getElementById('prevHit').onclick = () => {
            if (hitIdx > 0) scrollToHit(hitIdx - 1);
        };
        document.getElementById('nextHit').onclick = () => {
            if (hitIdx < hitMarks.length - 1) scrollToHit(hitIdx + 1);
        };
        let srchTO;
        document.getElementById('mSrch').addEventListener('input', function() {
            clearTimeout(srchTO);
            srchTO = setTimeout(() => doSearch(this.value.trim()), 220);
        });
        document.getElementById('mSrch').addEventListener('keydown', function(e) {
            if (e.key !== 'Enter' || !srchMarks.length) return;
            srchMarks[srchIdx].classList.remove('active-sh');
            srchIdx = e.shiftKey ? (srchIdx - 1 + srchMarks.length) % srchMarks.length : (srchIdx + 1) % srchMarks.length;
            srchMarks[srchIdx].classList.add('active-sh');
            srchMarks[srchIdx].scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            document.getElementById('sCnt').textContent = `${srchIdx+1} / ${srchMarks.length}`;
        });

        function doSearch(q) {
            const body = document.getElementById('mBody');
            body.querySelectorAll('mark.sh').forEach(m => m.parentNode.replaceChild(document.createTextNode(m.textContent), m));
            body.normalize();
            srchMarks = [];
            srchIdx = -1;
            document.getElementById('sCnt').textContent = '';
            if (!q || q.length < 2) return;
            const rx = new RegExp(q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'gi');
            const walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT, {
                acceptNode: n => n.parentElement.tagName === 'MARK' ? NodeFilter.FILTER_SKIP : NodeFilter.FILTER_ACCEPT
            });
            const nodes = [];
            let nd;
            while ((nd = walker.nextNode())) {
                rx.lastIndex = 0;
                if (rx.test(nd.nodeValue)) nodes.push(nd);
            }
            nodes.forEach(node => {
                const txt = node.nodeValue,
                    frag = document.createDocumentFragment();
                let last = 0;
                rx.lastIndex = 0;
                let m;
                while ((m = rx.exec(txt)) !== null) {
                    if (m.index > last) frag.appendChild(document.createTextNode(txt.slice(last, m.index)));
                    const mk = document.createElement('mark');
                    mk.className = 'sh';
                    mk.textContent = m[0];
                    frag.appendChild(mk);
                    srchMarks.push(mk);
                    last = m.index + m[0].length;
                }
                if (last < txt.length) frag.appendChild(document.createTextNode(txt.slice(last)));
                node.parentNode.replaceChild(frag, node);
            });
            if (!srchMarks.length) {
                document.getElementById('sCnt').textContent = 'No results';
                return;
            }
            srchIdx = 0;
            srchMarks[0].classList.add('active-sh');
            srchMarks[0].scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            document.getElementById('sCnt').textContent = `1 / ${srchMarks.length}`;
        }
        document.getElementById('mCls').onclick = closeModal;
        document.getElementById('overlay').onclick = e => {
            if (e.target === e.currentTarget) closeModal();
        };
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeModal();
                document.getElementById('confirmOverlay').classList.remove('open');
            }
        });

        /* ══════════════════════════════════════════════════════════════════════
           TOAST
        ══════════════════════════════════════════════════════════════════════ */
        let toastTO;

        function showToast(msg, type = 'ok', duration = 4200) {
            const el = document.getElementById('toast');
            const icon = document.getElementById('toastIcon');
            document.getElementById('toastMsg').textContent = msg;
            el.className = 'toast ' + type + ' show';
            const paths = {
                ok: '<polyline points="20 6 9 17 4 12"/>',
                warn: '<line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
                err: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>'
            };
            icon.innerHTML = paths[type] || paths.ok;
            clearTimeout(toastTO);
            toastTO = setTimeout(() => el.classList.remove('show'), duration);
        }

        /* ══════════════════════════════════════════════════════════════════════
           FLOATING BUTTON
        ══════════════════════════════════════════════════════════════════════ */
        function showFAB() {
            document.getElementById('fabWrap').classList.add('visible');
        }

        function hideFAB() {
            document.getElementById('fabWrap').classList.remove('visible');
        }

        /* ══════════════════════════════════════════════════════════════════════
           CSV DOWNLOAD
        ══════════════════════════════════════════════════════════════════════ */
        function downloadCSV() {
            const rows = [
                ['Filename', 'Extension', 'Size (bytes)', 'Modified', 'Verdict', 'Matched Companies', 'Extraction Method']
            ];
            FILES.sel.forEach(f => rows.push([f.name, f.ext, f.size, f.modified, 'SELECTED', '', f.method]));
            FILES.disc.forEach(f => rows.push([f.name, f.ext, f.size, f.modified, 'DISCARDED', f.matched_companies.join(' | '), f.method]));
            const csv = rows.map(r => r.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(',')).join('\r\n');
            const blob = new Blob([csv], {
                type: 'text/csv;charset=utf-8;'
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            const ts = new Date().toISOString().slice(0, 16).replace('T', '_').replace(':', '-');
            a.href = url;
            a.download = 'resumevault_scan_' + ts + '.csv';
            a.click();
            URL.revokeObjectURL(url);
            showToast('CSV report downloaded (' + rows.length - 1 + ' files)', 'ok');
        }
        document.getElementById('fabDownload').onclick = downloadCSV;

        /* ══════════════════════════════════════════════════════════════════════
           FILE SYSTEM ACCESS API — Segregate files into folders
        ══════════════════════════════════════════════════════════════════════ */
        // Map of filename → original File object (populated during scan)
        const ORIGINAL_FILES = new Map(); // built during folder picker change

        // Open copy modal
        document.getElementById('fabCopy').onclick = () => {
            if (!FILES.sel.length && !FILES.disc.length) {
                showToast('No files scanned yet.', 'warn');
                return;
            }
            if (!('showDirectoryPicker' in window)) {
                showToast('File System Access API not supported in this browser. Use Chrome or Edge.', 'err', 6000);
                return;
            }
            // Reset modal state
            document.getElementById('copyProgress').classList.remove('show');
            document.getElementById('copyFileList').innerHTML = '';
            document.getElementById('copyProgFill').style.width = '0%';
            document.getElementById('copyProgLabel').textContent = 'Preparing…';
            document.getElementById('btnCopyStart').disabled = false;
            document.getElementById('btnCopyStart').textContent = 'Pick Destination & Copy';
            document.getElementById('copyOverlay').classList.add('open');
        };
        document.getElementById('btnCopyClose').onclick = () => {
            document.getElementById('copyOverlay').classList.remove('open');
        };
        document.getElementById('copyOverlay').onclick = e => {
            if (e.target === e.currentTarget) document.getElementById('copyOverlay').classList.remove('open');
        };

        document.getElementById('btnCopyStart').onclick = async () => {
            const btn = document.getElementById('btnCopyStart');
            btn.disabled = true;
            btn.textContent = 'Waiting for permission…';

            // ── Step 1: Ask user to pick destination folder ────────────────────
            let destRoot;
            try {
                destRoot = await window.showDirectoryPicker({
                    id: 'resumevault-dest',
                    mode: 'readwrite',
                    startIn: 'documents'
                });
            } catch (e) {
                if (e.name === 'AbortError') {
                    btn.disabled = false;
                    btn.textContent = 'Pick Destination & Copy';
                    return;
                }
                showToast('Permission denied: ' + e.message, 'err');
                btn.disabled = false;
                btn.textContent = 'Pick Destination & Copy';
                return;
            }

            // ── Step 2: Create sub-folders ────────────────────────────────────
            let selFolder, discFolder;
            try {
                selFolder = await destRoot.getDirectoryHandle('Selected_Resumes', {
                    create: true
                });
                discFolder = await destRoot.getDirectoryHandle('Discarded_Resumes', {
                    create: true
                });
            } catch (e) {
                showToast('Could not create sub-folders: ' + e.message, 'err');
                return;
            }

            // ── Step 3: Copy files ────────────────────────────────────────────
            const progress = document.getElementById('copyProgress');
            const progLabel = document.getElementById('copyProgLabel');
            const progFill = document.getElementById('copyProgFill');
            const fileList = document.getElementById('copyFileList');
            progress.classList.add('show');
            btn.textContent = 'Copying…';

            const allJobs = [
                ...FILES.sel.map(f => ({
                    f,
                    folder: selFolder,
                    verdict: 'sel'
                })),
                ...FILES.disc.map(f => ({
                    f,
                    folder: discFolder,
                    verdict: 'disc'
                }))
            ];
            const total = allJobs.length;
            let done = 0,
                copied = 0,
                skipped = 0,
                errors = 0;

            for (const {
                    f,
                    folder,
                    verdict
                }
                of allJobs) {
                progLabel.textContent = `Copying ${done+1} / ${total} — ${f.name}`;
                progFill.style.width = Math.round(done / total * 100) + '%';

                const origFile = ORIGINAL_FILES.get(f.name);
                let status = 'ok',
                    statusLabel = 'Copied',
                    dotClass = 'cf-ok';

                if (!origFile) {
                    status = 'err';
                    statusLabel = 'Source missing';
                    dotClass = 'cf-err';
                    errors++;
                } else {
                    try {
                        // Check if already exists
                        let existingHandle = null;
                        try {
                            existingHandle = await folder.getFileHandle(f.name, {
                                create: false
                            });
                        } catch (_) {}

                        if (existingHandle) {
                            // File already exists — skip
                            status = 'skip';
                            statusLabel = 'Skipped (exists)';
                            dotClass = 'cf-skip';
                            skipped++;
                        } else {
                            // Write the file
                            const writable = await folder.getFileHandle(f.name, {
                                create: true
                            }).then(h => h.createWritable());
                            const buf = await origFile.arrayBuffer();
                            await writable.write(buf);
                            await writable.close();
                            copied++;
                        }
                    } catch (e) {
                        status = 'err';
                        statusLabel = 'Error: ' + e.message.slice(0, 40);
                        dotClass = 'cf-err';
                        errors++;
                    }
                }

                done++;
                progFill.style.width = Math.round(done / total * 100) + '%';

                // Add row to file list
                const row = document.createElement('div');
                row.className = 'copy-file-row';
                row.innerHTML = `
      <div class="cf-icon ${dotClass}"></div>
      <span class="copy-file-name" title="${esc(f.name)}">${esc(f.name)}</span>
      <span class="copy-file-status">${statusLabel}</span>`;
                fileList.appendChild(row);
                fileList.scrollTop = fileList.scrollHeight;
            }

            // ── Step 4: Done ──────────────────────────────────────────────────
            progLabel.textContent = `Complete — ${copied} copied, ${skipped} skipped, ${errors} errors`;
            progFill.style.width = '100%';
            btn.textContent = 'Done ✓';

            const toastType = errors > 0 ? 'warn' : 'ok';
            const msg = `Segregation done: ${copied} copied, ${skipped} skipped${errors>0?', '+errors+' errors':''}`;
            showToast(msg, toastType, 6000);

            // Hide FAB after successful completion (no errors)
            if (errors === 0) setTimeout(() => hideFAB(), 2500);

            // Change close button to "Close"
            document.getElementById('btnCopyClose').textContent = 'Close';
        };

        /* Hook into scan completion to show FAB */
        // We patch the end of the folderPicker onchange by overriding the updateSummary
        // The FAB appears after scan finishes — we detect this in the scan loop end below.

        // [22-May-2026] Open ReHirelisted Selected Popup
        document.addEventListener('DOMContentLoaded', function() {

            const blList = document.getElementById('blList');
            const blSearch = document.getElementById('blSearch');
            const blStatus = document.getElementById('blStatus');
            const currentUser = '<?= htmlspecialchars($rv_user) ?>';

            // [22-May-2026] Session Storage for selected ReHirelisted items
            // Load selected from sessionStorage
            function loadSelected() {
                try {
                    const saved = sessionStorage.getItem('rehirelist_' + currentUser);
                    return saved ? JSON.parse(saved) : [];
                } catch (e) {
                    return [];
                }
            }

            function saveSelected(selected) {
                sessionStorage.setItem('rehirelist_' + currentUser, JSON.stringify(selected));
            }

            function showBlStatus(msg, isError = false) {
                blStatus.textContent = msg;
                blStatus.className = 'bl-status ' + (isError ? 'err' : 'ok');
                blStatus.style.display = 'block';
                setTimeout(() => {
                    blStatus.style.display = 'none';
                }, 2800);
            }


            // [28-May-2026] Modular function to apply Light Amber selection highlight
            // ─────────────────────────────────────────────────────────────
            // Apply Light Amber highlight to selected items
            // ─────────────────────────────────────────────────────────────
            function applyRehireHighlights() {
                const selected = loadSelected();

                document.querySelectorAll('#blList .bl-entry').forEach(entry => {
                    const name = entry.dataset.name;
                    if (selected.includes(name)) {
                        entry.classList.add('selected');
                    } else {
                        entry.classList.remove('selected');
                    }
                });

                updateRehireBadgeAndStyle();
            }

            // ─────────────────────────────────────────────────────────────
            // Update badge count and button style
            // ─────────────────────────────────────────────────────────────
            function updateRehireBadgeAndStyle() {
                const selected = loadSelected();
                const count = selected.length;

                const badge = document.getElementById('blCountBadge');
                if (badge) badge.textContent = count;

                const btn = document.getElementById('rehireBtn');
                if (btn) {
                    if (count > 0) {
                        btn.classList.remove('zero');
                        btn.classList.add('has-items');
                    } else {
                        btn.classList.remove('has-items');
                        btn.classList.add('zero');
                    }
                }
            }


            // ─────────────────────────────────────────────────────────────
            // Show ReHirelisted Popup
            // ─────────────────────────────────────────────────────────────
            function showReHirePopup() {
                const selected = loadSelected();
                const body = document.getElementById('rehireListBody');
                body.innerHTML = '';

                if (selected.length === 0) {
                    body.innerHTML = '<p style="color:var(--text3);text-align:center;padding:30px">No companies selected yet.<br>Click on entries to select.</p>';
                } else {
                    let html = '<ul style="list-style:none;padding:0;margin:0">';
                    selected.forEach(name => {
                        html += `<li style="padding:8px 10px;background:var(--surface2);margin-bottom:6px;border-radius:6px">✅ ${esc(name)}</li>`;
                    });
                    html += '</ul>';
                    body.innerHTML = html;
                }

                document.getElementById('rehirePopup').classList.add('open');
            }

            // [22-May-2026] Button Click → Show Popup
            // ─────────────────────────────────────────────────────────────
            // Utility: Escape HTML
            // ─────────────────────────────────────────────────────────────
            function esc(s) {
                const div = document.createElement('div');
                div.textContent = s;
                return div.innerHTML;
            }

            // ─────────────────────────────────────────────────────────────
            // Event Listeners
            // ─────────────────────────────────────────────────────────────

            // ReHire Button Click
            const rehireBtn = document.getElementById('rehireBtn');
            if (rehireBtn) {
                rehireBtn.addEventListener('click', showReHirePopup);
            }



            // Call this after every selection change and on load
            // [28-May-2026] Load Blacklist (Converted from $.post)
            function loadBlacklist(filter = '') {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'rehirelist_ajax.php'); // Note: Use correct endpoint
                xhr.setRequestHeader('Content-Type', 'application/json');

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const res = JSON.parse(xhr.responseText);
                            if (res.ok) {
                                renderBLList(res.entries, filter);
                                updateRehireBadgeAndStyle();
                            }
                        } catch (e) {
                            console.error('JSON parse error in loadBlacklist');
                        }
                    }
                };

                xhr.send(JSON.stringify({
                    action: 'list'
                }));
            }

            // Update on selection toggle
            // Initial Load
            window.addEventListener('load', function() {
                loadBlacklist();
                updateRehireBadgeAndStyle();
            });
            // Close Popup
            // Close Popup
            const popupClose = document.getElementById('rehirePopupClose');
            const popupCloseBtn = document.getElementById('rehirePopupCloseBtn');
            const rehirePopup = document.getElementById('rehirePopup');

            if (popupClose) popupClose.addEventListener('click', () => rehirePopup.classList.remove('open'));
            if (popupCloseBtn) popupCloseBtn.addEventListener('click', () => rehirePopup.classList.remove('open'));

            if (rehirePopup) {
                rehirePopup.addEventListener('click', function(e) {
                    if (e.target === rehirePopup) rehirePopup.classList.remove('open');
                });
            }
            // [22-May-2026] Toggle selection on click (except action buttons)
            // Toggle Selection
            blList.addEventListener('click', function(e) {
                const entry = e.target.closest('.bl-entry');
                if (!entry || e.target.closest('.bl-actions')) return;

                const name = entry.dataset.name;
                let selected = loadSelected();

                if (selected.includes(name)) {
                    selected = selected.filter(n => n !== name);
                    entry.classList.remove('selected');
                } else {
                    selected.push(name);
                    entry.classList.add('selected');
                }

                saveSelected(selected);
                applyRehireHighlights();
            });

            /* ── AJAX helper ── */
            async function blCall(body) {
                const r = await fetch(AJAX_BL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(body)
                });
                return r.json();
            }

            /*── Render blacklist ── */
            function renderBLList(entries, filterQ = '') {
                const list = document.getElementById('blList');
                list.innerHTML = '';
                const q = filterQ.toLowerCase();
                const visible = entries.filter(n => !q || n.toLowerCase().includes(q));
                //document.getElementById('blCountBadge').textContent = entries.length;// 30526 removed 
                document.getElementById('sc-bl').textContent = entries.length;
                if (!visible.length) {
                    list.innerHTML = '<div class="bl-empty">' + (entries.length ? 'No matches.' : 'No entries yet. Click + Add.') + '</div>';
                    return;
                }
                visible.forEach(name => {
                    const div = document.createElement('div');
                    div.className = 'bl-entry';
                    div.dataset.name = name;
                    div.innerHTML = `<div class="bl-dot"></div>
      <span class="bl-name" title="${esc(name)}">${esc(name)}</span>
      <input class="bl-edit-input" type="text" value="${esc(name)}">
      <div class="bl-actions">
        <button class="bl-btn edit normal-only" title="Edit">&#9998;</button>
        <button class="bl-btn save edit-only" title="Save">&#10003;</button>
        <button class="bl-btn cancel-edit edit-only" title="Cancel">&#10005;</button>
        <button class="bl-btn del normal-only" title="Delete">&#128465;</button>
      </div>`;
                    list.appendChild(div);
                });
                // [28-May-2026] Apply highlights after render
                applyRehireHighlights();
            }
            /* ── Blacklist events ── */
            document.getElementById('blList').addEventListener('click', async e => {
                const entry = e.target.closest('.bl-entry');
                if (!entry) return;
                const name = entry.dataset.name;
                if (e.target.closest('.bl-btn.edit')) {
                    entry.classList.add('editing');
                    entry.querySelector('.bl-edit-input').focus();
                    return;
                }
                if (e.target.closest('.bl-btn.cancel-edit')) {
                    entry.classList.remove('editing');
                    entry.querySelector('.bl-edit-input').value = name;
                    return;
                }
                if (e.target.closest('.bl-btn.save')) {
                    const newName = entry.querySelector('.bl-edit-input').value.trim();
                    if (!newName) {
                        showBlStatus('Name cannot be empty.', true);
                        return;
                    }
                    if (newName === name) {
                        entry.classList.remove('editing');
                        return;
                    }
                    const res = await blCall({
                        action: 'edit',
                        old_name: name,
                        new_name: newName
                    });
                    if (res.ok) {

                        // 2626 If old name was selected, replace with new name
                        let selected = loadSelected();
                        // If old name was selected, replace with new name
                        const index = selected.indexOf(oldName);
                        if (index !== -1) {
                            selected[index] = newName;
                            saveSelected(selected);
                        }
                        renderBLList(res.entries, document.getElementById('blSearch').value);
                        showBlStatus('Updated: ' + newName);
                        applyRehireHighlights(); // [28-May-2026] Re-apply highlights after CRUD
                    } else showBlStatus(res.error || 'Error', true);
                    return;
                }
                if (e.target.closest('.bl-btn.del')) {
                    pendingDeleteName = name;
                    document.getElementById('confirmName').textContent = '"' + name + '"';
                    document.getElementById('confirmOverlay').classList.add('open');
                }
            }); //Blacklist Events

            document.getElementById('blList').addEventListener('keydown', e => {
                if (e.key !== 'Enter') return;
                const btn = e.target.closest('.bl-entry')?.querySelector('.bl-btn.save');
                if (btn) btn.click();
            });

            document.getElementById('confirmOk').onclick = async () => {
                if (!pendingDeleteName) return;
                const res = await blCall({
                    action: 'delete',
                    name: pendingDeleteName
                });
                document.getElementById('confirmOverlay').classList.remove('open');
                if (res.ok) {
                    //2626
                    let selected = loadSelected();
                    selected = selected.filter(n => n !== name); // Remove from sessionStorage
                    saveSelected(selected); //2626
                    renderBLList(res.entries, document.getElementById('blSearch').value);
                    showBlStatus('Deleted: ' + pendingDeleteName);
                } else showBlStatus(res.error || 'Error', true);
                pendingDeleteName = null;
            };
            document.getElementById('confirmCancel').onclick = () => {
                document.getElementById('confirmOverlay').classList.remove('open');
                pendingDeleteName = null;
            };

            document.getElementById('blSearch').addEventListener('input', function() {
                blCall({
                    action: 'list'
                }).then(r => {
                    if (r.ok) renderBLList(r.entries, this.value);
                });
            });

            const blAddRow = document.getElementById('blAddRow');
            document.getElementById('blAddNewBtn').onclick = () => {
                blAddRow.style.display = 'flex';
                document.getElementById('blNewInput').focus();
            };
            document.getElementById('blCancelNewBtn').onclick = () => {
                blAddRow.style.display = 'none';
                document.getElementById('blNewInput').value = '';
            };
            document.getElementById('blSaveNewBtn').onclick = async () => {
                const v = document.getElementById('blNewInput').value.trim();
                if (!v) {
                    showBlStatus('Name cannot be empty.', true);
                    return;
                }
                const res = await blCall({
                    action: 'add',
                    name: v
                });
                if (res.ok) {
                    renderBLList(res.entries, document.getElementById('blSearch').value);
                    showBlStatus('Added: ' + v);
                    document.getElementById('blNewInput').value = '';
                    blAddRow.style.display = 'none';
                } else showBlStatus(res.error || 'Error', true);
            };
            document.getElementById('blNewInput').addEventListener('keydown', e => {
                if (e.key === 'Enter') document.getElementById('blSaveNewBtn').click();
                if (e.key === 'Escape') document.getElementById('blCancelNewBtn').click();
            });

            function getBlacklist() {
                return Array.from(document.querySelectorAll('#blList .bl-name')).map(el => el.textContent.trim()).filter(Boolean);
            }

            // ─────────────────────────────────────────────────────────────
            // Modular function to apply Light Amber selection highlight
            // ─────────────────────────────────────────────────────────────
            function applyRehireHighlights() {
                const currentUser = '<?= htmlspecialchars($rv_user) ?>';
                let selected = [];

                try {
                    selected = JSON.parse(sessionStorage.getItem('rehirelist_' + currentUser) || '[]');
                } catch (e) {
                    console.warn('[28-May-2026] Failed to parse rehirelist');
                }

                // Apply highlight to all visible entries
                const entries = document.querySelectorAll('#blList .bl-entry');
                entries.forEach(entry => {
                    const name = entry.dataset.name;
                    if (selected.includes(name)) {
                        entry.classList.add('selected');
                    } else {
                        entry.classList.remove('selected');
                    }
                });

                updateRehireBadgeAndStyle();

                // [28-May-2026] Restore highlights after render (fixes page refresh)
                // Small delay ensures DOM is fully updated
                setTimeout(applyRehireHighlights, 50);
            }
            // Keyboard support

            // ─────────────────────────────────────────────────────────────
            // Keyboard support for inline editing
            // ─────────────────────────────────────────────────────────────
            if (blList) {
                blList.addEventListener('keydown', function(e) {
                    if (e.key !== 'Enter' && e.key !== 'Escape') return;

                    const editInput = e.target;
                    if (!editInput || !editInput.classList.contains('bl-edit-input')) return;

                    const entry = editInput.closest('.bl-entry');
                    if (!entry) return;

                    if (e.key === 'Enter') {
                        const saveBtn = entry.querySelector('.bl-btn.save');
                        if (saveBtn) saveBtn.click();
                    } else if (e.key === 'Escape') {
                        const cancelBtn = entry.querySelector('.bl-btn.cancel-edit');
                        if (cancelBtn) cancelBtn.click();
                    }
                });
            }
            document.getElementById('logoutLink').addEventListener('click', function(e) {
                e.preventDefault();

                const currentUser = '<?= htmlspecialchars($rv_user) ?>';
                const rehirelist = JSON.parse(sessionStorage.getItem('rehirelist_' + currentUser) || '[]');

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'login.php?logout=1';

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'rehirelist';
                input.value = JSON.stringify(rehirelist);
                form.appendChild(input);

                document.body.appendChild(form);
                form.submit();
            });

        }); //$(function ())

        // [28-May-2026] Auto-save ReHirelist before logout
        /*  document.querySelector('a[href*="logout"]').addEventListener('click', function(e) {
              const currentUser = '<?= $rv_user ?>';
              const rehirelist = JSON.parse(sessionStorage.getItem('rehirelist_' + currentUser) || '[]');

              // Send to server before redirect
              fetch('login.php?logout=1', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json'
                  },
                  body: JSON.stringify({
                      rehirelist: rehirelist
                  })
              });
          });*/
    </script>

</body>

</html>