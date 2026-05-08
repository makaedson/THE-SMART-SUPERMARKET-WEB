<?php
// ============================================================
//  Smart Supermarket — Sales History
//  Place at: smart_supermarket/sales/index.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'manager']);

$db = getDB();

// ── Filters ──────────────────────────────────────────────
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to']   ?? date('Y-m-d');
$search   = trim($_GET['search'] ?? '');

$where  = ["DATE(s.sale_date) BETWEEN :from AND :to"];
$params = [':from' => $dateFrom, ':to' => $dateTo];

if ($search !== '') {
    $where[]  = "(u.full_name LIKE :search OR c.full_name LIKE :search OR s.sale_id LIKE :search)";
    $params[':search'] = "%$search%";
}

$whereSQL = implode(' AND ', $where);

$sales = $db->prepare(
    "SELECT s.sale_id, s.sale_date, s.subtotal, s.total_amount,
            s.discount_amount, u.full_name AS cashier,
            COALESCE(c.full_name,'Walk-in') AS customer,
            p.payment_method, p.amount_paid, p.change_given,
            COUNT(si.sale_item_id) AS item_count
     FROM   sales s
     JOIN   users u ON s.cashier_id = u.user_id
     LEFT JOIN customers c ON s.customer_id = c.customer_id
     LEFT JOIN payments p ON s.sale_id = p.sale_id
     LEFT JOIN sale_items si ON s.sale_id = si.sale_id
     WHERE  $whereSQL
     GROUP  BY s.sale_id
     ORDER  BY s.sale_date DESC"
);
$sales->execute($params);
$sales = $sales->fetchAll();

