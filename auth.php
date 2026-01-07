<?php
// Helper de autorización: iniciar sesión si es necesario y comprobar roles
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar helpers de layout (roles legibles) de forma global si existen
if (file_exists(__DIR__ . '/templates/partials/layout_helpers.php')) {
    require_once __DIR__ . '/templates/partials/layout_helpers.php';
}

/**
 * CSRF token helpers: una única token por sesión.
 */
function get_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * One-time CSRF tokens per form. Use generate_csrf_token() when rendering a form
 * and verify_csrf_token_once() when validating the POST. Tokens are removed
 * after consumption. Backwards-compatible helpers above remain for simple use.
 */
function generate_csrf_token($form = null) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['csrf_tokens'])) $_SESSION['csrf_tokens'] = [];
    // Cleanup old tokens if too many
    if (count($_SESSION['csrf_tokens']) > 200) {
        // Keep the most recent 100
        $_SESSION['csrf_tokens'] = array_slice($_SESSION['csrf_tokens'], -100, 100, true);
    }
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_tokens'][$token] = [
        'time' => time(),
        'form' => $form
    ];
    return $token;
}

function verify_csrf_token_once($token) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($token) || empty($_SESSION['csrf_tokens'])) return false;
    if (isset($_SESSION['csrf_tokens'][$token])) {
        // consume
        unset($_SESSION['csrf_tokens'][$token]);
        return true;
    }
    return false;
}

function isAdmin() {
    if (!isset($_SESSION['correo'])) return false;
    $perm = $_SESSION['permiso'] ?? null;
    $pid = $_SESSION['permiso_id'] ?? null;
    if ($perm && in_array($perm, ['administrador', 'admin', 'Admin'], true)) return true;
    if ($pid !== null && intval($pid) === 1) return true;
    return false;
}

function isProfessor() {
    if (!isset($_SESSION['correo'])) return false;
    $perm = $_SESSION['permiso'] ?? null;
    $pid = $_SESSION['permiso_id'] ?? null;
    if ($perm && in_array(strtolower($perm), ['profesor', 'prof'], true)) return true;
    if ($pid !== null && intval($pid) === 3) return true;
    return false;
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdminOrProfessor() {
    if (!isAdmin() && !isProfessor()) {
        header('Location: login.php');
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['correo']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

?>
