<?php

/**
 * login.php  –  ResumeVault Login / Register / Password Reset
 */
// Ensure DB is ready (optional - can be called from auth_ajax)
require_once __DIR__ . '/db_config.php';
session_start();

// Handle GET logout

/*if (isset($_GET['logout'])) {
  session_destroy();
  header('Location: login.php?msg=logged_out');
  exit;
}*/

// Handle GET logout
if (isset($_GET['logout'])) {
  // [28-May-2026] Save ReHirelist before destroying session
  if (isset($_SESSION['rv_user'])) {
    $username = $_SESSION['rv_user'];
    $rehirelist = $_POST['rehirelist'] ?? '[]'; // Sent from JS

    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE user SET rehirelist = ? WHERE username = ?");
    $stmt->execute([$rehirelist, $username]);
  }

  session_destroy();
  header('Location: login.php?msg=logged_out');
  exit;
}

// Already logged in → redirect
if (isset($_SESSION['rv_user'])) {
  $role = $_SESSION['rv_role'] ?? 'user';
  if ($role === 'super_admin') {
    header('Location: users.php');
    exit;
  } elseif ($role === 'admin') {
    header('Location: fetch_files.php');
    exit;
  } else {
    header('Location: fetch_files1.php');
    exit;
  }
}

$flash_msg  = $_GET['msg'] ?? '';
$flash_type = isset($_GET['err']) ? 'err' : 'ok';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>7hillsTS — ResumeVault Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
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
      font-family: 'Inter', sans-serif
    }

    :root {
      --orange: #e87722;
      --orange2: #c9661a;
      --sky: #87CEEB;
      --cyan: #48CAE4;
      --sel: #16a06e;
      --disc: #e63946;
      --bg: #f0f4f8;
      --surface: #fff;
      --border: #e4e8f0;
      --text: #1a1d2e;
      --text2: #5a6072;
      --text3: #9098b5;
      --r: 12px;
      --shadow: 0 8px 32px rgba(0, 0, 0, .12);
    }

    /* ── page bg ── */
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, var(--sky) 0%, var(--cyan) 50%, var(--orange) 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    /* ── animated background shapes ── */
    body::before {
      content: '';
      position: fixed;
      inset: 0;
      z-index: 0;
      background:
        radial-gradient(circle at 20% 20%, rgba(255, 255, 255, .18) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(232, 119, 34, .25) 0%, transparent 50%);
      pointer-events: none;
    }

    /* ── card ── */
    .card {
      position: relative;
      z-index: 1;
      background: var(--surface);
      border-radius: 20px;
      box-shadow: var(--shadow);
      width: 100%;
      max-width: 420px;
      overflow: hidden;
    }

    /* ── card header ── */
    .card-hdr {
      background: linear-gradient(135deg, var(--sky) 0%, var(--cyan) 50%, var(--orange) 100%);
      padding: 28px 32px 24px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 14px;
      position: relative;
    }

    .card-hdr::after {
      content: '';
      position: absolute;
      bottom: -1px;
      left: 0;
      right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--sky), var(--cyan), var(--orange));
    }

    .logo-wrap {
      background: rgba(255, 255, 255, .95);
      border-radius: 10px;
      padding: 6px 14px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, .15);
    }

    .logo-wrap img {
      height: 40px;
      width: auto;
      display: block
    }

    .card-hdr-title {
      color: #fff;
      font-size: 1.15rem;
      font-weight: 700;
      text-shadow: 0 1px 4px rgba(0, 0, 0, .3)
    }

    .card-hdr-sub {
      color: rgba(255, 255, 255, .85);
      font-size: .72rem;
      font-family: 'JetBrains Mono', monospace
    }

    /* ── tabs ── */
    .tabs {
      display: flex;
      border-bottom: 1px solid var(--border)
    }

    .tab {
      flex: 1;
      padding: 12px;
      text-align: center;
      font-size: .82rem;
      font-weight: 600;
      color: var(--text3);
      cursor: pointer;
      border-bottom: 2px solid transparent;
      transition: all .18s;
      user-select: none;
      background: none;
      border-top: none;
      border-left: none;
      border-right: none;
    }

    .tab.active {
      color: var(--orange);
      border-bottom-color: var(--orange)
    }

    .tab:hover:not(.active) {
      color: var(--text2)
    }

    /* ── panels ── */
    .panels {
      padding: 28px 32px
    }

    .panel {
      display: none
    }

    .panel.active {
      display: block
    }

    /* ── form ── */
    .form-group {
      margin-bottom: 16px
    }

    .form-label {
      display: block;
      font-size: .78rem;
      font-weight: 600;
      color: var(--text2);
      margin-bottom: 5px
    }

    .form-input {
      width: 100%;
      padding: 10px 13px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: .85rem;
      font-family: 'Inter', sans-serif;
      color: var(--text);
      background: #fafbfd;
      outline: none;
      transition: border-color .15s, box-shadow .15s;
    }

    .form-input:focus {
      border-color: var(--cyan);
      box-shadow: 0 0 0 3px rgba(72, 202, 228, .15)
    }

    .form-input::placeholder {
      color: var(--text3)
    }

    /* ── submit btn ── */
    .btn-submit {
      width: 100%;
      padding: 11px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: .88rem;
      font-weight: 700;
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, var(--cyan) 0%, var(--orange) 100%);
      color: #fff;
      text-shadow: 0 1px 2px rgba(0, 0, 0, .2);
      transition: opacity .15s, transform .1s;
      margin-top: 4px;
    }

    .btn-submit:hover {
      opacity: .9
    }

    .btn-submit:active {
      transform: scale(.98)
    }

    .btn-submit:disabled {
      opacity: .55;
      cursor: not-allowed
    }

    /* ── flash ── */
    .flash {
      border-radius: 8px;
      padding: 10px 14px;
      font-size: .8rem;
      font-weight: 500;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .flash.ok {
      background: #ecfdf6;
      color: #065f46;
      border: 1px solid #6de0b4
    }

    .flash.err {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #fca5a5
    }

    .flash.warn {
      background: #fffbeb;
      color: #92400e;
      border: 1px solid #fcd34d
    }

    /* ── link ── */
    .form-link {
      text-align: center;
      font-size: .76rem;
      color: var(--text3);
      margin-top: 8px;
    }

    .form-link a {
      color: var(--orange);
      text-decoration: none;
      font-weight: 600
    }

    .form-link a:hover {
      text-decoration: underline
    }

    /* ── password visibility toggle ── */
    .pw-wrap {
      position: relative
    }

    .pw-wrap .form-input {
      padding-right: 40px
    }

    .pw-toggle {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--text3);
      padding: 2px;
      display: flex;
      align-items: center;
    }

    .pw-toggle:hover {
      color: var(--text2)
    }

    /* ── strength bar ── */
    .strength-bar {
      height: 3px;
      border-radius: 2px;
      background: var(--border);
      margin-top: 5px;
      overflow: hidden
    }

    .strength-fill {
      height: 100%;
      border-radius: 2px;
      transition: width .3s, background .3s;
      width: 0
    }

    /* ── spinner ── */
    .spin {
      display: inline-block;
      width: 14px;
      height: 14px;
      border: 2px solid rgba(255, 255, 255, .4);
      border-top-color: #fff;
      border-radius: 50%;
      animation: rot .6s linear infinite;
      vertical-align: middle;
      margin-right: 6px
    }

    @keyframes rot {
      to {
        transform: rotate(360deg)
      }
    }

    /* ── token box (reset) ── */
    .token-box {
      background: #f0f4f8;
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 10px 12px;
      font-family: 'JetBrains Mono', monospace;
      font-size: .72rem;
      color: var(--text2);
      word-break: break-all;
      margin: 8px 0;
    }

    .footer-note {
      text-align: center;
      font-size: .68rem;
      color: rgba(255, 255, 255, .75);
      margin-top: 18px;
      position: relative;
      z-index: 1;
    }
  </style>
