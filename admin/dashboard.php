<?php
// ============================================================
//  Smart Supermarket — Admin Dashboard
//  Place at: smart_supermarket/admin/dashboard.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin']);

$db = getDB();

// ── Stats ────────────────────────────────────────────────
$totalProducts  = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$totalUsers     = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
$totalCustomers = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$lowStock       = $db->query("SELECT COUNT(*) FROM vw_low_stock")->fetchColumn();

$todaySales     = $db->query(
    "SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(sale_date)=CURDATE()"
)->fetchColumn();

$todayTx        = $db->query(
    "SELECT COUNT(*) FROM sales WHERE DATE(sale_date)=CURDATE()"
)->fetchColumn();

// ── Recent Sales ─────────────────────────────────────────
$recentSales = $db->query(
    "SELECT s.sale_id, u.full_name AS cashier, 
            COALESCE(c.full_name,'Walk-in') AS customer,
            s.total_amount, s.sale_date,
            p.payment_method
     FROM   sales s
     JOIN   users u ON s.cashier_id = u.user_id
     LEFT JOIN customers c ON s.customer_id = c.customer_id
     LEFT JOIN payments p ON s.sale_id = p.sale_id
     ORDER  BY s.sale_date DESC
     LIMIT  8"
)->fetchAll();

// ── Low Stock Products ───────────────────────────────────
$lowStockProducts = $db->query(
    "SELECT * FROM vw_low_stock LIMIT 5"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --green-dark:   #0a3d1f;
      --green-mid:    #145a32;
      --green-accent: #27ae60;
      --green-light:  #d5f5e3;
      --gold:         #f0c040;
      --sidebar-w:    250px;
      --bg:           #f0f7f2;
      --white:        #ffffff;
      --text:         #1a2e22;
      --muted:        #6b8f74;
      --border:       #dceee3;
      --radius:       14px;
      --shadow:       0 2px 16px rgba(10,61,31,0.08);
      --danger:       #e74c3c;
      --warning:      #f39c12;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--bg);
      color: var(--text);
      display: flex;
      min-height: 100vh;
    }

    /* ── Sidebar ── */
    .sidebar {
      width: var(--sidebar-w);
      background: var(--green-dark);
      min-height: 100vh;
      position: fixed;
      top: 0; left: 0;
      display: flex;
      flex-direction: column;
      z-index: 100;
    }

    .sidebar-brand {
      padding: 28px 24px 20px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
      display: flex; align-items: center; gap: 12px;
    }
    .brand-icon {
      width: 40px; height: 40px;
      background: var(--gold);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 20px;
    }
    .brand-text {
      font-family: 'Syne', sans-serif;
      font-size: 15px; font-weight: 800;
      color: #fff; line-height: 1.2;
    }
    .brand-text span { color: var(--gold); }

    .sidebar-nav { padding: 20px 0; flex: 1; }
    .nav-label {
      font-size: 10px; font-weight: 600;
      color: rgba(255,255,255,0.3);
      letter-spacing: 1.5px;
      padding: 12px 24px 6px;
      text-transform: uppercase;
    }

    .nav-item {
      display: flex; align-items: center; gap: 12px;
      padding: 11px 24px;
      color: rgba(255,255,255,0.6);
      text-decoration: none;
      font-size: 14px; font-weight: 500;
      transition: all 0.2s;
      border-left: 3px solid transparent;
    }
    .nav-item:hover {
      color: #fff;
      background: rgba(255,255,255,0.06);
    }
    .nav-item.active {
      color: #fff;
      background: rgba(39,174,96,0.15);
      border-left-color: var(--green-accent);
    }
    .nav-item .nav-icon { font-size: 18px; width: 22px; text-align: center; }

    .sidebar-footer {
      padding: 20px 24px;
      border-top: 1px solid rgba(255,255,255,0.08);
    }
    .user-info {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 14px;
    }
    .user-avatar {
      width: 36px; height: 36px;
      background: var(--green-accent);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-weight: 700; color: #fff; font-size: 14px;
    }
    .user-details { flex: 1; min-width: 0; }
    .user-name {
      font-size: 13px; font-weight: 600; color: #fff;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .user-role {
      font-size: 11px; color: var(--gold);
      text-transform: capitalize;
    }
    .btn-logout {
      display: flex; align-items: center; gap: 8px;
      width: 100%; padding: 9px 14px;
      background: rgba(231,76,60,0.15);
      border: 1px solid rgba(231,76,60,0.25);
      border-radius: 8px;
      color: #f1948a; font-size: 13px; font-weight: 500;
      cursor: pointer; text-decoration: none;
      transition: all 0.2s;
    }
    .btn-logout:hover { background: rgba(231,76,60,0.25); color: #fff; }

    /* ── Main Content ── */
    .main {
      margin-left: var(--sidebar-w);
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    /* ── Top Bar ── */
    .topbar {
      background: var(--white);
      border-bottom: 1px solid var(--border);
      padding: 16px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .topbar-title h1 {
      font-family: 'Syne', sans-serif;
      font-size: 22px; font-weight: 800;
      color: var(--text);
    }
    .topbar-title p { font-size: 13px; color: var(--muted); margin-top: 2px; }

    .topbar-right { display: flex; align-items: center; gap: 12px; }
    .badge-alert {
      background: var(--danger);
      color: #fff; font-size: 11px; font-weight: 700;
      padding: 4px 10px; border-radius: 20px;
      display: flex; align-items: center; gap: 5px;
    }
    .date-chip {
      background: var(--green-light);
      color: var(--green-mid);
      font-size: 12px; font-weight: 600;
      padding: 6px 14px; border-radius: 20px;
    }

    /* ── Page Body ── */
    .page-body { padding: 32px; flex: 1; }

    /* ── Stats Grid ── */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-bottom: 32px;
    }

    .stat-card {
      background: var(--white);
      border-radius: var(--radius);
      padding: 24px;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 18px;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .stat-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 28px rgba(10,61,31,0.12);
    }
    .stat-icon {
      width: 54px; height: 54px;
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 26px; flex-shrink: 0;
    }
    .stat-icon.green  { background: #d5f5e3; }
    .stat-icon.gold   { background: #fef9e7; }
    .stat-icon.blue   { background: #eaf4fb; }
    .stat-icon.red    { background: #fdedec; }
    .stat-icon.purple { background: #f5eef8; }

    .stat-info { min-width: 0; }
    .stat-value {
      font-family: 'Syne', sans-serif;
      font-size: 26px; font-weight: 800;
      color: var(--text); line-height: 1;
    }
    .stat-label {
      font-size: 12.5px; color: var(--muted);
      margin-top: 4px; font-weight: 500;
    }

    /* ── Content Grid ── */
    .content-grid {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 24px;
    }

    /* ── Card ── */
    .card {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
      overflow: hidden;
    }
    .card-header {
      padding: 20px 24px 16px;
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .card-title {
      font-family: 'Syne', sans-serif;
      font-size: 16px; font-weight: 700; color: var(--text);
    }
    .card-link {
      font-size: 13px; color: var(--green-accent);
      text-decoration: none; font-weight: 500;
    }
    .card-link:hover { text-decoration: underline; }

    /* ── Table ── */
    .table-wrap { overflow-x: auto; }
    table {
      width: 100%; border-collapse: collapse;
      font-size: 13.5px;
    }
    thead th {
      padding: 12px 20px;
      text-align: left;
      font-size: 11px; font-weight: 700;
      color: var(--muted);
      text-transform: uppercase; letter-spacing: 0.8px;
      background: #f7fbf8;
      border-bottom: 1px solid var(--border);
    }
    tbody td {
      padding: 14px 20px;
      border-bottom: 1px solid var(--border);
      color: var(--text);
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover td { background: #f7fbf8; }

    .badge {
      display: inline-flex; align-items: center;
      padding: 3px 10px; border-radius: 20px;
      font-size: 11px; font-weight: 600;
      text-transform: capitalize;
    }
    .badge-cash        { background: #d5f5e3; color: #1e8449; }
    .badge-card        { background: #eaf4fb; color: #1a5276; }
    .badge-mobile_money{ background: #fef9e7; color: #9a6d00; }

    /* ── Low Stock List ── */
    .stock-list { padding: 8px 0; }
    .stock-item {
      display: flex; align-items: center;
      padding: 14px 24px;
      border-bottom: 1px solid var(--border);
      gap: 14px;
    }
    .stock-item:last-child { border-bottom: none; }
    .stock-dot {
      width: 10px; height: 10px; border-radius: 50%;
      flex-shrink: 0;
    }
    .stock-dot.critical { background: var(--danger); box-shadow: 0 0 6px var(--danger); }
    .stock-dot.low      { background: var(--warning); box-shadow: 0 0 6px var(--warning); }

    .stock-name { font-size: 13.5px; font-weight: 500; flex: 1; }
    .stock-qty  {
      font-family: 'Syne', sans-serif;
      font-size: 14px; font-weight: 700;
      color: var(--danger);
    }
    .stock-reorder { font-size: 11px; color: var(--muted); }

    /* ── Quick Actions ── */
    .quick-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      padding: 20px 24px;
    }
    .action-btn {
      display: flex; flex-direction: column; align-items: center;
      gap: 8px; padding: 18px 12px;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      text-decoration: none; color: var(--text);
      font-size: 12.5px; font-weight: 600;
      text-align: center;
      transition: all 0.2s;
    }
    .action-btn:hover {
      background: var(--green-dark);
      color: #fff;
      border-color: var(--green-dark);
      transform: translateY(-2px);
    }
    .action-btn .ab-icon { font-size: 24px; }
  </style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🛒</div>
    <div class="brand-text">Smart<br/><span>Supermarket</span></div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item active">
      <span class="nav-icon">📊</span> Dashboard
    </a>
    <a href="../products/index.php" class="nav-item">
      <span class="nav-icon">📦</span> Products
    </a>
    <a href="../categories/index.php" class="nav-item">
      <span class="nav-icon">🏷️</span> Categories
    </a>

    <div class="nav-label">Sales</div>
    <a href="../sales/index.php" class="nav-item">
      <span class="nav-icon">🧾</span> Sales History
    </a>
    <a href="../cashier/pos.php" class="nav-item">
      <span class="nav-icon">🖥️</span> POS Terminal
    </a>
    <a href="../customers/index.php" class="nav-item">
      <span class="nav-icon">👥</span> Customers
    </a>

    <div class="nav-label">Inventory</div>
    <a href="../suppliers/index.php" class="nav-item">
      <span class="nav-icon">🚚</span> Suppliers
    </a>
    <a href="../purchase_orders/index.php" class="nav-item">
      <span class="nav-icon">📋</span> Purchase Orders
    </a>

    <div class="nav-label">Admin</div>
    <a href="../users/index.php" class="nav-item">
      <span class="nav-icon">👤</span> Users
    </a>
    <a href="../reports/index.php" class="nav-item">
      <span class="nav-icon">📈</span> Reports
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
      <div class="user-details">
        <div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
        <div class="user-role"><?= htmlspecialchars($_SESSION['user_role']) ?></div>
      </div>
    </div>
    <a href="../logout.php" class="btn-logout">🚪 Sign Out</a>
  </div>
</aside>

<!-- ── MAIN ── -->
<div class="main">

  <!-- Top Bar -->
  <div class="topbar">
    <div class="topbar-title">
      <h1>Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</p>
    </div>
    <div class="topbar-right">
      <?php if ($lowStock > 0): ?>
        <div class="badge-alert">⚠️ <?= $lowStock ?> Low Stock</div>
      <?php endif; ?>
      <div class="date-chip">📅 <?= date('D, d M Y') ?></div>
    </div>
  </div>

  <!-- Page Body -->
  <div class="page-body">

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon gold">💰</div>
        <div class="stat-info">
          <div class="stat-value">RWF <?= number_format($todaySales, 0) ?></div>
          <div class="stat-label">Today's Revenue</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">🧾</div>
        <div class="stat-info">
          <div class="stat-value"><?= number_format($todayTx) ?></div>
          <div class="stat-label">Today's Transactions</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue">📦</div>
        <div class="stat-info">
          <div class="stat-value"><?= number_format($totalProducts) ?></div>
          <div class="stat-label">Active Products</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple">👥</div>
        <div class="stat-info">
          <div class="stat-value"><?= number_format($totalCustomers) ?></div>
          <div class="stat-label">Registered Customers</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">⚠️</div>
        <div class="stat-info">
          <div class="stat-value"><?= number_format($lowStock) ?></div>
          <div class="stat-label">Low Stock Alerts</div>
        </div>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid">

      <!-- Recent Sales Table -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">Recent Sales</div>
          <a href="../sales/index.php" class="card-link">View all →</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#ID</th>
                <th>Cashier</th>
                <th>Customer</th>
                <th>Payment</th>
                <th>Amount</th>
                <th>Time</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentSales)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:32px;">No sales recorded yet.</td></tr>
              <?php else: ?>
                <?php foreach ($recentSales as $sale): ?>
                <tr>
                  <td><strong>#<?= $sale['sale_id'] ?></strong></td>
                  <td><?= htmlspecialchars($sale['cashier']) ?></td>
                  <td><?= htmlspecialchars($sale['customer']) ?></td>
                  <td>
                    <span class="badge badge-<?= $sale['payment_method'] ?? 'cash' ?>">
                      <?= str_replace('_', ' ', $sale['payment_method'] ?? 'cash') ?>
                    </span>
                  </td>
                  <td><strong>RWF <?= number_format($sale['total_amount'], 0) ?></strong></td>
                  <td style="color:var(--muted)"><?= date('H:i', strtotime($sale['sale_date'])) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right Column -->
      <div style="display:flex;flex-direction:column;gap:24px;">

        <!-- Quick Actions -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Quick Actions</div>
          </div>
          <div class="quick-actions">
            <a href="../cashier/pos.php" class="action-btn">
              <span class="ab-icon">🖥️</span> New Sale
            </a>
            <a href="../products/add.php" class="action-btn">
              <span class="ab-icon">➕</span> Add Product
            </a>
            <a href="../purchase_orders/add.php" class="action-btn">
              <span class="ab-icon">📋</span> Restock Order
            </a>
            <a href="../users/add.php" class="action-btn">
              <span class="ab-icon">👤</span> Add User
            </a>
            <a href="../reports/index.php" class="action-btn">
              <span class="ab-icon">📈</span> Reports
            </a>
            <a href="../customers/add.php" class="action-btn">
              <span class="ab-icon">👥</span> Add Customer
            </a>
          </div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">⚠️ Low Stock</div>
            <a href="../products/index.php?filter=low_stock" class="card-link">View all →</a>
          </div>
          <div class="stock-list">
            <?php if (empty($lowStockProducts)): ?>
              <div style="padding:24px;text-align:center;color:var(--muted);font-size:13px;">
                ✅ All products are well stocked!
              </div>
            <?php else: ?>
              <?php foreach ($lowStockProducts as $p): ?>
              <div class="stock-item">
                <div class="stock-dot <?= $p['stock_quantity'] == 0 ? 'critical' : 'low' ?>"></div>
                <div style="flex:1;min-width:0;">
                  <div class="stock-name"><?= htmlspecialchars($p['product_name']) ?></div>
                  <div class="stock-reorder">Reorder at: <?= $p['reorder_level'] ?> units</div>
                </div>
                <div class="stock-qty"><?= $p['stock_quantity'] ?> left</div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

</body>
</html>
