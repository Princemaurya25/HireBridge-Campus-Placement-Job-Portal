<?php
if (session_status() === PHP_SESSION_NONE) {
    // Set secure session cookie parameters
    session_set_cookie_params([
        'lifetime' => 86400, // 1 day
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Regenerate session ID periodically to prevent session fixation
if (!isset($_SESSION['created_time'])) {
    $_SESSION['created_time'] = time();
} elseif (time() - $_SESSION['created_time'] > 1800) { // every 30 minutes
    session_regenerate_id(true);
    $_SESSION['created_time'] = time();
}

/**
 * Check if a user is logged in.
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Require user to be logged in and have specific role(s).
 * Redirects or aborts if the condition is not met.
 * 
 * @param array|string $allowedRoles
 */
function requireRole($allowedRoles) {
    if (!isLoggedIn()) {
        header("Location: /login.php");
        exit;
    }
    
    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($_SESSION['role'], $allowed)) {
        // Forbidden page access
        http_response_code(403);
        echo "<div style='font-family: sans-serif; padding: 40px; text-align: center;'>
            <h1 style='color: #dc2626;'>403 - Forbidden</h1>
            <p>You do not have permission to access this resource.</p>
            <p><a href='/index.php' style='color: #2563eb; text-decoration: none; font-weight: bold;'>Return Home</a></p>
        </div>";
        exit;
    }
}

/**
 * Check CSRF token.
 * 
 * @param string $token
 * @return bool
 */
function validateCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get or create CSRF token.
 * 
 * @return string
 */
function getCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden CSRF token input field.
 */
function csrfInput() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken()) . '">';
}
?>