// ── Summary stats ────────────────────────────────────────
$totalRevenue = array_sum(array_column($sales, 'total_amount'));
$totalTx      = count($sales);
$avgSale      = $totalTx > 0 ? $totalRevenue / $totalTx : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sales History — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--green-dark:#0a3d1f;--green-mid:#145a32;--green-accent:#27ae60;--green-light:#d5f5e3;--gold:#f0c040;--sidebar-w:250px;--bg:#f0f7f2;--white:#fff;--text:#1a2e22;--muted:#6b8f74;--border:#dceee3;--radius:14px;--shadow:0 2px 16px rgba(10,61,31,.08);--danger:#e74c3c}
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
    .page-body{padding:32px}
    /* Stats */
    .stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:28px}
    .stat-card{background:var(--white);border-radius:var(--radius);padding:22px 24px;box-shadow:var(--shadow);border:1px solid var(--border);display:flex;align-items:center;gap:16px}
    .stat-icon{width:50px;height:50px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0}
    .stat-icon.gold{background:#fef9e7}.stat-icon.green{background:var(--green-light)}.stat-icon.blue{background:#eaf4fb}
    .stat-value{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;color:var(--text)}
    .stat-label{font-size:12.5px;color:var(--muted);margin-top:3px}
    /* Filters */
    .filters-bar{display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap}
    .filters-bar input,.filters-bar select{padding:9px 14px;border:1px solid var(--border);border-radius:10px;font-size:13.5px;font-family:'DM Sans',sans-serif;outline:none;background:var(--white)}
    .filters-bar input:focus{border-color:var(--green-accent)}
    .search-wrap{position:relative;flex:1;min-width:180px}
    .search-wrap input{width:100%;padding-left:38px}
    .search-wrap .s-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px;opacity:.5;pointer-events:none}
    .btn-primary{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;background:var(--green-accent);color:#fff;border-radius:10px;font-size:13.5px;font-weight:600;border:none;cursor:pointer;transition:all .2s;text-decoration:none}
    .btn-primary:hover{background:#1e8449}
    /* Card */
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden}
    .card-header{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
    .card-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700}
    .count-badge{background:var(--green-light);color:var(--green-mid);font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px}
    .table-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:13.5px}
    thead th{padding:12px 18px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;background:#f7fbf8;border-bottom:1px solid var(--border)}
    tbody td{padding:13px 18px;border-bottom:1px solid var(--border)}
    tbody tr:last-child td{border-bottom:none}
    tbody tr:hover td{background:#f7fbf8;cursor:pointer}
    .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize}
    .badge-cash{background:#d5f5e3;color:#1e8449}
    .badge-card{background:#eaf4fb;color:#1a5276}
    .badge-mobile_money{background:#fef9e7;color:#9a6d00}
    .empty-state{padding:60px;text-align:center;color:var(--muted)}
    .empty-state .e-icon{font-size:48px;margin-bottom:12px}
    /* Modal */
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;z-index:1000}
    .modal-overlay.open{display:flex}
    .modal{background:#fff;border-radius:20px;width:100%;max-width:500px;padding:32px;box-shadow:0 30px 80px rgba(0,0,0,.3);max-height:90vh;overflow-y:auto}
    .modal h2{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;margin-bottom:20px;display:flex;align-items:center;gap:10px}
    .modal-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:13.5px}
    .modal-row:last-child{border-bottom:none}
    .modal-row .label{color:var(--muted)}
    .modal-total{font-family:'Syne',sans-serif;font-size:18px;font-weight:800;color:var(--green-dark);display:flex;justify-content:space-between;padding:12px 0 0;border-top:2px solid var(--border);margin-top:8px}
    .close-btn{float:right;background:var(--bg);border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:13px;font-weight:600;color:var(--muted)}
    .close-btn:hover{background:var(--border)}
    .item-line{display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px dashed var(--border)}
    .item-line:last-child{border-bottom:none}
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
    <a href="index.php" class="nav-item active"><span class="nav-icon">🧾</span> Sales History</a>
    <a href="../cashier/pos.php" class="nav-item"><span class="nav-icon">🖥️</span> POS Terminal</a>
    <a href="../customers/index.php" class="nav-item"><span class="nav-icon">👥</span> Customers</a>
    <div class="nav-label">Inventory</div>
    <a href="../suppliers/index.php" class="nav-item"><span class="nav-icon">🚚</span> Suppliers</a>
    <a href="../purchase_orders/index.php" class="nav-item"><span class="nav-icon">📋</span> Purchase Orders</a>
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
    <div><h1>🧾 Sales History</h1><p>View and filter all transactions</p></div>
    <a href="../cashier/pos.php" class="btn-primary">🖥️ Open POS</a>
  </div>
  <div class="page-body">

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon gold">💰</div>
        <div><div class="stat-value">RWF <?=number_format($totalRevenue,0)?></div><div class="stat-label">Total Revenue</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">🧾</div>
        <div><div class="stat-value"><?=number_format($totalTx)?></div><div class="stat-label">Transactions</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue">📊</div>
        <div><div class="stat-value">RWF <?=number_format($avgSale,0)?></div><div class="stat-label">Average Sale</div></div>
      </div>
    </div>

    <!-- Filters -->
    <form method="GET">
      <div class="filters-bar">
        <div class="search-wrap">
          <span class="s-icon">🔍</span>
          <input type="text" name="search" placeholder="Search cashier, customer, sale ID…" value="<?=htmlspecialchars($search)?>"/>
        </div>
        <input type="date" name="date_from" value="<?=htmlspecialchars($dateFrom)?>"/>
        <span style="color:var(--muted);font-size:13px">to</span>
        <input type="date" name="date_to" value="<?=htmlspecialchars($dateTo)?>"/>
        <button type="submit" class="btn-primary">🔍 Filter</button>
        <a href="index.php" style="color:var(--muted);font-size:13px;text-decoration:none">✕ Reset</a>
      </div>
    </form>

    <!-- Table -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Transactions</div>
        <span class="count-badge"><?=count($sales)?> records</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#Sale</th><th>Date & Time</th><th>Cashier</th><th>Customer</th>
              <th>Items</th><th>Payment</th><th>Total</th><th>Details</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($sales)):?>
            <tr><td colspan="8"><div class="empty-state"><div class="e-icon">🧾</div><p>No sales found for the selected period.</p></div></td></tr>
            <?php else: foreach($sales as $s):?>
            <tr onclick="viewSale(<?=$s['sale_id']?>)" title="Click to view details">
              <td><strong>#<?=$s['sale_id']?></strong></td>
              <td>
                <div><?=date('d M Y',strtotime($s['sale_date']))?></div>
                <div style="color:var(--muted);font-size:12px"><?=date('H:i:s',strtotime($s['sale_date']))?></div>
              </td>
              <td><?=htmlspecialchars($s['cashier'])?></td>
              <td><?=htmlspecialchars($s['customer'])?></td>
              <td style="text-align:center"><span style="background:var(--green-light);color:var(--green-mid);padding:2px 10px;border-radius:20px;font-size:12px;font-weight:600"><?=$s['item_count']?></span></td>
              <td><span class="badge badge-<?=$s['payment_method']??'cash'?>"><?=str_replace('_',' ',$s['payment_method']??'cash')?></span></td>
              <td><strong>RWF <?=number_format($s['total_amount'],0)?></strong></td>
              <td><button class="btn-primary" style="padding:5px 12px;font-size:12px" onclick="event.stopPropagation();viewSale(<?=$s['sale_id']?>)">View</button></td>
            </tr>
            <?php endforeach; endif?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Sale Detail Modal -->
<div class="modal-overlay" id="saleModal">
  <div class="modal">
    <button class="close-btn" onclick="closeModal()">✕ Close</button>
    <h2>🧾 Sale Details</h2>
    <div id="modalContent">Loading…</div>
  </div>
</div>

<script>
async function viewSale(id) {
  document.getElementById('saleModal').classList.add('open');
  document.getElementById('modalContent').innerHTML = '<p style="color:var(--muted);text-align:center;padding:20px">Loading…</p>';
  const res  = await fetch('view_sale.php?id=' + id);
  const html = await res.text();
  document.getElementById('modalContent').innerHTML = html;
}
function closeModal() {
  document.getElementById('saleModal').classList.remove('open');
}
document.getElementById('saleModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>
</body>
</html>
