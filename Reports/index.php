<?php
// ============================================================
//  Smart Supermarket — Reports
//  Place at: smart_supermarket/reports/index.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin','manager']);

$db = getDB();

// ── Last 7 days sales ────────────────────────────────────
$daily = $db->query(
    "SELECT DATE(sale_date) AS day,
            COUNT(*) AS tx,
            SUM(total_amount) AS revenue
     FROM sales
     WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(sale_date)
     ORDER BY day ASC"
)->fetchAll();

// ── Top 5 products ───────────────────────────────────────
$topProducts = $db->query(
    "SELECT p.product_name, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue
     FROM sale_items si JOIN products p ON si.product_id=p.product_id
     GROUP BY si.product_id ORDER BY revenue DESC LIMIT 5"
)->fetchAll();

// ── Payment method breakdown ─────────────────────────────
$payBreakdown = $db->query(
    "SELECT payment_method, COUNT(*) AS count, SUM(amount_paid) AS total
     FROM payments GROUP BY payment_method"
)->fetchAll();

// ── Monthly summary ──────────────────────────────────────
$monthly = $db->query(
    "SELECT DATE_FORMAT(sale_date,'%Y-%m') AS month,
            COUNT(*) AS tx, SUM(total_amount) AS revenue
     FROM sales
     WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(sale_date,'%Y-%m')
     ORDER BY month ASC"
)->fetchAll();

