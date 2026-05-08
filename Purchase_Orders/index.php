<?php
// ============================================================
//  Smart Supermarket — Purchase Orders (Restock)
//  Place at: smart_supermarket/purchase_orders/index.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin','manager']);

$db = getDB();
$msg = $_GET['msg'] ?? '';

// ── Mark order as received ───────────────────────────────
if (isset($_GET['receive']) && is_numeric($_GET['receive'])) {
    $poId = (int)$_GET['receive'];

    $db->beginTransaction();
    try {
        // Get order items
        $items = $db->prepare("SELECT * FROM purchase_order_items WHERE po_id=?");
        $items->execute([$poId]);
        $items = $items->fetchAll();

        foreach ($items as $item) {
            // Add stock
            $db->prepare("UPDATE products SET stock_quantity=stock_quantity+? WHERE product_id=?")
               ->execute([$item['quantity'], $item['product_id']]);
            // Log movement
            $db->prepare("INSERT INTO stock_movements (product_id,movement_type,quantity,reference_id,performed_by) VALUES (?,'purchase',?,?,?)")
               ->execute([$item['product_id'], $item['quantity'], $poId, $_SESSION['user_id']]);
        }
        // Mark PO as received
        $db->prepare("UPDATE purchase_orders SET status='received', received_date=NOW() WHERE po_id=?")
           ->execute([$poId]);
        $db->commit();
        header('Location: index.php?msg=received'); exit();
    } catch (Exception $e) {
        $db->rollBack();
        header('Location: index.php?msg=error'); exit();
    }
}

// ── Cancel order ─────────────────────────────────────────
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $db->prepare("UPDATE purchase_orders SET status='cancelled' WHERE po_id=? AND status='pending'")
       ->execute([$_GET['cancel']]);
    header('Location: index.php?msg=cancelled'); exit();
}

