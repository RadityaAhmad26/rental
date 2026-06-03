<?php
// ============================================================
//  AUTH HELPER — PUNCAK RENTAL
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_role(): string {
    return $_SESSION['user_role'] ?? '';
}

function is_admin(): bool {
    return current_role() === 'Admin';
}

function is_pelanggan(): bool {
    return current_role() === 'Pelanggan';
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        header('Location: index.php?forbidden=1');
        exit;
    }
}

function require_pelanggan(): void {
    require_login();
    if (!is_pelanggan()) {
        header('Location: index.php?forbidden=1');
        exit;
    }
}

function logout_now(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit;
}
