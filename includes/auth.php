<?php
// includes/auth.php — Admin authentication helpers

require_once __DIR__ . '/../config.php';

function session_start_safe(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(APP_SESSION);
        session_start();
    }
}

function is_logged_in(): bool {
    session_start_safe();
    return !empty($_SESSION['admin_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function admin_login(string $username, string $pass): bool {
    $stmt = db()->prepare('SELECT id, password FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if ($row && password_verify($pass, $row['password'])) {
        session_start_safe();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['admin_user'] = $username;
        return true;
    }
    return false;
}

function admin_logout(): void {
    session_start_safe();
    $_SESSION = [];
    session_destroy();
}
