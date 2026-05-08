<?php
// ============================================================
//  Smart Supermarket — Add / Edit Product
//  Place at: smart_supermarket/products/add.php
//            smart_supermarket/products/edit.php (same file, symlink or copy)
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'manager']);

$db       = getDB();
$isEdit   = isset($_GET['id']) && is_numeric($_GET['id']);
$product  = null;
$errors   = [];

// Load product for editing
if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM products WHERE product_id=? AND is_active=1");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch();
    if (!$product) { header('Location: index.php'); exit(); }
}

$categories = $db->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
$suppliers  = $db->query("SELECT * FROM suppliers WHERE is_active=1 ORDER BY supplier_name")->fetchAll();

// ── Handle form submission ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'product_name'    => trim($_POST['product_name'] ?? ''),
        'category_id'     => (int)($_POST['category_id'] ?? 0),
        'supplier_id'     => !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null,
        'barcode'         => trim($_POST['barcode'] ?? '') ?: null,
        'description'     => trim($_POST['description'] ?? '') ?: null,
        'unit_price'      => (float)($_POST['unit_price'] ?? 0),
        'cost_price'      => (float)($_POST['cost_price'] ?? 0),
        'stock_quantity'  => (int)($_POST['stock_quantity'] ?? 0),
        'reorder_level'   => (int)($_POST['reorder_level'] ?? 10),
        'unit_of_measure' => trim($_POST['unit_of_measure'] ?? 'piece'),
        'expiry_date'     => !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null,
    ];

    // Validate
    if ($data['product_name'] === '') $errors[] = 'Product name is required.';
    if ($data['category_id'] === 0)   $errors[] = 'Please select a category.';
    if ($data['unit_price'] <= 0)     $errors[] = 'Sale price must be greater than 0.';
    if ($data['cost_price'] <= 0)     $errors[] = 'Cost price must be greater than 0.';

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $db->prepare(
                "UPDATE products SET
                    product_name=:product_name, category_id=:category_id,
                    supplier_id=:supplier_id, barcode=:barcode,
                    description=:description, unit_price=:unit_price,
                    cost_price=:cost_price, stock_quantity=:stock_quantity,
                    reorder_level=:reorder_level, unit_of_measure=:unit_of_measure,
                    expiry_date=:expiry_date
                 WHERE product_id=:product_id"
            );
            $data['product_id'] = $product['product_id'];
            $stmt->execute($data);
        } else {
            $stmt = $db->prepare(
                "INSERT INTO products
                    (product_name, category_id, supplier_id, barcode, description,
                     unit_price, cost_price, stock_quantity, reorder_level,
                     unit_of_measure, expiry_date)
                 VALUES
                    (:product_name, :category_id, :supplier_id, :barcode, :description,
                     :unit_price, :cost_price, :stock_quantity, :reorder_level,
                     :unit_of_measure, :expiry_date)"
            );
            $stmt->execute($data);
        }
        header('Location: index.php?msg=saved');
        exit();
    }
    // Re-populate form on error
    $product = $data;
}

