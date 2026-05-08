<?php
// ============================================================
//  Smart Supermarket — Save Purchase Order
//  Place at: smart_supermarket/purchase_orders/add.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin','manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php'); exit();
}

$supplierId = (int)($_POST['supplier_id'] ?? 0);
$notes      = trim($_POST['notes'] ?? '');
$items      = $_POST['items'] ?? [];

if (!$supplierId || empty($items)) {
    header('Location: index.php?msg=error'); exit();
}

$db = getDB();
$db->beginTransaction();

try {
    $total = 0;
    $validItems = [];

    foreach ($items as $item) {
        $pid  = (int)($item['product_id'] ?? 0);
        $qty  = (int)($item['quantity']   ?? 0);
        $cost = (float)($item['unit_cost'] ?? 0);
        if ($pid > 0 && $qty > 0 && $cost > 0) {
            $total += $qty * $cost;
            $validItems[] = ['product_id'=>$pid,'quantity'=>$qty,'unit_cost'=>$cost];
        }
    }

    if (empty($validItems)) {
        $db->rollBack();
        header('Location: index.php?msg=error'); exit();
    }

    // Insert PO
    $db->prepare(
        "INSERT INTO purchase_orders (supplier_id, ordered_by, total_amount, notes)
         VALUES (?,?,?,?)"
    )->execute([$supplierId, $_SESSION['user_id'], $total, $notes]);
    $poId = $db->lastInsertId();

    // Insert items
    $stmt = $db->prepare(
        "INSERT INTO purchase_order_items (po_id, product_id, quantity, unit_cost)
         VALUES (?,?,?,?)"
    );
    foreach ($validItems as $item) {
        $stmt->execute([$poId, $item['product_id'], $item['quantity'], $item['unit_cost']]);
    }

    $db->commit();
    header('Location: index.php?msg=saved'); exit();

} catch (Exception $e) {
    $db->rollBack();
    error_log('PO error: ' . $e->getMessage());
    header('Location: index.php?msg=error'); exit();
}
