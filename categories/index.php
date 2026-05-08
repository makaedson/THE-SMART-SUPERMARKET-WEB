<?php
// ============================================================
//  Smart Supermarket — Categories
//  Place at: smart_supermarket/categories/index.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'manager']);

$db     = getDB();
$errors = [];
$editCat = null;

// ── Delete ───────────────────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $count = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id=? AND is_active=1");
    $count->execute([$_GET['delete']]);
    if ($count->fetchColumn() > 0) {
        $errors[] = 'Cannot delete: this category has active products.';
    } else {
        $db->prepare("DELETE FROM categories WHERE category_id=?")->execute([$_GET['delete']]);
        header('Location: index.php?msg=deleted'); exit();
    }
}

// ── Load for edit ────────────────────────────────────────
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE category_id=?");
    $stmt->execute([$_GET['edit']]);
    $editCat = $stmt->fetch();
}

// ── Save (add / update) ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['category_name'] ?? '');
    $desc = trim($_POST['description']   ?? '');
    $id   = (int)($_POST['category_id']  ?? 0);

    if ($name === '') $errors[] = 'Category name is required.';

    if (empty($errors)) {
        if ($id > 0) {
            $db->prepare("UPDATE categories SET category_name=?, description=? WHERE category_id=?")
               ->execute([$name, $desc, $id]);
        } else {
            $db->prepare("INSERT INTO categories (category_name, description) VALUES (?,?)")
               ->execute([$name, $desc]);
        }
        header('Location: index.php?msg=saved'); exit();
    }
}

