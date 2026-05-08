<?php
// ============================================================
//  Smart Supermarket — Login Handler
//  Place this file in: smart_supermarket/login_handler.php
// ============================================================

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

// Sanitize inputs
$email    = trim(filter_input(INPUT_POST, 'email',    FILTER_SANITIZE_EMAIL));
$password = trim(filter_input(INPUT_POST, 'password', FILTER_DEFAULT));

// Basic validation
if (empty($email) || empty($password)) {
    header('Location: login.php?error=empty');
    exit();
}

// Attempt login
$user = loginUser($email, $password);

if ($user === null) {
    // Failed — redirect back with error flag
    header('Location: login.php?error=invalid');
    exit();
}

// Success — go to role dashboard
redirectToDashboard();