$pageTitle = $isEdit ? 'Edit Product' : 'Add Product';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= $pageTitle ?> — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --green-dark:#0a3d1f; --green-mid:#145a32; --green-accent:#27ae60;
      --green-light:#d5f5e3; --gold:#f0c040; --sidebar-w:250px;
      --bg:#f0f7f2; --white:#ffffff; --text:#1a2e22; --muted:#6b8f74;
      --border:#dceee3; --radius:14px; --shadow:0 2px 16px rgba(10,61,31,0.08);
      --danger:#e74c3c;
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text); display:flex; min-height:100vh; }

    /* Sidebar - same as other pages */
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
    .btn-logout { display:flex; align-items:center; gap:8px; width:100%; padding:9px 14px; background:rgba(231,76,60,0.15); border:1px solid rgba(231,76,60,0.25); border-radius:8px; color:#f1948a; font-size:13px; cursor:pointer; text-decoration:none; transition:all 0.2s; }
    .btn-logout:hover { background:rgba(231,76,60,0.25); color:#fff; }

    /* Main */
    .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
    .topbar { background:var(--white); border-bottom:1px solid var(--border); padding:16px 32px; display:flex; align-items:center; justify-content:space-between; }
    .topbar h1 { font-family:'Syne',sans-serif; font-size:22px; font-weight:800; }
    .topbar p  { font-size:13px; color:var(--muted); margin-top:2px; }
    .btn-secondary { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; background:var(--white); color:var(--text); border-radius:10px; text-decoration:none; font-size:14px; font-weight:600; border:1px solid var(--border); transition:all 0.2s; }
    .btn-secondary:hover { background:var(--bg); }

    .page-body { padding:32px; max-width:900px; }

    /* Alert */
    .alert-danger { background:#fdedec; border:1px solid #f5b7b1; color:#c0392b; padding:14px 18px; border-radius:10px; margin-bottom:24px; font-size:13.5px; }
    .alert-danger ul { padding-left:18px; margin-top:6px; }

    /* Form Card */
    .form-card { background:var(--white); border-radius:var(--radius); box-shadow:var(--shadow); border:1px solid var(--border); overflow:hidden; }
    .form-section { padding:28px 32px; border-bottom:1px solid var(--border); }
    .form-section:last-child { border-bottom:none; }
    .section-title { font-family:'Syne',sans-serif; font-size:15px; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:8px; }

    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
    .form-grid.cols-3 { grid-template-columns:1fr 1fr 1fr; }
    .form-group { display:flex; flex-direction:column; gap:6px; }
    .form-group.full { grid-column:1/-1; }

    label { font-size:13px; font-weight:500; color:var(--muted); }
    label span { color:var(--danger); margin-left:2px; }

    input[type=text], input[type=number], input[type=date],
    select, textarea {
      padding:11px 14px;
      border:1px solid var(--border);
      border-radius:10px;
      font-size:14px;
      font-family:'DM Sans',sans-serif;
      color:var(--text);
      background:var(--white);
      outline:none;
      transition:border-color 0.2s, box-shadow 0.2s;
      width:100%;
    }
    input:focus, select:focus, textarea:focus {
      border-color:var(--green-accent);
      box-shadow:0 0 0 3px rgba(39,174,96,0.1);
    }
    textarea { resize:vertical; min-height:90px; }

    .form-actions { padding:24px 32px; background:#f7fbf8; display:flex; align-items:center; gap:12px; }
    .btn-primary { display:inline-flex; align-items:center; gap:8px; padding:12px 28px; background:var(--green-accent); color:#fff; border-radius:10px; font-size:15px; font-weight:700; border:none; cursor:pointer; transition:all 0.2s; font-family:'Syne',sans-serif; }
    .btn-primary:hover { background:#1e8449; transform:translateY(-1px); }

    .hint { font-size:12px; color:var(--muted); margin-top:2px; }

    @media(max-width:680px) {
      .form-grid, .form-grid.cols-3 { grid-template-columns:1fr; }
    }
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
      <h1><?= $isEdit ? '✏️ Edit Product' : '➕ Add Product' ?></h1>
      <p><?= $isEdit ? 'Update product details below' : 'Fill in the details to add a new product' ?></p>
    </div>
    <a href="index.php" class="btn-secondary">← Back to Products</a>
  </div>

  <div class="page-body">

    <?php if (!empty($errors)): ?>
      <div class="alert-danger">
        ⚠️ Please fix the following errors:
        <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-card">

        <!-- Basic Info -->
        <div class="form-section">
          <div class="section-title">📋 Basic Information</div>
          <div class="form-grid">
            <div class="form-group full">
              <label>Product Name <span>*</span></label>
              <input type="text" name="product_name" placeholder="e.g. Coca-Cola 500ml" value="<?= htmlspecialchars($product['product_name'] ?? '') ?>" required/>
            </div>
            <div class="form-group">
              <label>Category <span>*</span></label>
              <select name="category_id" required>
                <option value="">— Select Category —</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['category_id'] ?>" <?= ($product['category_id'] ?? '') == $cat['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['category_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Supplier</label>
              <select name="supplier_id">
                <option value="">— No Supplier —</option>
                <?php foreach ($suppliers as $sup): ?>
                  <option value="<?= $sup['supplier_id'] ?>" <?= ($product['supplier_id'] ?? '') == $sup['supplier_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sup['supplier_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Barcode</label>
              <input type="text" name="barcode" placeholder="e.g. 6009802310093" value="<?= htmlspecialchars($product['barcode'] ?? '') ?>"/>
            </div>
            <div class="form-group">
              <label>Unit of Measure</label>
              <select name="unit_of_measure">
                <?php foreach (['piece','kg','g','litre','ml','pack','dozen','box'] as $u): ?>
                  <option value="<?= $u ?>" <?= ($product['unit_of_measure'] ?? 'piece') === $u ? 'selected' : '' ?>><?= $u ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group full">
              <label>Description</label>
              <textarea name="description" placeholder="Optional product description…"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Pricing -->
        <div class="form-section">
          <div class="section-title">💰 Pricing</div>
          <div class="form-grid">
            <div class="form-group">
              <label>Cost Price (RWF) <span>*</span></label>
              <input type="number" name="cost_price" min="0" step="1" placeholder="0" value="<?= htmlspecialchars($product['cost_price'] ?? '') ?>" required/>
              <span class="hint">Price you pay the supplier</span>
            </div>
            <div class="form-group">
              <label>Sale Price (RWF) <span>*</span></label>
              <input type="number" name="unit_price" min="0" step="1" placeholder="0" value="<?= htmlspecialchars($product['unit_price'] ?? '') ?>" required/>
              <span class="hint">Price customers pay</span>
            </div>
          </div>
        </div>

        <!-- Stock -->
        <div class="form-section">
          <div class="section-title">📊 Stock Management</div>
          <div class="form-grid cols-3">
            <div class="form-group">
              <label>Current Stock Quantity</label>
              <input type="number" name="stock_quantity" min="0" placeholder="0" value="<?= htmlspecialchars($product['stock_quantity'] ?? '0') ?>"/>
            </div>
            <div class="form-group">
              <label>Reorder Level</label>
              <input type="number" name="reorder_level" min="0" placeholder="10" value="<?= htmlspecialchars($product['reorder_level'] ?? '10') ?>"/>
              <span class="hint">Alert when stock drops below this</span>
            </div>
            <div class="form-group">
              <label>Expiry Date</label>
              <input type="date" name="expiry_date" value="<?= htmlspecialchars($product['expiry_date'] ?? '') ?>"/>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="form-actions">
          <button type="submit" class="btn-primary">
            <?= $isEdit ? '💾 Save Changes' : '➕ Add Product' ?>
          </button>
          <a href="index.php" class="btn-secondary">Cancel</a>
        </div>

      </div>
    </form>
  </div>
</div>

</body>
</html>
