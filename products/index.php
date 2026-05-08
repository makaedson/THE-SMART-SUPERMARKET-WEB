<?php
// ============================================================
//  Smart Supermarket — Products List
//  Place at: smart_supermarket/products/index.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'manager']);

$db = getDB();

// ── Handle delete ────────────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $db->prepare("UPDATE products SET is_active=0 WHERE product_id=?");
    $stmt->execute([$_GET['delete']]);
    header('Location: index.php?msg=deleted');
    exit();
}

// ── Filters ──────────────────────────────────────────────
$search    = trim($_GET['search'] ?? '');
$catFilter = $_GET['category'] ?? '';
$filter    = $_GET['filter'] ?? '';

$where  = ["p.is_active = 1"];
$params = [];

if ($search !== '') {
    $where[]  = "(p.product_name LIKE ? OR p.barcode LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($catFilter !== '') {
    $where[]  = "p.category_id = ?";
    $params[] = $catFilter;
}
if ($filter === 'low_stock') {
    $where[] = "p.stock_quantity <= p.reorder_level";
}

$whereSQL = implode(' AND ', $where);

$products = $db->prepare(
    "SELECT p.*, c.category_name, s.supplier_name
     FROM   products p
     JOIN   categories c ON p.category_id = c.category_id
     LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
     WHERE  $whereSQL
     ORDER  BY p.product_name ASC"
);
$products->execute($params);
$products = $products->fetchAll();