$categories = $db->query(
    "SELECT c.*, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id=c.category_id AND p.is_active=1
     GROUP BY c.category_id ORDER BY c.category_name"
)->fetchAll();

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Categories — Smart Supermarket</title>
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
    .user-name{font-size:13px;font-weight:600;color:#fff}
    .user-role{font-size:11px;color:var(--gold)}
    .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:9px 14px;background:rgba(231,76,60,.15);border:1px solid rgba(231,76,60,.25);border-radius:8px;color:#f1948a;font-size:13px;cursor:pointer;text-decoration:none;transition:all .2s}
    .btn-logout:hover{background:rgba(231,76,60,.25);color:#fff}
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:16px 32px;display:flex;align-items:center;justify-content:space-between}
    .topbar h1{font-family:'Syne',sans-serif;font-size:22px;font-weight:800}
    .topbar p{font-size:13px;color:var(--muted);margin-top:2px}
    .page-body{padding:32px;display:grid;grid-template-columns:1fr 360px;gap:28px;align-items:start}
    .alert{padding:12px 18px;border-radius:10px;font-size:13.5px;margin-bottom:20px;display:flex;align-items:center;gap:8px}
    .alert-success{background:var(--green-light);border:1px solid #a9dfbf;color:#1e8449}
    .alert-danger{background:#fdedec;border:1px solid #f5b7b1;color:#c0392b}
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden}
    .card-header{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
    .card-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700}
    .count-badge{background:var(--green-light);color:var(--green-mid);font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px}
    table{width:100%;border-collapse:collapse;font-size:13.5px}
    thead th{padding:12px 20px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;background:#f7fbf8;border-bottom:1px solid var(--border)}
    tbody td{padding:14px 20px;border-bottom:1px solid var(--border)}
    tbody tr:last-child td{border-bottom:none}
    tbody tr:hover td{background:#f7fbf8}
    .actions{display:flex;gap:8px}
    .btn-edit{padding:6px 14px;border-radius:8px;background:#eaf4fb;color:#1a5276;font-size:12px;font-weight:600;text-decoration:none;border:none;cursor:pointer;transition:all .2s}
    .btn-edit:hover{background:#1a5276;color:#fff}
    .btn-delete{padding:6px 14px;border-radius:8px;background:#fdedec;color:#c0392b;font-size:12px;font-weight:600;border:none;cursor:pointer;transition:all .2s}
    .btn-delete:hover{background:#c0392b;color:#fff}
    /* Form */
    .form-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden;position:sticky;top:20px}
    .form-body{padding:24px}
    .form-group{margin-bottom:18px}
    label{display:block;font-size:13px;font-weight:500;color:var(--muted);margin-bottom:6px}
    input[type=text],textarea{width:100%;padding:11px 14px;border:1px solid var(--border);border-radius:10px;font-size:14px;font-family:'DM Sans',sans-serif;color:var(--text);outline:none;transition:border-color .2s}
    input:focus,textarea:focus{border-color:var(--green-accent);box-shadow:0 0 0 3px rgba(39,174,96,.1)}
    textarea{resize:vertical;min-height:80px}
    .btn-primary{width:100%;padding:12px;border:none;border-radius:10px;background:var(--green-accent);color:#fff;font-family:'Syne',sans-serif;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s}
    .btn-primary:hover{background:#1e8449}
    .btn-cancel{display:block;text-align:center;margin-top:10px;font-size:13px;color:var(--muted);text-decoration:none}
    .btn-cancel:hover{color:var(--danger)}
    .prod-count{display:inline-flex;align-items:center;gap:5px;background:var(--green-light);color:var(--green-mid);padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-brand"><div class="brand-icon">🛒</div><div class="brand-text">Smart<br/><span>Supermarket</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>
    <a href="../admin/dashboard.php" class="nav-item"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="../products/index.php" class="nav-item"><span class="nav-icon">📦</span> Products</a>
    <a href="index.php" class="nav-item active"><span class="nav-icon">🏷️</span> Categories</a>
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
      <div><div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div><div class="user-role"><?= htmlspecialchars($_SESSION['user_role']) ?></div></div>
    </div>
    <a href="../logout.php" class="btn-logout">🚪 Sign Out</a>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div><h1>🏷️ Categories</h1><p>Manage product categories</p></div>
  </div>
  <div class="page-body">
    <div>
      <?php if ($msg==='saved'):?><div class="alert alert-success">✅ Category saved.</div><?php endif?>
      <?php if ($msg==='deleted'):?><div class="alert alert-danger">🗑️ Category deleted.</div><?php endif?>
      <?php if (!empty($errors)):?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($errors[0]) ?></div><?php endif?>
      <div class="card">
        <div class="card-header">
          <div class="card-title">All Categories</div>
          <span class="count-badge"><?= count($categories) ?> total</span>
        </div>
        <table>
          <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Products</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $i => $cat): ?>
            <tr>
              <td style="color:var(--muted)"><?= $i+1 ?></td>
              <td><strong><?= htmlspecialchars($cat['category_name']) ?></strong></td>
              <td style="color:var(--muted)"><?= htmlspecialchars($cat['description'] ?? '—') ?></td>
              <td><span class="prod-count">📦 <?= $cat['product_count'] ?></span></td>
              <td>
                <div class="actions">
                  <a href="?edit=<?= $cat['category_id'] ?>" class="btn-edit">✏️ Edit</a>
                  <button class="btn-delete" onclick="if(confirm('Delete this category?')) window.location='?delete=<?= $cat['category_id'] ?>'">🗑️</button>
                </div>
              </td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Form -->
    <div class="form-card">
      <div class="card-header"><div class="card-title"><?= $editCat ? '✏️ Edit Category' : '➕ New Category' ?></div></div>
      <div class="form-body">
        <form method="POST">
          <?php if ($editCat): ?>
            <input type="hidden" name="category_id" value="<?= $editCat['category_id'] ?>"/>
          <?php endif ?>
          <div class="form-group">
            <label>Category Name *</label>
            <input type="text" name="category_name" placeholder="e.g. Beverages" value="<?= htmlspecialchars($editCat['category_name'] ?? '') ?>" required autofocus/>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea name="description" placeholder="Optional description…"><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn-primary"><?= $editCat ? '💾 Save Changes' : '➕ Add Category' ?></button>
          <?php if ($editCat): ?><a href="index.php" class="btn-cancel">Cancel</a><?php endif ?>
        </form>
      </div>
    </div>
  </div>
</div>
</body>
</html>
