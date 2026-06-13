<?php
session_start();
if (!isset($_SESSION['rv_user'])) {
    header('Location: login.php');
    exit;
}
$rv_user = $_SESSION['rv_user'];
$rv_role = $_SESSION['rv_role'] ?? 'user';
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
    <style>
        /* ==================== RESET & BASE ==================== */
        *, *::before, *::after { box-sizing: border-box; margin:0; padding:0; }
        html, body { height: 100%; font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); }

        :root {
            --bg: #f4f6fa; --surface: #fff; --surface2: #f8f9fc;
            --border: #e4e8f0; --border2: #d0d5e0;
            --text: #1a1d2e; --text2: #5a6072; --text3: #9098b5;
            --orange: #e87722; --sel: #16a06e; --disc: #e63946;
            --r: 10px; --r-sm: 6px;
        }

        /* ==================== RESPONSIVE 3-COLUMN LAYOUT ==================== */
        .app-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }

        .main-content {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            flex-shrink: 0;
            overflow-y: auto;
            transition: width 0.3s;
        }

        /* Panels Container */
        .panels-container {
            flex: 1;
            display: flex;
            overflow: hidden;
            gap: 1px;
            background: var(--border);
        }

        .panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--surface);
            overflow: hidden;
            min-width: 0;
        }

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            .sidebar { width: 260px; }
        }
        @media (max-width: 768px) {
            .main-content { flex-direction: column; }
            .sidebar { width: 100%; height: auto; max-height: 40vh; border-right: none; border-bottom: 1px solid var(--border); }
            .panels-container { flex-direction: column; }
        }

        /* ==================== HEADER ==================== */
        .hdr {
            background: linear-gradient(135deg, #87CEEB 0%, #48CAE4 50%, #e87722 100%);
            padding: 0 20px;
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            box-shadow: 0 2px 16px rgba(72, 202, 228, .35);
        }

        .hdr-left, .hdr-right { display: flex; align-items: center; gap: 12px; }

        /* ==================== FOOTER ==================== */
        .footer {
            background: var(--surface);
            border-top: 1px solid var(--border);
            padding: 12px 20px;
            font-size: 0.75rem;
            color: var(--text3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        /* Rest of your existing styles (panels, cards, modals, etc.) remain the same */
        /* ... Paste all your original CSS here ... */

    </style>
</head>
<body>

<div class="app-container">

    <!-- Improved Header -->
    <header class="hdr">
        <div class="hdr-left">
            <img src="assets/7_hills_logo.png" alt="Logo" style="height:42px;">
            <div>
                <div class="hdr-title">ResumeVault Screener</div>
                <div class="hdr-sub">Smart Resume Screening • Blacklist Matching</div>
            </div>
        </div>
        <div class="hdr-right">
            <span class="hdr-pill"><?= htmlspecialchars($rv_user) ?> • <?= $rv_role ?></span>
            <a href="users.php" class="hdr-pill">Admin Panel</a>
            <a href="login.php?logout=1" class="hdr-pill" style="background:rgba(230,57,70,.3)">Logout</a>
        </div>
    </header>

    <div class="main-content">
        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Your existing sidebar content (Summary, ReHirelisted Companies, etc.) -->
            <!-- Keep your current sidebar HTML here -->
        </aside>

        <!-- Two Panels -->
        <div class="panels-container">
            <!-- Eligible for Hire Panel -->
            <div class="panel"> ... your existing EFH panel ... </div>
            
            <!-- Do Not Hire Panel -->
            <div class="panel"> ... your existing DNH panel ... </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div>© 2026 7hillsTS ResumeVault • All Rights Reserved</div>
        <div style="display:flex;gap:20px">
            <a href="#" style="color:var(--text3);text-decoration:none">Help</a>
            <a href="#" style="color:var(--text3);text-decoration:none">Privacy</a>
            <a href="#" style="color:var(--text3);text-decoration:none">Contact</a>
        </div>
        <div>Version 2.1 • Responsive Design</div>
    </footer>
</div>

<!-- Your existing modals, toast, scripts remain the same -->

<script>
    // Add responsive sidebar toggle if needed for mobile
    // Example:
    function toggleSidebar() {
        document.querySelector('.sidebar').classList.toggle('collapsed');
    }
</script>
</body>
</html>