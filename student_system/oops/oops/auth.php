<?php
// auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function current_role(): string {
    return $_SESSION['user']['role'] ?? '';
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

function require_admin(): void {
    if (!is_logged_in() || current_role() !== 'admin') {
        header("Location: index.php");
        exit();
    }
}
