<?php
// ============================================================
//  Smart Supermarket — Sale Detail (AJAX partial)
//  Place at: smart_supermarket/sales/view_sale.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin','manager']);

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo '<p>Invalid sale.</p>'; exit(); }

$db = getDB();

$sale = $db->prepare(
    "SELECT s.*, u.full_name AS cashier,
            COALESCE(c.full_name,'Walk-in') AS customer,
            p.payment_method, p.amount_paid, p.change_given
     FROM   sales s
     JOIN   users u ON s.cashier_id=u.user_id
     LEFT JOIN customers c ON s.customer_id=c.customer_id
     LEFT JOIN payments p ON s.sale_id=p.sale_id
     WHERE  s.sale_id=?"
);
$sale->execute([$id]);
$sale = $sale->fetch();

if (!$sale) { echo '<p>Sale not found.</p>'; exit(); }

$items = $db->prepare(
    "SELECT si.quantity, si.unit_price, si.line_total, p.product_name
     FROM sale_items si JOIN products p ON si.product_id=p.product_id
     WHERE si.sale_id=?"
);
$items->execute([$id]);
$items = $items->fetchAll();
?>
<style>
  .modal-row{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #dceee3;font-size:13.5px}
  .modal-row .label{color:#6b8f74}
  .item-line{display:flex;justify-content:space-between;padding:7px 0;font-size:13px;border-bottom:1px dashed #dceee3}
  .item-line:last-child{border-bottom:none}
  .section-title{font-family:'Syne',sans-serif;font-size:13px;font-weight:700;color:#0a3d1f;margin:16px 0 8px;text-transform:uppercase;letter-spacing:.5px}
  .total-row{display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-size:18px;font-weight:800;color:#0a3d1f;padding:12px 0 0;border-top:2px solid #dceee3;margin-top:8px}
  .change-box{background:#d5f5e3;border-radius:10px;padding:10px 14px;text-align:center;margin-top:12px}
  .change-box .cl{font-size:12px;color:#6b8f74}.change-box .cv{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;color:#27ae60}
  .pay-badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize}
  .pay-cash{background:#d5f5e3;color:#1e8449}.pay-card{background:#eaf4fb;color:#1a5276}.pay-mobile_money{background:#fef9e7;color:#9a6d00}
</style>

<div class="modal-row"><span class="label">Sale ID</span><strong>#<?=$sale['sale_id']?></strong></div>
<div class="modal-row"><span class="label">Date & Time</span><?=date('d M Y, H:i:s',strtotime($sale['sale_date']))?></div>
<div class="modal-row"><span class="label">Cashier</span><?=htmlspecialchars($sale['cashier'])?></div>
<div class="modal-row"><span class="label">Customer</span><?=htmlspecialchars($sale['customer'])?></div>
<div class="modal-row"><span class="label">Payment</span><span class="pay-badge pay-<?=$sale['payment_method']??'cash'?>"><?=str_replace('_',' ',$sale['payment_method']??'cash')?></span></div>

<div class="section-title">📦 Items Purchased</div>
<?php foreach($items as $item):?>
<div class="item-line">
  <span><?=htmlspecialchars($item['product_name'])?> <span style="color:#6b8f74">×<?=$item['quantity']?></span></span>
  <span><strong>RWF <?=number_format($item['line_total'],0)?></strong></span>
</div>
<?php endforeach?>

<div class="total-row"><span>Total</span><span>RWF <?=number_format($sale['total_amount'],0)?></span></div>

<?php if($sale['payment_method']==='cash' && $sale['change_given']>0):?>
<div class="change-box">
  <div class="cl">Change Given</div>
  <div class="cv">RWF <?=number_format($sale['change_given'],0)?></div>
</div>
<?php endif?>
