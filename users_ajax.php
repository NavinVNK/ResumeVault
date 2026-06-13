<?php

/**
 * users_ajax.php  –  Super-admin user management backend (MySQL Version)
 * Actions: list | set_role | toggle_active | delete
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

/* ── Security: Only super_admin allowed ── */
if (($_SESSION['rv_role'] ?? '') !== 'super_admin') {
    echo err('Forbidden.');
    exit;
}

/* ── Sanitized user data for frontend ── */
function safeUsers(array $users): array
{
    $result = [];
    foreach ($users as $u) {
        $result[] = [
            'id'       => $u['id'],
            'username' => $u['username'],
            'email'    => $u['email'],
            'role'     => $u['role'],
            'active'   => (bool)$u['active'],
            'created'  => $u['created']
        ];
    }
    return $result;
}

/* ── Main Router ── */
$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? '';

switch ($action) {

    /* ─ LIST ALL USERS ─ */
    case 'list': {
            $stmt = $pdo->query("SELECT id, username, email, role, active, created 
                            FROM user ORDER BY created DESC");
            $users = $stmt->fetchAll();
            echo ok(['users' => safeUsers($users)]);
            break;
        }

        /* ─ CHANGE ROLE ─ */
    case 'set_role': {
            $uid  = $body['id'] ?? '';
            $role = $body['role'] ?? '';

            if (!in_array($role, ['user', 'admin', 'super_admin'])) {
                echo err('Invalid role.');
                break;
            }

            // Protect built-in admin
            $stmt = $pdo->prepare("SELECT username FROM user WHERE id = ?");
            $stmt->execute([$uid]);
            $user = $stmt->fetch();

            if (!$user) {
                echo err('User not found.');
                break;
            }
            if ($user['username'] === 'admin' && $role !== 'super_admin') {
                echo err('Cannot demote the built-in super_admin account.');
                break;
            }

            $stmt = $pdo->prepare("UPDATE user SET role = ? WHERE id = ?");
            $stmt->execute([$role, $uid]);

            // Return updated list
            $stmt = $pdo->query("SELECT id, username, email, role, active, created FROM user ORDER BY created DESC");
            echo ok(['users' => safeUsers($stmt->fetchAll())]);
            break;
        }

        /* ─ TOGGLE ACTIVE STATUS ─ */
    case 'toggle_active': {
            $uid = $body['id'] ?? '';

            $stmt = $pdo->prepare("SELECT username, active FROM user WHERE id = ?");
            $stmt->execute([$uid]);
            $user = $stmt->fetch();

            if (!$user) {
                echo err('User not found.');
                break;
            }
            if ($user['username'] === 'admin') {
                echo err('Cannot disable the built-in admin account.');
                break;
            }

            $newStatus = $user['active'] ? 0 : 1;

            $stmt = $pdo->prepare("UPDATE user SET active = ? WHERE id = ?");
            $stmt->execute([$newStatus, $uid]);

            // Return updated list
            $stmt = $pdo->query("SELECT id, username, email, role, active, created FROM user ORDER BY created DESC");
            echo ok(['users' => safeUsers($stmt->fetchAll())]);
            break;
        }

        /* ─ DELETE USER ─ */
    case 'delete': {
            $uid = $body['id'] ?? '';

            $stmt = $pdo->prepare("SELECT username FROM user WHERE id = ?");
            $stmt->execute([$uid]);
            $user = $stmt->fetch();

            if (!$user) {
                echo err('User not found.');
                break;
            }
            if ($user['username'] === 'admin') {
                echo err('Cannot delete the built-in admin account.');
                break;
            }

            $stmt = $pdo->prepare("DELETE FROM user WHERE id = ?");
            $stmt->execute([$uid]);

            // Return updated list
            $stmt = $pdo->query("SELECT id, username, email, role, active, created FROM user ORDER BY created DESC");
            echo ok(['users' => safeUsers($stmt->fetchAll())]);
            break;
        }

    default:
        echo err('Unknown action.');
}
