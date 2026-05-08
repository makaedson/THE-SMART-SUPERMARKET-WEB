<?php
// ============================================================
//  Smart Supermarket — Manager Dashboard
//  Place at: smart_supermarket/manager/dashboard.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['manager']);

$db = getDB();

// ── Stats ────────────────────────────────────────────────
$todaySales  = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(sale_date)=CURDATE()")->fetchColumn();
$todayTx     = $db->query("SELECT COUNT(*) FROM sales WHERE DATE(sale_date)=CURDATE()")->fetchColumn();
$totalProducts = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$lowStock    = $db->query("SELECT COUNT(*) FROM vw_low_stock")->fetchColumn();
$pendingPOs  = $db->query("SELECT COUNT(*) FROM purchase_orders WHERE status='pending'")->fetchColumn();
$totalCustomers = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// ── Recent Sales ─────────────────────────────────────────
$recentSales = $db->query(
    "SELECT s.sale_id, u.full_name AS cashier,
            COALESCE(c.full_name,'Walk-in') AS customer,
            s.total_amount, s.sale_date, p.payment_method
     FROM   sales s
     JOIN   users u ON s.cashier_id=u.user_id
     LEFT JOIN customers c ON s.customer_id=c.customer_id
     LEFT JOIN payments p ON s.sale_id=p.sale_id
     ORDER  BY s.sale_date DESC LIMIT 6"
)->fetchAll();

// ── Low Stock ────────────────────────────────────────────
$lowStockProducts = $db->query("SELECT * FROM vw_low_stock LIMIT 6")->fetchAll();

// ── Top products today ───────────────────────────────────
$topToday = $db->query(
    "SELECT p.product_name, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue
     FROM sale_items si
     JOIN products p ON si.product_id=p.product_id
     JOIN sales s ON si.sale_id=s.sale_id
     WHERE DATE(s.sale_date)=CURDATE()
     GROUP BY si.product_id ORDER BY revenue DESC LIMIT 5"
)->fetchAll();

