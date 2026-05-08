<?php

$sessionDirectory = realpath(__DIR__ . '/../storage') ?: (__DIR__ . '/../storage');
$sessionDirectory .= DIRECTORY_SEPARATOR . 'sessions';

if (!is_dir($sessionDirectory)) {
    @mkdir($sessionDirectory, 0777, true);
}

if (is_dir($sessionDirectory) && is_writable($sessionDirectory)) {
    session_save_path($sessionDirectory);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function adminIsLoggedIn() {
    return !empty($_SESSION['admin_user']);
}

function adminCurrentUser() {
    return $_SESSION['admin_user'] ?? null;
}

function adminAttemptLogin($conn, $username, $password) {
    $stmt = $conn->prepare('SELECT id, full_name, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);

    $_SESSION['admin_user'] = [
        'id' => (int) $admin['id'],
        'full_name' => $admin['full_name'],
        'username' => $admin['username'],
    ];

    return true;
}

function adminLogout() {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function requireAdminLogin() {
    if (!adminIsLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}
