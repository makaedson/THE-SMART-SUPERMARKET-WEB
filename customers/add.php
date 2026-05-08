<?php
// ============================================================
//  Smart Supermarket — Add Customer (Dashboard shortcut)
//  Place at: smart_supermarket/customers/add.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin','manager','cashier']);

// Redirect to customers/index.php — form is built in there
header('Location: index.php');
exit();