</head>

<body>

  <div class="card">
    <!-- Header -->
    <div class="card-hdr">
      <div class="logo-wrap">

        <img class="hdr-logo"
          src="assets/7_hills_logo.png">
      </div>
      <div class="card-hdr-title">ResumeVault Screener</div>
      <div class="card-hdr-sub">Resume Screening &middot; 7hillsTS</div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button class="tab active" onclick="switchTab('login')" id="tab-login">Login</button>
      <button class="tab" onclick="switchTab('register')" id="tab-register">Register</button>
      <button class="tab" onclick="switchTab('reset')" id="tab-reset">Reset Password</button>
    </div>

    <div class="panels">

      <!-- ── LOGIN PANEL ── -->
      <div class="panel active" id="panel-login">
        <div id="login-flash"></div>
        <div class="form-group">
          <label class="form-label">Username</label>
          <input class="form-input" id="l-user" type="text" placeholder="Enter your username" autocomplete="username">
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="pw-wrap">
            <input class="form-input" id="l-pass" type="password" placeholder="Enter your password" autocomplete="current-password">
            <button class="pw-toggle" onclick="togglePw('l-pass',this)" title="Show/hide password">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>
        <button class="btn-submit" id="btn-login" onclick="doLogin()">Login</button>
        <div class="form-link" style="margin-top:14px">
          No account? <a onclick="switchTab('register')" href="#">Register here</a>
        </div>
      </div>

      <!-- ── REGISTER PANEL ── -->
      <div class="panel" id="panel-register">
        <div id="reg-flash"></div>
        <div class="form-group">
          <label class="form-label">Username <span style="color:var(--text3);font-weight:400">(min 3 chars)</span></label>
          <input class="form-input" id="r-user" type="text" placeholder="Choose a username" autocomplete="username">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input class="form-input" id="r-email" type="email" placeholder="you@example.com" autocomplete="email">
        </div>
        <div class="form-group">
          <label class="form-label">Password <span style="color:var(--text3);font-weight:400">(min 6 chars)</span></label>
          <div class="pw-wrap">
            <input class="form-input" id="r-pass" type="password" placeholder="Create a password" autocomplete="new-password" oninput="strengthCheck(this)">
            <button class="pw-toggle" onclick="togglePw('r-pass',this)" title="Show/hide password">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
          <div class="strength-bar">
            <div class="strength-fill" id="strength-fill"></div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <div class="pw-wrap">
            <input class="form-input" id="r-pass2" type="password" placeholder="Repeat password" autocomplete="new-password">
            <button class="pw-toggle" onclick="togglePw('r-pass2',this)" title="Show/hide password">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>
        <button class="btn-submit" id="btn-register" onclick="doRegister()">Create Account</button>
        <div class="form-link" style="margin-top:14px">
          Already have an account? <a onclick="switchTab('login')" href="#">Log in</a>
        </div>
      </div>

      <!-- ── RESET PANEL ── -->
      <div class="panel" id="panel-reset">
        <div id="reset-flash"></div>

        <!-- Step 1: request token -->
        <div id="reset-step1">
          <p style="font-size:.8rem;color:var(--text2);margin-bottom:14px;line-height:1.6">
            Enter your registered email address. A reset token will be
            <strong>sent to your email</strong> automatically.
            Check your inbox and spam folder after clicking the button.
          </p>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input class="form-input" id="res-email" type="email" placeholder="your@email.com">
          </div>
          <button class="btn-submit" id="btn-req" onclick="doResetRequest()">Send Reset Token</button>
        </div>

        <!-- Step 2: enter token + new password -->
        <div id="reset-step2" style="display:none">
          <p style="font-size:.8rem;color:var(--text2);margin-bottom:10px;line-height:1.6">
            Copy the token below and enter your new password.
          </p>
          <div class="form-group">
            <label class="form-label">Reset Token</label>
            <input class="form-input" id="res-token" type="text" placeholder="Paste reset token here">
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <div class="pw-wrap">
              <input class="form-input" id="res-pass" type="password" placeholder="New password (min 6 chars)" autocomplete="new-password">
              <button class="pw-toggle" onclick="togglePw('res-pass',this)" title="Show/hide">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
              </button>
            </div>
          </div>
          <button class="btn-submit" id="btn-reset" onclick="doResetPassword()">Reset Password</button>
          <div class="form-link" style="margin-top:10px">
            <a onclick="document.getElementById('reset-step2').style.display='none';document.getElementById('reset-step1').style.display=''" href="#">&larr; Back</a>
          </div>
        </div>
      </div>

    </div><!-- /.panels -->
  </div><!-- /.card -->

  <div class="footer-note">
    &copy; <?= date('Y') ?> 7hillsTS &middot; ResumeVault Screener
  </div>

  <script>
    'use strict';
    const AJAX = 'auth_ajax.php';

    // ── Flash messages ───────────────────────────────────────────────────────────
    // Uses innerHTML deliberately so callers can pass safe HTML snippets.
    function flash(id, msg, type) {
      type = type || 'err';
      var icons = {
        ok: '<polyline points="20 6 9 17 4 12"/>',
        warn: '<line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        err: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>'
      };
      var icon = icons[type] || icons.err;
      document.getElementById(id).innerHTML =
        '<div class="flash ' + type + '">' +
        '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
        icon +
        '</svg>' +
        '<span>' + msg + '</span>' +
        '</div>';
    }

    function clearFlash(id) {
      document.getElementById(id).innerHTML = '';
    }

    // ── Tab switching ─────────────────────────────────────────────────────────────
    function switchTab(name) {
      ['login', 'register', 'reset'].forEach(function(t) {
        document.getElementById('tab-' + t).classList.toggle('active', t === name);
        document.getElementById('panel-' + t).classList.toggle('active', t === name);
      });
      clearFlash('login-flash');
      clearFlash('reg-flash');
      clearFlash('reset-flash');
    }

    // ── Password visibility toggle ────────────────────────────────────────────────
    function togglePw(inputId, btn) {
      var inp = document.getElementById(inputId);
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.style.color = show ? 'var(--orange)' : 'var(--text3)';
    }

    // ── Password strength meter ───────────────────────────────────────────────────
    function strengthCheck(inp) {
      var v = inp.value,
        score = 0;
      if (v.length >= 6) score++;
      if (v.length >= 10) score++;
      if (/[A-Z]/.test(v)) score++;
      if (/[0-9]/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      var pct = [0, 20, 40, 60, 80, 100][score];
      var cols = ['#e63946', '#f59e0b', '#f59e0b', '#16a06e', '#16a06e', '#16a06e'];
      var fill = document.getElementById('strength-fill');
      fill.style.width = pct + '%';
      fill.style.background = cols[score] || '#e63946';
    }

    // ── API helper ────────────────────────────────────────────────────────────────
    // Returns parsed JSON or throws with a readable message.
    // Uses only double-quoted strings — no single-quote nesting issues.
    async function api(action, data) {
      var resp = await fetch(AJAX, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(Object.assign({
          action: action
        }, data))
      });
      if (!resp.ok) {
        throw new Error('Server error: HTTP ' + resp.status);
      }
      var text = await resp.text();
      try {
        return JSON.parse(text);
      } catch (e) {
        console.error('Non-JSON from server:', text.slice(0, 300));
        throw new Error('Invalid server response. Check auth_ajax.php.');
      }
    }

    // ── LOGIN ─────────────────────────────────────────────────────────────────────
    async function doLogin() {
      clearFlash('login-flash');
      var uname = document.getElementById('l-user').value.trim();
      var pass = document.getElementById('l-pass').value;
      if (!uname || !pass) {
        flash('login-flash', 'Please enter your username and password.');
        return;
      }
      var btn = document.getElementById('btn-login');
      btn.disabled = true;
      btn.innerHTML = '<span class="spin"></span>Logging in\u2026';
      try {
        var res = await api('login', {
          username: uname,
          password: pass
        });
        if (!res.ok) {
          flash('login-flash', res.error || 'Login failed.');
          return;
        }
        // [28-May-2026] Restore ReHirelist from database
        if (res.rehirelist) {
          sessionStorage.setItem('rehirelist_' + uname, JSON.stringify(res.rehirelist));
          console.log('[28-May-2026] ReHirelist restored:', res.rehirelist.length, 'items');
        }

        flash('login-flash', 'Login successful. Redirecting…', 'ok');

        setTimeout(function() {
          if (res.role === 'super_admin') window.location.href = 'users.php';
          else if (res.role === 'admin') window.location.href = 'fetch_files.php';
          else window.location.href = 'fetch_files1.php';
        }, 800);
        flash('login-flash', 'Login successful. Redirecting\u2026', 'ok');
        setTimeout(function() {
          if (res.role === 'super_admin') window.location.href = 'users.php';
          else if (res.role === 'admin') window.location.href = 'fetch_files.php';
          else window.location.href = 'fetch_files1.php';
        }, 600);
      } catch (e) {
        flash('login-flash', 'Network error: ' + e.message);
      } finally {
        btn.disabled = false;
        btn.innerHTML = 'Login';
      }
    }

    // ── REGISTER ──────────────────────────────────────────────────────────────────
    async function doRegister() {
      clearFlash('reg-flash');
      var uname = document.getElementById('r-user').value.trim();
      var email = document.getElementById('r-email').value.trim();
      var pass = document.getElementById('r-pass').value;
      var pass2 = document.getElementById('r-pass2').value;
      if (!uname || !email || !pass) {
        flash('reg-flash', 'All fields are required.');
        return;
      }
      if (pass !== pass2) {
        flash('reg-flash', 'Passwords do not match.');
        return;
      }
      if (pass.length < 6) {
        flash('reg-flash', 'Password must be at least 6 characters.');
        return;
      }
      var btn = document.getElementById('btn-register');
      btn.disabled = true;
      btn.innerHTML = '<span class="spin"></span>Creating account\u2026';
      try {
        var res = await api('register', {
          username: uname,
          email: email,
          password: pass
        });
        if (!res.ok) {
          flash('reg-flash', res.error || 'Registration failed.');
          return;
        }
        flash('reg-flash', 'Account created! Redirecting to login\u2026', 'ok');
        setTimeout(function() {
          switchTab('login');
        }, 1800);
      } catch (e) {
        flash('reg-flash', 'Network error: ' + e.message);
      } finally {
        btn.disabled = false;
        btn.innerHTML = 'Create Account';
      }
    }

    // ── RESET — STEP 1: Request token ─────────────────────────────────────────────
    async function doResetRequest() {
      clearFlash('reset-flash');
      var email = document.getElementById('res-email').value.trim();
      if (!email) {
        flash('reset-flash', 'Please enter your registered email address.');
        return;
      }
      var btn = document.getElementById('btn-req');
      btn.disabled = true;
      btn.innerHTML = '<span class="spin"></span>Sending email\u2026';

      try {
        var res = await api('reset_request', {
          email: email
        });
        if (!res.ok) {
          flash('reset-flash', res.error || 'Request failed. Try again.');
          return;
        }

        if (res.sent === true) {
          // Production path: PHPMailer sent the email successfully
          flash('reset-flash',
            '\u2709 ' + (res.message || 'Reset token sent! Check your inbox and spam folder.') +
            '<br><small style="opacity:.75">Paste the token from the email into the form below.</small>',
            'ok'
          );
          setTimeout(function() {
            document.getElementById('reset-step1').style.display = 'none';
            document.getElementById('reset-step2').style.display = '';
          }, 2800);

        } else if (res.mail_error === true) {
          // SMTP error path
          flash('reset-flash',
            '\u26a0 ' + (res.message || 'Could not send email. Contact your administrator.'),
            'err'
          );

        } else if (res.dev_mode === true) {
          // Development path: vendor/ not installed, show token on screen
          // NOTE: all strings use double-quotes — no single-quote nesting issues
          var token = res.reset_token || '';
          flash('reset-flash',
            '\uD83D\uDD27 Development mode \u2014 PHPMailer not installed.<br>' +
            'Your reset token (click to copy):<br>' +
            '<div id="dev-token-box" ' +
            'style="background:#f0f4f8;border:2px dashed #48CAE4;border-radius:8px;' +
            'padding:12px;margin:8px 0;font-family:monospace;font-size:.82rem;' +
            'word-break:break-all;cursor:pointer;user-select:all">' +
            token +
            '</div>' +
            '<small style="opacity:.75">Run <code>composer install</code> on the server to enable real emails.</small>',
            'warn'
          );
          // Wire up the copy-on-click after the HTML is inserted into the DOM
          setTimeout(function() {
            var box = document.getElementById('dev-token-box');
            if (box) {
              box.addEventListener('click', function() {
                navigator.clipboard.writeText(token).then(function() {
                  box.style.background = '#ecfdf6';
                  box.title = 'Copied!';
                }).catch(function() {
                  window.getSelection().selectAllChildren(box);
                });
              });
            }
            // Pre-fill the token field and advance to step 2
            document.getElementById('res-token').value = token;
            document.getElementById('reset-step1').style.display = 'none';
            document.getElementById('reset-step2').style.display = '';
          }, 3500);

        } else {
          // Email not found — generic message (prevents user enumeration)
          flash('reset-flash',
            'If that email is registered, a reset token has been sent.',
            'ok'
          );
        }

      } catch (e) {
        flash('reset-flash', 'Network error: ' + e.message);
      } finally {
        btn.disabled = false;
        btn.innerHTML = 'Send Reset Token';
      }
    }

    // ── RESET — STEP 2: Set new password ──────────────────────────────────────────
    async function doResetPassword() {
      clearFlash('reset-flash');
      var token = document.getElementById('res-token').value.trim();
      var pass = document.getElementById('res-pass').value;
      if (!token) {
        flash('reset-flash', 'Please paste the reset token from your email.');
        return;
      }
      if (!pass) {
        flash('reset-flash', 'Please enter your new password.');
        return;
      }
      if (pass.length < 6) {
        flash('reset-flash', 'Password must be at least 6 characters.');
        return;
      }

      var btn = document.getElementById('btn-reset');
      btn.disabled = true;
      btn.innerHTML = '<span class="spin"></span>Resetting\u2026';
      try {
        var res = await api('reset_password', {
          token: token,
          password: pass
        });
        if (!res.ok) {
          flash('reset-flash', res.error || 'Reset failed. The token may have expired.');
          return;
        }
        flash('reset-flash',
          res.message || 'Password reset successfully! Redirecting to login\u2026',
          'ok'
        );
        setTimeout(function() {
          switchTab('login');
        }, 2000);
      } catch (e) {
        flash('reset-flash', 'Network error: ' + e.message);
      } finally {
        btn.disabled = false;
        btn.innerHTML = 'Reset Password';
      }
    }

    // ── Enter key support ─────────────────────────────────────────────────────────
    document.addEventListener('keydown', function(e) {
      if (e.key !== 'Enter') return;
      var active = document.querySelector('.panel.active');
      if (!active) return;
      if (active.id === 'panel-login') doLogin();
      if (active.id === 'panel-register') doRegister();
    });

    // ── Show flash from PHP redirect params ──────────────────────────────────────
    var urlMsg = new URLSearchParams(window.location.search).get('msg');
    if (urlMsg === 'logged_out') flash('login-flash', 'You have been logged out.', 'ok');
  </script>
</body>

</html>