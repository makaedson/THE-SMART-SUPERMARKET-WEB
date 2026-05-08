<?php
// ============================================================
//  Smart Supermarket — Add User (Dashboard shortcut)
//  Place at: smart_supermarket/users/add.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin']);

// Just redirect to users/index.php — the form is built in there
header('Location: index.php');
exit();