// ── Last 7 days revenue for mini chart ───────────────────
$daily = $db->query(
    "SELECT DATE(sale_date) AS day, COALESCE(SUM(total_amount),0) AS revenue
     FROM sales
     WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(sale_date) ORDER BY day ASC"
)->fetchAll();
$days = array_column($daily,'day');
$revs = array_column($daily,'revenue');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manager Dashboard — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
  <style>
    :root{
      --green-dark:#0a3d1f;--green-mid:#145a32;--green-accent:#27ae60;
      --green-light:#d5f5e3;--gold:#f0c040;--sidebar-w:250px;
      --bg:#f0f7f2;--white:#fff;--text:#1a2e22;--muted:#6b8f74;
      --border:#dceee3;--radius:14px;--shadow:0 2px 16px rgba(10,61,31,.08);
      --danger:#e74c3c;--warning:#f39c12;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}

    /* ── Sidebar ── */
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
    .user-name{font-size:13px;font-weight:600;color:#fff}
    .user-role{font-size:11px;color:var(--gold)}
    .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:9px 14px;background:rgba(231,76,60,.15);border:1px solid rgba(231,76,60,.25);border-radius:8px;color:#f1948a;font-size:13px;cursor:pointer;text-decoration:none;transition:all .2s}
    .btn-logout:hover{background:rgba(231,76,60,.25);color:#fff}

    /* ── Main ── */
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:16px 32px;display:flex;align-items:center;justify-content:space-between}
    .topbar h1{font-family:'Syne',sans-serif;font-size:22px;font-weight:800}
    .topbar p{font-size:13px;color:var(--muted);margin-top:2px}
    .topbar-right{display:flex;align-items:center;gap:12px}
    .badge-alert{background:var(--danger);color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px;display:flex;align-items:center;gap:5px}
    .badge-warning{background:var(--warning);color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px}
    .date-chip{background:var(--green-light);color:var(--green-mid);font-size:12px;font-weight:600;padding:6px 14px;border-radius:20px}
    .btn-primary{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;background:var(--green-accent);color:#fff;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600;transition:all .2s;border:none;cursor:pointer}
    .btn-primary:hover{background:#1e8449;transform:translateY(-1px)}

    .page-body{padding:32px;flex:1}

    /* ── Stats ── */
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;margin-bottom:28px}
    .stat-card{background:var(--white);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow);border:1px solid var(--border);display:flex;align-items:center;gap:16px;transition:transform .2s,box-shadow .2s}
    .stat-card:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(10,61,31,.12)}
    .stat-icon{width:50px;height:50px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0}
    .stat-icon.gold{background:#fef9e7}.stat-icon.green{background:var(--green-light)}
    .stat-icon.blue{background:#eaf4fb}.stat-icon.red{background:#fdedec}
    .stat-icon.orange{background:#fef3e7}.stat-icon.purple{background:#f5eef8}
    .stat-value{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;color:var(--text);line-height:1}
    .stat-label{font-size:12px;color:var(--muted);margin-top:4px}

    /* ── Grid layouts ── */
    .content-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px}
    .content-grid-3{display:grid;grid-template-columns:1fr 340px;gap:24px}

    /* ── Card ── */
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden}
    .card-header{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
    .card-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:700}
    .card-link{font-size:13px;color:var(--green-accent);text-decoration:none;font-weight:500}
    .card-link:hover{text-decoration:underline}

    /* ── Table ── */
    .table-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:13px}
    thead th{padding:11px 18px;text-align:left;font-size:10.5px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;background:#f7fbf8;border-bottom:1px solid var(--border)}
    tbody td{padding:12px 18px;border-bottom:1px solid var(--border)}
    tbody tr:last-child td{border-bottom:none}
    tbody tr:hover td{background:#f7fbf8}
    .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize}
    .badge-cash{background:#d5f5e3;color:#1e8449}
    .badge-card{background:#eaf4fb;color:#1a5276}
    .badge-mobile_money{background:#fef9e7;color:#9a6d00}

    /* ── Quick Actions ── */
    .quick-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:18px}
    .action-btn{display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px 10px;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius);text-decoration:none;color:var(--text);font-size:12.5px;font-weight:600;text-align:center;transition:all .2s}
    .action-btn:hover{background:var(--green-dark);color:#fff;border-color:var(--green-dark);transform:translateY(-2px)}
    .action-btn .ab-icon{font-size:22px}

    /* ── Stock list ── */
    .stock-list{padding:4px 0}
    .stock-item{display:flex;align-items:center;padding:12px 20px;border-bottom:1px solid var(--border);gap:12px}
    .stock-item:last-child{border-bottom:none}
    .stock-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0}
    .stock-dot.critical{background:var(--danger);box-shadow:0 0 6px var(--danger)}
    .stock-dot.low{background:var(--warning);box-shadow:0 0 6px var(--warning)}
    .stock-name{font-size:13px;font-weight:500;flex:1}
    .stock-qty{font-family:'Syne',sans-serif;font-size:13px;font-weight:700;color:var(--danger)}
    .stock-reorder{font-size:11px;color:var(--muted)}

    /* ── Top products ── */
    .prod-rank{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:6px;background:var(--green-light);color:var(--green-mid);font-size:11px;font-weight:800}
    .prod-rank.r1{background:#fef9e7;color:#9a6d00}

    /* ── Chart ── */
    .chart-wrap{padding:20px}
  </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🛒</div>
    <div class="brand-text">Smart<br/><span>Supermarket</span></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item active"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="../products/index.php" class="nav-item"><span class="nav-icon">📦</span> Products</a>
    <a href="../categories/index.php" class="nav-item"><span class="nav-icon">🏷️</span> Categories</a>
    <div class="nav-label">Sales</div>
    <a href="../sales/index.php" class="nav-item"><span class="nav-icon">🧾</span> Sales History</a>
    <a href="../cashier/pos.php" class="nav-item"><span class="nav-icon">🖥️</span> POS Terminal</a>
    <a href="../customers/index.php" class="nav-item"><span class="nav-icon">👥</span> Customers</a>
    <div class="nav-label">Inventory</div>
    <a href="../suppliers/index.php" class="nav-item"><span class="nav-icon">🚚</span> Suppliers</a>
    <a href="../purchase_orders/index.php" class="nav-item"><span class="nav-icon">📋</span> Purchase Orders</a>
    <div class="nav-label">Reports</div>
    <a href="../reports/index.php" class="nav-item"><span class="nav-icon">📈</span> Reports</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
        <div class="user-role"><?= htmlspecialchars($_SESSION['user_role']) ?></div>
      </div>
    </div>
    <a href="../logout.php" class="btn-logout">🚪 Sign Out</a>
  </div>
</aside>

<!-- MAIN -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div>
      <h1>📊 Manager Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! Here's today's overview.</p>
    </div>
    <div class="topbar-right">
      <?php if($lowStock > 0):?>
        <div class="badge-alert">⚠️ <?= $lowStock ?> Low Stock</div>
      <?php endif?>
      <?php if($pendingPOs > 0):?>
        <div class="badge-warning">📋 <?= $pendingPOs ?> Pending Orders</div>
      <?php endif?>
      <div class="date-chip">📅 <?= date('D, d M Y') ?></div>
      <a href="../cashier/pos.php" class="btn-primary">🖥️ Open POS</a>
    </div>
  </div>

  <div class="page-body">

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon gold">💰</div>
        <div>
          <div class="stat-value">RWF <?= number_format($todaySales,0) ?></div>
          <div class="stat-label">Today's Revenue</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">🧾</div>
        <div>
          <div class="stat-value"><?= number_format($todayTx) ?></div>
          <div class="stat-label">Today's Transactions</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue">📦</div>
        <div>
          <div class="stat-value"><?= number_format($totalProducts) ?></div>
          <div class="stat-label">Active Products</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">⚠️</div>
        <div>
          <div class="stat-value"><?= number_format($lowStock) ?></div>
          <div class="stat-label">Low Stock Alerts</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange">📋</div>
        <div>
          <div class="stat-value"><?= number_format($pendingPOs) ?></div>
          <div class="stat-label">Pending PO's</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple">👥</div>
        <div>
          <div class="stat-value"><?= number_format($totalCustomers) ?></div>
          <div class="stat-label">Customers</div>
        </div>
      </div>
    </div>

    <!-- Revenue Chart + Quick Actions -->
    <div class="content-grid" style="margin-bottom:24px">
      <div class="card">
        <div class="card-header">
          <div class="card-title">📅 Last 7 Days Revenue</div>
          <a href="../reports/index.php" class="card-link">Full report →</a>
        </div>
        <div class="chart-wrap">
          <canvas id="revenueChart" height="130"></canvas>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
        <div class="quick-actions">
          <a href="../cashier/pos.php" class="action-btn">
            <span class="ab-icon">🖥️</span> New Sale
          </a>
          <a href="../products/add.php" class="action-btn">
            <span class="ab-icon">➕</span> Add Product
          </a>
          <a href="../purchase_orders/index.php" class="action-btn">
            <span class="ab-icon">📋</span> Restock Order
          </a>
          <a href="../customers/index.php" class="action-btn">
            <span class="ab-icon">👥</span> Customers
          </a>
          <a href="../sales/index.php" class="action-btn">
            <span class="ab-icon">🧾</span> Sales History
          </a>
          <a href="../reports/index.php" class="action-btn">
            <span class="ab-icon">📈</span> Reports
          </a>
        </div>
      </div>
    </div>

    <!-- Recent Sales + Low Stock -->
    <div class="content-grid-3">

      <!-- Recent Sales -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🧾 Recent Sales</div>
          <a href="../sales/index.php" class="card-link">View all →</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>#</th><th>Cashier</th><th>Customer</th><th>Payment</th><th>Amount</th><th>Time</th></tr>
            </thead>
            <tbody>
              <?php if(empty($recentSales)):?>
                <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--muted)">No sales yet today.</td></tr>
              <?php else: foreach($recentSales as $s):?>
              <tr>
                <td><strong>#<?=$s['sale_id']?></strong></td>
                <td><?=htmlspecialchars($s['cashier'])?></td>
                <td style="color:var(--muted)"><?=htmlspecialchars($s['customer'])?></td>
                <td><span class="badge badge-<?=$s['payment_method']??'cash'?>"><?=str_replace('_',' ',$s['payment_method']??'cash')?></span></td>
                <td><strong>RWF <?=number_format($s['total_amount'],0)?></strong></td>
                <td style="color:var(--muted)"><?=date('H:i',strtotime($s['sale_date']))?></td>
              </tr>
              <?php endforeach; endif?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right Column -->
      <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Low Stock -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">⚠️ Low Stock</div>
            <a href="../purchase_orders/index.php" class="card-link">Restock →</a>
          </div>
          <div class="stock-list">
            <?php if(empty($lowStockProducts)):?>
              <div style="padding:20px;text-align:center;color:var(--muted);font-size:13px">✅ All products well stocked!</div>
            <?php else: foreach($lowStockProducts as $p):?>
            <div class="stock-item">
              <div class="stock-dot <?=$p['stock_quantity']==0?'critical':'low'?>"></div>
              <div style="flex:1;min-width:0">
                <div class="stock-name"><?=htmlspecialchars($p['product_name'])?></div>
                <div class="stock-reorder">Reorder at: <?=$p['reorder_level']?> units</div>
              </div>
              <div class="stock-qty"><?=$p['stock_quantity']?> left</div>
            </div>
            <?php endforeach; endif?>
          </div>
        </div>

        <!-- Top Products Today -->
        <div class="card">
          <div class="card-header"><div class="card-title">🏆 Top Products Today</div></div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Product</th><th>Revenue</th></tr></thead>
              <tbody>
                <?php if(empty($topToday)):?>
                  <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--muted)">No sales yet.</td></tr>
                <?php else: foreach($topToday as $i=>$p):?>
                <tr>
                  <td><span class="prod-rank <?=$i===0?'r1':''?>"><?=$i+1?></span></td>
                  <td><?=htmlspecialchars($p['product_name'])?></td>
                  <td><strong>RWF <?=number_format($p['revenue'],0)?></strong></td>
                </tr>
                <?php endforeach; endif?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<script>
new Chart(document.getElementById('revenueChart'), {
  type: 'bar',
  data: {
    labels: <?=json_encode(array_map(fn($d)=>date('D d M',strtotime($d)),$days))?>,
    datasets:[{
      label:'Revenue (RWF)',
      data: <?=json_encode(array_map('floatval',$revs))?>,
      backgroundColor:'#27ae60cc',
      borderColor:'#27ae60',
      borderWidth:2,
      borderRadius:8,
    }]
  },
  options:{
    responsive:true,
    plugins:{legend:{display:false}},
    scales:{
      y:{grid:{color:'rgba(0,0,0,0.05)'},ticks:{callback:v=>'RWF '+v.toLocaleString()}},
      x:{grid:{display:false}}
    }
  }
});
</script>
</body>
</html>