// ── Categories for filter dropdown ───────────────────────
$categories = $db->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Products — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --green-dark:#0a3d1f; --green-mid:#145a32; --green-accent:#27ae60;
      --green-light:#d5f5e3; --gold:#f0c040; --sidebar-w:250px;
      --bg:#f0f7f2; --white:#ffffff; --text:#1a2e22; --muted:#6b8f74;
      --border:#dceee3; --radius:14px; --shadow:0 2px 16px rgba(10,61,31,0.08);
      --danger:#e74c3c; --warning:#f39c12;
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text); display:flex; min-height:100vh; }

    /* Sidebar */
    .sidebar { width:var(--sidebar-w); background:var(--green-dark); min-height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; z-index:100; }
    .sidebar-brand { padding:28px 24px 20px; border-bottom:1px solid rgba(255,255,255,0.08); display:flex; align-items:center; gap:12px; }
    .brand-icon { width:40px; height:40px; background:var(--gold); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; }
    .brand-text { font-family:'Syne',sans-serif; font-size:15px; font-weight:800; color:#fff; line-height:1.2; }
    .brand-text span { color:var(--gold); }
    .sidebar-nav { padding:20px 0; flex:1; }
    .nav-label { font-size:10px; font-weight:600; color:rgba(255,255,255,0.3); letter-spacing:1.5px; padding:12px 24px 6px; text-transform:uppercase; }
    .nav-item { display:flex; align-items:center; gap:12px; padding:11px 24px; color:rgba(255,255,255,0.6); text-decoration:none; font-size:14px; font-weight:500; transition:all 0.2s; border-left:3px solid transparent; }
    .nav-item:hover { color:#fff; background:rgba(255,255,255,0.06); }
    .nav-item.active { color:#fff; background:rgba(39,174,96,0.15); border-left-color:var(--green-accent); }
    .nav-icon { font-size:18px; width:22px; text-align:center; }
    .sidebar-footer { padding:20px 24px; border-top:1px solid rgba(255,255,255,0.08); }
    .user-info { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
    .user-avatar { width:36px; height:36px; background:var(--green-accent); border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; color:#fff; font-size:14px; }
    .user-name { font-size:13px; font-weight:600; color:#fff; }
    .user-role { font-size:11px; color:var(--gold); }
    .btn-logout { display:flex; align-items:center; gap:8px; width:100%; padding:9px 14px; background:rgba(231,76,60,0.15); border:1px solid rgba(231,76,60,0.25); border-radius:8px; color:#f1948a; font-size:13px; font-weight:500; cursor:pointer; text-decoration:none; transition:all 0.2s; }
    .btn-logout:hover { background:rgba(231,76,60,0.25); color:#fff; }

    /* Main */
    .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
    .topbar { background:var(--white); border-bottom:1px solid var(--border); padding:16px 32px; display:flex; align-items:center; justify-content:space-between; }
    .topbar h1 { font-family:'Syne',sans-serif; font-size:22px; font-weight:800; }
    .topbar p  { font-size:13px; color:var(--muted); margin-top:2px; }
    .btn-primary { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; background:var(--green-accent); color:#fff; border-radius:10px; text-decoration:none; font-size:14px; font-weight:600; transition:all 0.2s; border:none; cursor:pointer; }
    .btn-primary:hover { background:#1e8449; transform:translateY(-1px); }

    .page-body { padding:32px; }

    /* Alert */
    .alert { padding:12px 18px; border-radius:10px; font-size:13.5px; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
    .alert-success { background:#d5f5e3; border:1px solid #a9dfbf; color:#1e8449; }
    .alert-danger  { background:#fdedec; border:1px solid #f5b7b1; color:#c0392b; }

    /* Filters Bar */
    .filters-bar { display:flex; align-items:center; gap:12px; margin-bottom:24px; flex-wrap:wrap; }
    .search-wrap { position:relative; flex:1; min-width:200px; }
    .search-wrap input { width:100%; padding:10px 16px 10px 40px; border:1px solid var(--border); border-radius:10px; font-size:14px; background:var(--white); outline:none; transition:border-color 0.2s; font-family:'DM Sans',sans-serif; }
    .search-wrap input:focus { border-color:var(--green-accent); }
    .search-wrap .s-icon { position:absolute; left:13px; top:50%; transform:translateY(-50%); font-size:15px; opacity:0.5; pointer-events:none; }
    select { padding:10px 14px; border:1px solid var(--border); border-radius:10px; font-size:13.5px; background:var(--white); font-family:'DM Sans',sans-serif; outline:none; cursor:pointer; }
    .btn-filter { padding:10px 16px; border:1px solid var(--border); border-radius:10px; background:var(--white); font-size:13.5px; cursor:pointer; font-family:'DM Sans',sans-serif; transition:all 0.2s; }
    .btn-filter:hover, .btn-filter.active { background:var(--green-dark); color:#fff; border-color:var(--green-dark); }

    /* Table Card */
    .card { background:var(--white); border-radius:var(--radius); box-shadow:var(--shadow); border:1px solid var(--border); overflow:hidden; }
    .card-header { padding:18px 24px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
    .card-title { font-family:'Syne',sans-serif; font-size:16px; font-weight:700; }
    .count-badge { background:var(--green-light); color:var(--green-mid); font-size:12px; font-weight:700; padding:3px 10px; border-radius:20px; }

    .table-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; font-size:13.5px; }
    thead th { padding:12px 20px; text-align:left; font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.8px; background:#f7fbf8; border-bottom:1px solid var(--border); }
    tbody td { padding:14px 20px; border-bottom:1px solid var(--border); }
    tbody tr:last-child td { border-bottom:none; }
    tbody tr:hover td { background:#f7fbf8; }

    .product-name { font-weight:600; color:var(--text); }
    .product-barcode { font-size:11px; color:var(--muted); margin-top:2px; }

    .stock-pill { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:600; }
    .stock-ok       { background:#d5f5e3; color:#1e8449; }
    .stock-low      { background:#fef9e7; color:#9a6d00; }
    .stock-critical { background:#fdedec; color:#c0392b; }

    .cat-tag { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; background:var(--green-light); color:var(--green-mid); }

    .actions { display:flex; gap:8px; }
    .btn-edit { padding:6px 14px; border-radius:8px; background:#eaf4fb; color:#1a5276; font-size:12px; font-weight:600; text-decoration:none; border:none; cursor:pointer; transition:all 0.2s; }
    .btn-edit:hover { background:#1a5276; color:#fff; }
    .btn-delete { padding:6px 14px; border-radius:8px; background:#fdedec; color:#c0392b; font-size:12px; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; }
    .btn-delete:hover { background:#c0392b; color:#fff; }

    .empty-state { padding:60px; text-align:center; color:var(--muted); }
    .empty-state .e-icon { font-size:48px; margin-bottom:12px; }
    .empty-state p { font-size:14px; }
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
    <a href="../admin/dashboard.php" class="nav-item"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="index.php" class="nav-item active"><span class="nav-icon">📦</span> Products</a>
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
  <div class="topbar">
    <div>
      <h1>📦 Products</h1>
      <p>Manage your product catalog and stock levels</p>
    </div>
    <a href="add.php" class="btn-primary">➕ Add Product</a>
  </div>

  <div class="page-body">

    <?php if ($msg === 'deleted'): ?>
      <div class="alert alert-danger">🗑️ Product has been deactivated successfully.</div>
    <?php elseif ($msg === 'saved'): ?>
      <div class="alert alert-success">✅ Product saved successfully.</div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="GET" action="">
      <div class="filters-bar">
        <div class="search-wrap">
          <span class="s-icon">🔍</span>
          <input type="text" name="search" placeholder="Search by name or barcode…" value="<?= htmlspecialchars($search) ?>"/>
        </div>
        <select name="category">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>" <?= $catFilter == $cat['category_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" name="filter" value="low_stock" class="btn-filter <?= $filter==='low_stock'?'active':'' ?>">
          ⚠️ Low Stock
        </button>
        <button type="submit" class="btn-primary">Search</button>
        <a href="index.php" style="padding:10px 14px;color:var(--muted);text-decoration:none;font-size:13px;">✕ Clear</a>
      </div>
    </form>

    <!-- Table -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Product Catalog</div>
        <span class="count-badge"><?= count($products) ?> products</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Product</th>
              <th>Category</th>
              <th>Supplier</th>
              <th>Cost Price</th>
              <th>Sale Price</th>
              <th>Stock</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($products)): ?>
              <tr><td colspan="8">
                <div class="empty-state">
                  <div class="e-icon">📦</div>
                  <p>No products found. <a href="add.php" style="color:var(--green-accent)">Add your first product →</a></p>
                </div>
              </td></tr>
            <?php else: ?>
              <?php foreach ($products as $i => $p):
                $stockClass = 'stock-ok';
                $stockLabel = $p['stock_quantity'] . ' in stock';
                if ($p['stock_quantity'] == 0) {
                  $stockClass = 'stock-critical'; $stockLabel = 'Out of stock';
                } elseif ($p['stock_quantity'] <= $p['reorder_level']) {
                  $stockClass = 'stock-low'; $stockLabel = $p['stock_quantity'] . ' — Low';
                }
              ?>
              <tr>
                <td style="color:var(--muted)"><?= $i+1 ?></td>
                <td>
                  <div class="product-name"><?= htmlspecialchars($p['product_name']) ?></div>
                  <div class="product-barcode"><?= htmlspecialchars($p['barcode'] ?? '—') ?></div>
                </td>
                <td><span class="cat-tag"><?= htmlspecialchars($p['category_name']) ?></span></td>
                <td style="color:var(--muted)"><?= htmlspecialchars($p['supplier_name'] ?? '—') ?></td>
                <td>RWF <?= number_format($p['cost_price'],0) ?></td>
                <td><strong>RWF <?= number_format($p['unit_price'],0) ?></strong></td>
                <td><span class="stock-pill <?= $stockClass ?>"><?= $stockLabel ?></span></td>
                <td>
                  <div class="actions">
                    <a href="edit.php?id=<?= $p['product_id'] ?>" class="btn-edit">✏️ Edit</a>
                    <button class="btn-delete" onclick="confirmDelete(<?= $p['product_id'] ?>, '<?= htmlspecialchars(addslashes($p['product_name'])) ?>')">🗑️</button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
function confirmDelete(id, name) {
  if (confirm('Deactivate "' + name + '"? It will no longer appear in the system.')) {
    window.location.href = 'index.php?delete=' + id;
  }
}
</script>
</body>
</html>