// ── Overall totals ───────────────────────────────────────
$totalRevenue  = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM sales")->fetchColumn();
$totalSales    = $db->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$totalProducts = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$totalCustomers= $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// Prepare chart data
$days    = array_column($daily, 'day');
$revs    = array_column($daily, 'revenue');
$mLabels = array_map(fn($r) => date('M Y', strtotime($r['month'].'-01')), $monthly);
$mRevs   = array_column($monthly, 'revenue');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reports — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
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
    .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:28px}
    .stat-card{background:var(--white);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow);border:1px solid var(--border);display:flex;align-items:center;gap:14px}
    .stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .stat-icon.gold{background:#fef9e7}.stat-icon.green{background:var(--green-light)}.stat-icon.blue{background:#eaf4fb}.stat-icon.purple{background:#f5eef8}
    .stat-value{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;color:var(--text);line-height:1}
    .stat-label{font-size:12px;color:var(--muted);margin-top:4px}
    .charts-grid{display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px}
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden}
    .card-header{padding:18px 24px;border-bottom:1px solid var(--border)}
    .card-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700}
    .card-body{padding:24px}
    .bottom-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px}
    table{width:100%;border-collapse:collapse;font-size:13.5px}
    thead th{padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;background:#f7fbf8;border-bottom:1px solid var(--border)}
    tbody td{padding:12px 16px;border-bottom:1px solid var(--border)}
    tbody tr:last-child td{border-bottom:none}
    tbody tr:hover td{background:#f7fbf8}
    .rank{width:24px;height:24px;border-radius:6px;background:var(--green-light);color:var(--green-mid);display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800}
    .rank.r1{background:#fef9e7;color:#9a6d00}
    .pay-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border)}
    .pay-row:last-child{border-bottom:none}
    .pay-bar-wrap{flex:1;background:var(--bg);border-radius:20px;height:8px;overflow:hidden}
    .pay-bar{height:100%;border-radius:20px;background:var(--green-accent);transition:width .5s}
    .pay-label{font-size:13px;font-weight:600;text-transform:capitalize;min-width:110px}
    .pay-val{font-family:'Syne',sans-serif;font-size:13px;font-weight:700;min-width:80px;text-align:right}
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
    <a href="../purchase_orders/index.php" class="nav-item"><span class="nav-icon">📋</span> Purchase Orders</a>
    <div class="nav-label">Admin</div>
    <a href="../users/index.php" class="nav-item"><span class="nav-icon">👤</span> Users</a>
    <a href="index.php" class="nav-item active"><span class="nav-icon">📈</span> Reports</a>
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
  <div class="topbar"><div><h1>📈 Reports & Analytics</h1><p>Business performance overview</p></div></div>
  <div class="page-body">

    <!-- KPI Stats -->
    <div class="stats-grid">
      <div class="stat-card"><div class="stat-icon gold">💰</div><div><div class="stat-value">RWF <?=number_format($totalRevenue,0)?></div><div class="stat-label">Total Revenue (All Time)</div></div></div>
      <div class="stat-card"><div class="stat-icon green">🧾</div><div><div class="stat-value"><?=number_format($totalSales)?></div><div class="stat-label">Total Transactions</div></div></div>
      <div class="stat-card"><div class="stat-icon blue">📦</div><div><div class="stat-value"><?=number_format($totalProducts)?></div><div class="stat-label">Active Products</div></div></div>
      <div class="stat-card"><div class="stat-icon purple">👥</div><div><div class="stat-value"><?=number_format($totalCustomers)?></div><div class="stat-label">Loyalty Customers</div></div></div>
    </div>

    <!-- Charts Row -->
    <div class="charts-grid">
      <div class="card">
        <div class="card-header"><div class="card-title">📅 Last 7 Days Revenue</div></div>
        <div class="card-body"><canvas id="dailyChart" height="120"></canvas></div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title">💳 Payment Methods</div></div>
        <div class="card-body">
          <?php
          $payTotal = array_sum(array_column($payBreakdown,'total')) ?: 1;
          foreach($payBreakdown as $p):
            $pct = round($p['total']/$payTotal*100);
          ?>
          <div class="pay-row">
            <span class="pay-label"><?=str_replace('_',' ',$p['payment_method'])?></span>
            <div class="pay-bar-wrap"><div class="pay-bar" style="width:<?=$pct?>%"></div></div>
            <span class="pay-val"><?=$pct?>%</span>
          </div>
          <?php endforeach?>
          <?php if(empty($payBreakdown)):?><p style="color:var(--muted);text-align:center;padding:20px">No payment data yet.</p><?php endif?>
        </div>
      </div>
    </div>

    <!-- Bottom Row -->
    <div class="bottom-grid">
      <div class="card">
        <div class="card-header"><div class="card-title">🏆 Top 5 Products</div></div>
        <table>
          <thead><tr><th>#</th><th>Product</th><th>Units</th><th>Revenue</th></tr></thead>
          <tbody>
            <?php if(empty($topProducts)):?>
            <tr><td colspan="4" style="text-align:center;padding:30px;color:var(--muted)">No sales data yet.</td></tr>
            <?php else: foreach($topProducts as $i=>$p):?>
            <tr>
              <td><span class="rank <?=$i===0?'r1':''?>"><?=$i+1?></span></td>
              <td><strong><?=htmlspecialchars($p['product_name'])?></strong></td>
              <td><?=number_format($p['units'])?> units</td>
              <td><strong>RWF <?=number_format($p['revenue'],0)?></strong></td>
            </tr>
            <?php endforeach; endif?>
          </tbody>
        </table>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title">📆 Monthly Revenue</div></div>
        <div class="card-body"><canvas id="monthlyChart" height="200"></canvas></div>
      </div>
    </div>
  </div>
</div>

<script>
const green = '#27ae60';
const gold  = '#f0c040';
const gridColor = 'rgba(0,0,0,0.05)';

// Daily chart
new Chart(document.getElementById('dailyChart'), {
  type: 'bar',
  data: {
    labels: <?=json_encode(array_map(fn($d)=>date('D d M',strtotime($d)),$days))?>,
    datasets:[{
      label:'Revenue (RWF)',
      data: <?=json_encode(array_map('floatval',$revs))?>,
      backgroundColor: green + 'cc',
      borderColor: green,
      borderWidth:2,
      borderRadius:8,
    }]
  },
  options:{
    responsive:true,
    plugins:{legend:{display:false}},
    scales:{
      y:{grid:{color:gridColor},ticks:{callback:v=>'RWF '+v.toLocaleString()}},
      x:{grid:{display:false}}
    }
  }
});

// Monthly chart
new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: {
    labels: <?=json_encode($mLabels)?>,
    datasets:[{
      label:'Revenue',
      data: <?=json_encode(array_map('floatval',$mRevs))?>,
      borderColor: gold,
      backgroundColor: gold+'22',
      borderWidth:3,
      pointBackgroundColor: gold,
      pointRadius:5,
      tension:0.4,
      fill:true,
    }]
  },
  options:{
    responsive:true,
    plugins:{legend:{display:false}},
    scales:{
      y:{grid:{color:gridColor},ticks:{callback:v=>'RWF '+v.toLocaleString()}},
      x:{grid:{display:false}}
    }
  }
});
</script>
</body>
</html>
