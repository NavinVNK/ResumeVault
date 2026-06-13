<?php

/**
 * auth_ajax.php  –  ResumeVault Authentication Backend (MySQL Version - FINAL)
 */
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/db_config.php';

function ok(array $extra = []): string
{
    return json_encode(['ok' => true] + $extra);
}
function err(string $msg): string
{
    return json_encode(['ok' => false, 'error' => $msg]);
}

$pdo = getDB();

/* ── Bootstrap Super Admin ── */
function bootstrapAdmin(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT id FROM user WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetch()) return;

    $pdo->prepare("INSERT INTO user (id, username, email, password, role, active) 
                   VALUES (?, 'admin', 'admin@7hillsts.com', ?, 'super_admin', 1)")
        ->execute([
            'usr_' . bin2hex(random_bytes(6)),
            password_hash('7hillsTS', PASSWORD_BCRYPT)
        ]);
}
bootstrapAdmin($pdo);

/* ── Router ── */
$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? ($_GET['action'] ?? '');

switch ($action) {

    /*   case 'login': {
            $uname = trim($body['username'] ?? '');
            $pass  = $body['password'] ?? '';
            if (!$uname || !$pass) {
                echo err('Username and password required.');
                break;
            }

            $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ?");
            $stmt->execute([$uname]);
            $u = $stmt->fetch();

            if (!$u) {
                echo err('User not found.');
                break;
            }
            if (!$u['active']) {
                echo err('Account is disabled.');
                break;
            }
            if (!password_verify($pass, $u['password'])) {
                echo err('Incorrect password.');
                break;
            }

            $_SESSION['rv_user'] = $u['username'];
            $_SESSION['rv_role'] = $u['role'];
            $_SESSION['rv_uid']  = $u['id'];

            echo ok(['role' => $u['role']]);
            break;
        }*/
    case 'login': {
            $uname = trim($body['username'] ?? '');
            $pass  = $body['password'] ?? '';
            if (!$uname || !$pass) {
                echo err('Username and password required.');
                break;
            }

            $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ?");
            $stmt->execute([$uname]);
            $u = $stmt->fetch();

            if (!$u) {
                echo err('User not found.');
                break;
            }
            if (!$u['active']) {
                echo err('Account is disabled.');
                break;
            }
            if (!password_verify($pass, $u['password'])) {
                echo err('Incorrect password.');
                break;
            }

            $_SESSION['rv_user'] = $u['username'];
            $_SESSION['rv_role'] = $u['role'];
            $_SESSION['rv_uid']  = $u['id'];

            // [28-May-2026] Load ReHirelist from database and send to frontend
            $rehirelist = $u['rehirelist'] ? json_decode($u['rehirelist'], true) : [];

            echo ok([
                'role' => $u['role'],
                'rehirelist' => $rehirelist   // Send to JS for sessionStorage restore
            ]);
            break;
        }

    case 'register': { /* ... same as previous version ... */
            // (I kept it short here - use the full version from earlier message)
            $uname = trim($body['username'] ?? '');
            $email = trim($body['email'] ?? '');
            $pass  = $body['password'] ?? '';
            if (!$uname || !$pass || !$email) {
                echo err('All fields required.');
                break;
            }

            $stmt = $pdo->prepare("SELECT id FROM user WHERE LOWER(username)=LOWER(?) OR LOWER(email)=LOWER(?)");
            $stmt->execute([$uname, $email]);
            if ($stmt->fetch()) {
                echo err('Username or email already taken.');
                break;
            }

            $id = 'usr_' . bin2hex(random_bytes(6));
            $stmt = $pdo->prepare("INSERT INTO user (id,username,email,password,role,active) VALUES (?,?,?,?, 'user',1)");
            $stmt->execute([$id, $uname, $email, password_hash($pass, PASSWORD_BCRYPT)]);
            echo ok(['message' => 'Account created successfully.']);
            break;
        }

    case 'reset_request': { /* Full version from previous message */
        }
    case 'reset_password': { /* Full version from previous message */
        }

    default:
        echo err('Unknown action.');
}