$orders = $db->query(
    "SELECT po.*, s.supplier_name, u.full_name AS ordered_by_name,
            COUNT(poi.poi_id) AS item_count
     FROM purchase_orders po
     JOIN suppliers s ON po.supplier_id=s.supplier_id
     JOIN users u ON po.ordered_by=u.user_id
     LEFT JOIN purchase_order_items poi ON po.po_id=poi.po_id
     GROUP BY po.po_id
     ORDER BY po.order_date DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Purchase Orders — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--green-dark:#0a3d1f;--green-mid:#145a32;--green-accent:#27ae60;--green-light:#d5f5e3;--gold:#f0c040;--sidebar-w:250px;--bg:#f0f7f2;--white:#fff;--text:#1a2e22;--muted:#6b8f74;--border:#dceee3;--radius:14px;--shadow:0 2px 16px rgba(10,61,31,.08);--danger:#e74c3c;--warning:#f39c12}
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}
    .sidebar{width:var(--sidebar-w);background:var(--green-dark);min-height:100vh;position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:100}
    .sidebar-brand{padding:28px 24px 20px;border-bottom:1px solid rgba(255,255,255,.08);display:flex;align-items:center;gap:12px}
    .brand-icon{width:40px;height:40px;background:var(--gold);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px}
    .brand-text{font-family:'Syne',sans-serif;font-size:15px;font-weight:800;color:#fff;line-height:1.2}
    .brand-text span{color:var(--gold)}
    .sidebar-nav{padding:20px 0;flex:1}
    .nav-label{font-size:10px;font-weight:600;color:rgba(255,255,255,.3);letter-spacing:1.5px;padding:12px 24px 6px;text-transform:uppercase}
    .nav-item{display:flex;align-items:center;gap:12px;padding:11px 24px;color:rgba(255,255,255,.6);text-decoration:none;font-size:14px;font-weight:500;transition:all .2s;border-left:3px solid transparent}
    .nav-item:hover{color:#fff;background:rgba(255,255,255,.06)}
    .nav-item.active{color:#fff;background:rgba(39,174,96,.15);border-left-color:var(--green-accent)}
    .nav-icon{font-size:18px;width:22px;text-align:center}
    .sidebar-footer{padding:20px 24px;border-top:1px solid rgba(255,255,255,.08)}
    .user-info{display:flex;align-items:center;gap:10px;margin-bottom:14px}
    .user-avatar{width:36px;height:36px;background:var(--green-accent);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:14px}
    .user-name{font-size:13px;font-weight:600;color:#fff}.user-role{font-size:11px;color:var(--gold)}
    .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:9px 14px;background:rgba(231,76,60,.15);border:1px solid rgba(231,76,60,.25);border-radius:8px;color:#f1948a;font-size:13px;cursor:pointer;text-decoration:none;transition:all .2s}
    .btn-logout:hover{background:rgba(231,76,60,.25);color:#fff}
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:16px 32px;display:flex;align-items:center;justify-content:space-between}
    .topbar h1{font-family:'Syne',sans-serif;font-size:22px;font-weight:800}
    .topbar p{font-size:13px;color:var(--muted);margin-top:2px}
    .btn-primary{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:var(--green-accent);color:#fff;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600;transition:all .2s;border:none;cursor:pointer}
    .btn-primary:hover{background:#1e8449;transform:translateY(-1px)}
    .page-body{padding:32px}
    .alert{padding:12px 18px;border-radius:10px;font-size:13.5px;margin-bottom:24px;display:flex;align-items:center;gap:8px}
    .alert-success{background:var(--green-light);border:1px solid #a9dfbf;color:#1e8449}
    .alert-danger{background:#fdedec;border:1px solid #f5b7b1;color:#c0392b}
    .alert-warning{background:#fef9e7;border:1px solid #f9e4a0;color:#9a6d00}
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden}
    .card-header{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
    .card-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700}
    .count-badge{background:var(--green-light);color:var(--green-mid);font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px}
    .table-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:13.5px}
    thead th{padding:12px 20px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;background:#f7fbf8;border-bottom:1px solid var(--border)}
    tbody td{padding:14px 20px;border-bottom:1px solid var(--border)}
    tbody tr:last-child td{border-bottom:none}
    tbody tr:hover td{background:#f7fbf8}
    .status-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:700}
    .status-pending{background:#fef9e7;color:#9a6d00}
    .status-received{background:var(--green-light);color:#1e8449}
    .status-cancelled{background:#fdedec;color:#c0392b}
    .actions{display:flex;gap:8px}
    .btn-sm{padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;border:none;cursor:pointer;transition:all .2s;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
    .btn-receive{background:#d5f5e3;color:#1e8449}.btn-receive:hover{background:#1e8449;color:#fff}
    .btn-cancel-sm{background:#fdedec;color:#c0392b}.btn-cancel-sm:hover{background:#c0392b;color:#fff}
    .btn-view{background:#eaf4fb;color:#1a5276}.btn-view:hover{background:#1a5276;color:#fff}
    .empty-state{padding:60px;text-align:center;color:var(--muted)}
    .empty-state .e-icon{font-size:48px;margin-bottom:12px}
    /* Modal */
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;z-index:1000}
    .modal-overlay.open{display:flex}
    .modal{background:#fff;border-radius:20px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;padding:32px;box-shadow:0 30px 80px rgba(0,0,0,.3);animation:popIn .3s cubic-bezier(.34,1.56,.64,1) both}
    @keyframes popIn{from{opacity:0;transform:scale(.85)}to{opacity:1;transform:scale(1)}}
    .modal-title{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between}
    .close-btn{background:var(--bg);border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:13px;font-weight:600;color:var(--muted)}
    .close-btn:hover{background:var(--border)}
    .form-group{margin-bottom:16px}
    label{display:block;font-size:13px;font-weight:500;color:var(--muted);margin-bottom:6px}
    select,input[type=number],input[type=text],textarea{width:100%;padding:11px 14px;border:1px solid var(--border);border-radius:10px;font-size:14px;font-family:'DM Sans',sans-serif;color:var(--text);outline:none;transition:border-color .2s}
    select:focus,input:focus,textarea:focus{border-color:var(--green-accent);box-shadow:0 0 0 3px rgba(39,174,96,.1)}
    textarea{resize:vertical;min-height:70px}
    .items-section{margin:20px 0}
    .items-title{font-family:'Syne',sans-serif;font-size:14px;font-weight:700;margin-bottom:12px;color:var(--text)}
    .order-item-row{display:grid;grid-template-columns:1fr 100px 120px 30px;gap:10px;align-items:center;margin-bottom:10px}
    .btn-remove-item{background:#fdedec;color:#c0392b;border:none;border-radius:6px;width:28px;height:28px;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center;transition:all .2s}
    .btn-remove-item:hover{background:#c0392b;color:#fff}
    .btn-add-item{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:var(--green-light);color:var(--green-mid);border:1px dashed var(--green-accent);border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;width:100%;justify-content:center;margin-bottom:16px}
    .btn-add-item:hover{background:var(--green-accent);color:#fff}
    .btn-submit{width:100%;padding:13px;border:none;border-radius:10px;background:var(--green-accent);color:#fff;font-family:'Syne',sans-serif;font-size:16px;font-weight:700;cursor:pointer;transition:all .2s}
    .btn-submit:hover{background:#1e8449}
    .order-total{background:var(--green-light);border-radius:10px;padding:12px 16px;text-align:right;margin-bottom:16px;font-family:'Syne',sans-serif;font-weight:700;color:var(--green-dark);font-size:16px}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-brand"><div class="brand-icon">🛒</div><div class="brand-text">Smart<br/><span>Supermarket</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>
    <a href="../admin/dashboard.php" class="nav-item"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="../products/index.php" class="nav-item"><span class="nav-icon">📦</span> Products</a>
    <a href="../categories/index.php" class="nav-item"><span class="nav-icon">🏷️</span> Categories</a>
    <div class="nav-label">Sales</div>
    <a href="../sales/index.php" class="nav-item"><span class="nav-icon">🧾</span> Sales History</a>
    <a href="../cashier/pos.php" class="nav-item"><span class="nav-icon">🖥️</span> POS Terminal</a>
    <a href="../customers/index.php" class="nav-item"><span class="nav-icon">👥</span> Customers</a>
    <div class="nav-label">Inventory</div>
    <a href="../suppliers/index.php" class="nav-item"><span class="nav-icon">🚚</span> Suppliers</a>
    <a href="index.php" class="nav-item active"><span class="nav-icon">📋</span> Purchase Orders</a>
    <div class="nav-label">Admin</div>
    <a href="../users/index.php" class="nav-item"><span class="nav-icon">👤</span> Users</a>
    <a href="../reports/index.php" class="nav-item"><span class="nav-icon">📈</span> Reports</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?=strtoupper(substr($_SESSION['user_name'],0,1))?></div>
      <div><div class="user-name"><?=htmlspecialchars($_SESSION['user_name'])?></div><div class="user-role"><?=htmlspecialchars($_SESSION['user_role'])?></div></div>
    </div>
    <a href="../logout.php" class="btn-logout">🚪 Sign Out</a>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div><h1>📋 Purchase Orders</h1><p>Manage restocking orders from suppliers</p></div>
    <button class="btn-primary" onclick="openModal()">➕ New Restock Order</button>
  </div>
  <div class="page-body">
    <?php if($msg==='received'):?><div class="alert alert-success">✅ Order marked as received — stock updated!</div><?php endif?>
    <?php if($msg==='saved'):?><div class="alert alert-success">✅ Purchase order created successfully.</div><?php endif?>
    <?php if($msg==='cancelled'):?><div class="alert alert-warning">⚠️ Order cancelled.</div><?php endif?>
    <?php if($msg==='error'):?><div class="alert alert-danger">❌ Something went wrong. Please try again.</div><?php endif?>

    <div class="card">
      <div class="card-header">
        <div class="card-title">All Purchase Orders</div>
        <span class="count-badge"><?=count($orders)?> orders</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>#PO</th><th>Supplier</th><th>Ordered By</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
            <?php if(empty($orders)):?>
            <tr><td colspan="8"><div class="empty-state"><div class="e-icon">📋</div><p>No purchase orders yet. Create your first restock order!</p></div></td></tr>
            <?php else: foreach($orders as $o):?>
            <tr>
              <td><strong>#<?=$o['po_id']?></strong></td>
              <td><?=htmlspecialchars($o['supplier_name'])?></td>
              <td style="color:var(--muted)"><?=htmlspecialchars($o['ordered_by_name'])?></td>
              <td style="text-align:center"><span style="background:var(--green-light);color:var(--green-mid);padding:2px 10px;border-radius:20px;font-size:12px;font-weight:600"><?=$o['item_count']?></span></td>
              <td><strong>RWF <?=number_format($o['total_amount'],0)?></strong></td>
              <td>
                <span class="status-badge status-<?=$o['status']?>">
                  <?=$o['status']==='pending'?'⏳':($o['status']==='received'?'✅':'❌')?> <?=ucfirst($o['status'])?>
                </span>
              </td>
              <td style="color:var(--muted)"><?=date('d M Y',strtotime($o['order_date']))?></td>
              <td>
                <div class="actions">
                  <?php if($o['status']==='pending'):?>
                    <button class="btn-sm btn-receive" onclick="if(confirm('Mark this order as received? Stock will be updated.'))window.location='?receive=<?=$o['po_id']?>'">✅ Receive</button>
                    <button class="btn-sm btn-cancel-sm" onclick="if(confirm('Cancel this order?'))window.location='?cancel=<?=$o['po_id']?>'">❌ Cancel</button>
                  <?php else:?>
                    <span style="color:var(--muted);font-size:12px"><?=$o['status']==='received'?'Received '.date('d M',strtotime($o['received_date']??$o['order_date'])):'—'?></span>
                  <?php endif?>
                </div>
              </td>
            </tr>
            <?php endforeach; endif?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- New Order Modal -->
<div class="modal-overlay" id="orderModal">
  <div class="modal">
    <div class="modal-title">
      📋 New Restock Order
      <button class="close-btn" onclick="closeModal()">✕ Close</button>
    </div>
    <form method="POST" action="add.php">
      <div class="form-group">
        <label>Supplier *</label>
        <select name="supplier_id" required>
          <option value="">— Select Supplier —</option>
          <?php
          $suppliers = $db->query("SELECT * FROM suppliers WHERE is_active=1 ORDER BY supplier_name")->fetchAll();
          foreach($suppliers as $s):?>
          <option value="<?=$s['supplier_id']?>"><?=htmlspecialchars($s['supplier_name'])?></option>
          <?php endforeach?>
        </select>
      </div>
      <div class="form-group">
        <label>Notes (optional)</label>
        <textarea name="notes" placeholder="Any special instructions…"></textarea>
      </div>

      <div class="items-section">
        <div class="items-title">📦 Products to Order</div>
        <div id="itemsContainer">
          <!-- Item rows added by JS -->
        </div>
        <button type="button" class="btn-add-item" onclick="addItemRow()">➕ Add Product</button>
      </div>

      <div class="order-total" id="orderTotal">Total: RWF 0</div>
      <button type="submit" class="btn-submit">📤 Submit Order</button>
    </form>
  </div>
</div>

<script>
const PRODUCTS = <?=json_encode($db->query("SELECT product_id,product_name,cost_price FROM products WHERE is_active=1 ORDER BY product_name")->fetchAll())?>;

let itemCount = 0;

function openModal() {
  document.getElementById('orderModal').classList.add('open');
  if (itemCount === 0) addItemRow();
}
function closeModal() {
  document.getElementById('orderModal').classList.remove('open');
}
document.getElementById('orderModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

function addItemRow() {
  const i = itemCount++;
  const opts = PRODUCTS.map(p =>
    `<option value="${p.product_id}" data-cost="${p.cost_price}">${p.product_name}</option>`
  ).join('');

  const row = document.createElement('div');
  row.className = 'order-item-row';
  row.id = 'item-row-' + i;
  row.innerHTML = `
    <select name="items[${i}][product_id]" required onchange="updateTotal()">
      <option value="">— Product —</option>${opts}
    </select>
    <input type="number" name="items[${i}][quantity]" placeholder="Qty" min="1" required oninput="updateTotal()" style="text-align:center"/>
    <input type="number" name="items[${i}][unit_cost]" placeholder="Unit Cost" min="0" step="1" required oninput="updateTotal()"/>
    <button type="button" class="btn-remove-item" onclick="removeItem('item-row-${i}')">×</button>
  `;
  document.getElementById('itemsContainer').appendChild(row);

  // Auto-fill cost when product selected
  row.querySelector('select').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const cost = opt.dataset.cost;
    if (cost) row.querySelector('input[name$="[unit_cost]"]').value = cost;
    updateTotal();
  });
}

function removeItem(rowId) {
  const row = document.getElementById(rowId);
  if (row) row.remove();
  updateTotal();
}

function updateTotal() {
  let total = 0;
  document.querySelectorAll('.order-item-row').forEach(row => {
    const qty  = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value) || 0;
    const cost = parseFloat(row.querySelector('input[name$="[unit_cost]"]')?.value) || 0;
    total += qty * cost;
  });
  document.getElementById('orderTotal').textContent = 'Total: RWF ' + Math.round(total).toLocaleString();
}
</script>
</body>
</html>
