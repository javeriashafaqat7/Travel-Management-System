
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL detection
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$scriptDir = rtrim($scriptDir, '/');

if (preg_match('~/(auth|admin|customer)$~', $scriptDir)) {
    $scriptDir = dirname($scriptDir);
}

if (!defined('BASE_URL')) {
    define('BASE_URL', $scriptDir === '.' ? '' : $scriptDir);
}

// URL helper
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

// HTML escaping
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Redirect
function redirect($path) {
    $target = preg_match('~^https?://~i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

// Login helpers
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'Admin';
}

function require_login() {
    if (!is_logged_in()) {
        redirect('auth/login.php');
    }
}

function require_admin() {
    if (!is_admin()) {
        redirect('auth/login.php');
    }
}

// Flash messages
function flash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];

        echo '<div class="alert alert-' . e($f['type']) .
             ' alert-dismissible fade show shadow-sm" role="alert">' .
             e($f['message']) .
             '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';

        unset($_SESSION['flash']);
    }
}

// SQL Server error logging
function log_database_error() {
    error_log(print_r(sqlsrv_errors(), true));
}

// Fetch multiple records
function query_all($conn, $sql, $params = []) {

    $stmt = sqlsrv_query($conn, $sql, array_values($params));

    if ($stmt === false) {
        log_database_error();
        return [];
    }

    $rows = [];

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $rows[] = $row;
    }

    sqlsrv_free_stmt($stmt);

    return $rows;
}

// Fetch one record
function query_one($conn, $sql, $params = []) {

    $rows = query_all($conn, $sql, $params);

    return $rows[0] ?? null;
}

// Insert, update and delete queries
function run_query($conn, $sql, $params = []) {

    $stmt = sqlsrv_query($conn, $sql, array_values($params));

    if ($stmt === false) {
        log_database_error();
        return false;
    }

    sqlsrv_free_stmt($stmt);

    return true;
}

// Date formatting
function display_date($value, $format = 'd M Y') {

    if (!$value) {
        return '—';
    }

    if ($value instanceof DateTimeInterface) {
        return $value->format($format);
    }

    $timestamp = strtotime((string)$value);

    return $timestamp ? date($format, $timestamp) : '—';
}

?>
