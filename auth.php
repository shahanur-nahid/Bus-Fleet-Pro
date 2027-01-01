<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (!isset($_SESSION['bms_logged_in']) || $_SESSION['bms_logged_in'] !== true) {
        header('Location: login.php');
        exit();
    }
}

function requireOwner() {
    requireLogin();
    if (getRole() !== 'owner') {
        header('Location: dashboard.php');
        exit();
    }
}

function getRole() {
    return $_SESSION['bms_role'] ?? 'guest';
}

function getUserName() {
    return $_SESSION['bms_name'] ?? 'User';
}

function isOwner() {
    return getRole() === 'owner';
}

function isManager() {
    return getRole() === 'manager';
}
