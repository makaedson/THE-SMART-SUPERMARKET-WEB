<?php
// ============================================================
//  Smart Supermarket — Process Sale (AJAX endpoint)
//  Place at: smart_supermarket/cashier/process_sale.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'manager', 'cashier']);

header('Content-Type: application/json');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit();
}

// Parse JSON body
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid payload.']);
    exit();
}

$cart          = $data['cart']           ?? [];
$paymentMethod = $data['payment_method'] ?? 'cash';
$amountPaid    = (float)($data['amount_paid'] ?? 0);
$customerId    = !empty($data['customer_id']) ? (int)$data['customer_id'] : null;
$total         = (float)($data['total']   ?? 0);

// Basic validation
if (empty($cart)) {
    echo json_encode(['success' => false, 'error' => 'Cart is empty.']);
    exit();
}
if (!in_array($paymentMethod, ['cash','card','mobile_money'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid payment method.']);
    exit();
}

$db = getDB();

try {
    $db->beginTransaction();

    // 1. Verify stock availability & compute subtotal
    $subtotal = 0;
    foreach ($cart as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['qty'];

        $stmt = $db->prepare(
            "SELECT product_id, product_name, unit_price, stock_quantity
             FROM   products
             WHERE  product_id = ? AND is_active = 1
             FOR UPDATE"   // lock row during transaction
        );
        $stmt->execute([$pid]);
        $product = $stmt->fetch();

        if (!$product) {
            $db->rollBack();
            echo json_encode(['success' => false, 'error' => "Product ID $pid not found."]);
            exit();
        }
        if ($product['stock_quantity'] < $qty) {
            $db->rollBack();
            echo json_encode([
                'success' => false,
                'error'   => "Not enough stock for \"{$product['product_name']}\". Only {$product['stock_quantity']} left."
            ]);
            exit();
        }

        $subtotal += $product['unit_price'] * $qty;
    }

    // 2. Insert sale record
    $stmt = $db->prepare(
        "INSERT INTO sales (cashier_id, customer_id, subtotal, total_amount)
         VALUES (:cashier_id, :customer_id, :subtotal, :total)"
    );
    $stmt->execute([
        ':cashier_id'  => $_SESSION['user_id'],
        ':customer_id' => $customerId,
        ':subtotal'    => $subtotal,
        ':total'       => $subtotal,   // no tax in this version
    ]);
    $saleId = (int)$db->lastInsertId();

    // 3. Insert sale items & update stock
    $itemStmt = $db->prepare(
        "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, line_total)
         VALUES (:sale_id, :product_id, :quantity, :unit_price, :line_total)"
    );
    $stockStmt = $db->prepare(
        "UPDATE products SET stock_quantity = stock_quantity - :qty
         WHERE product_id = :product_id"
    );
    $moveStmt = $db->prepare(
        "INSERT INTO stock_movements
            (product_id, movement_type, quantity, reference_id, performed_by)
         VALUES (:product_id, 'sale', :qty, :sale_id, :user_id)"
    );

    foreach ($cart as $item) {
        $pid       = (int)$item['product_id'];
        $qty       = (int)$item['qty'];
        $unitPrice = (float)$item['unit_price'];
        $lineTotal = $unitPrice * $qty;

        $itemStmt->execute([
            ':sale_id'    => $saleId,
            ':product_id' => $pid,
            ':quantity'   => $qty,
            ':unit_price' => $unitPrice,
            ':line_total' => $lineTotal,
        ]);

        $stockStmt->execute([':qty' => $qty, ':product_id' => $pid]);

        $moveStmt->execute([
            ':product_id' => $pid,
            ':qty'        => -$qty,    // negative = stock going out
            ':sale_id'    => $saleId,
            ':user_id'    => $_SESSION['user_id'],
        ]);
    }

    // 4. Insert payment record
    $change = max(0, $amountPaid - $subtotal);
    $db->prepare(
        "INSERT INTO payments (sale_id, payment_method, amount_paid, change_given)
         VALUES (:sale_id, :method, :paid, :change)"
    )->execute([
        ':sale_id' => $saleId,
        ':method'  => $paymentMethod,
        ':paid'    => $amountPaid,
        ':change'  => $change,
    ]);

    // 5. Add loyalty points (1 point per 100 RWF) if customer linked
    if ($customerId) {
        $points = (int)floor($subtotal / 100);
        if ($points > 0) {
            $db->prepare(
                "UPDATE customers SET loyalty_points = loyalty_points + ? WHERE customer_id = ?"
            )->execute([$points, $customerId]);
        }
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'sale_id' => $saleId,
        'change'  => $change,
        'points'  => isset($points) ? $points : 0,
    ]);

} catch (PDOException $e) {
    $db->rollBack();
    error_log('Sale error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'A database error occurred. Please try again.']);
}
