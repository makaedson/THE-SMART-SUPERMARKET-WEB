<?php
// ============================================================
//  Smart Supermarket — Session & Auth Helpers
//  Place this file in: smart_supermarket/config/auth.php
// ============================================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a user is logged in.
 * Redirects to login page if not.
 */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: /smart_supermarket/login.php');
        exit();
    }
}

/**
 * Check if the logged-in user has a specific role.
 * Redirects to unauthorized page if role doesn't match.
 *
 * @param array $allowedRoles  e.g. ['admin', 'manager']
 */
function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $allowedRoles, true)) {
        header('Location: /smart_supermarket/unauthorized.php');
        exit();
    }
}

/**
 * Log the user in: validate credentials and set session.
 *
 * @param string $email
 * @param string $password  Plain-text password from form
 * @return array|null       User row on success, null on failure
 */
function loginUser(string $email, string $password): ?array {
    $db = getDB();

    $stmt = $db->prepare(
        'SELECT u.user_id, u.full_name, u.email, u.password_hash,
                u.is_active, r.role_name
         FROM   users u
         JOIN   roles r ON u.role_id = r.role_id
         WHERE  u.email = :email
         LIMIT  1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) return null;                              // email not found
    if (!$user['is_active']) return null;                 // account disabled
    if (!password_verify($password, $user['password_hash'])) return null; // wrong pass

    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['user_role'] = $user['role_name'];

    return $user;
}

/**
 * Destroy the session and redirect to login.
 */
function logoutUser(): void {
    session_unset();
    session_destroy();
    header('Location: /smart_supermarket/login.php?logged_out=1');
    exit();
}

/**
 * Redirect user to their role-specific dashboard after login.
 */
function redirectToDashboard(): void {
    $role = $_SESSION['user_role'] ?? '';

    $routes = [
        'admin'   => '/smart_supermarket/admin/dashboard.php',
        'manager' => '/smart_supermarket/manager/dashboard.php',
        'cashier' => '/smart_supermarket/cashier/pos.php',
    ];

    $url = $routes[$role] ?? '/smart_supermarket/login.php';
    header('Location: ' . $url);
    exit();
}
