<?php
// ============================================================
//  Smart Supermarket — Users Management
//  Place at: smart_supermarket/users/index.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin']);

$db = getDB();
$errors = [];
$editUser = null;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($_GET['delete'] == $_SESSION['user_id']) {
        $errors[] = 'You cannot deactivate your own account.';
    } else {
        $db->prepare("UPDATE users SET is_active=0 WHERE user_id=?")->execute([$_GET['delete']]);
        header('Location: index.php?msg=deleted'); exit();
    }
}
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE user_id=?");
    $stmt->execute([$_GET['edit']]);
    $editUser = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email']     ?? '');
    $phone    = trim($_POST['phone']     ?? '');
    $roleId   = (int)($_POST['role_id'] ?? 0);
    $password = trim($_POST['password'] ?? '');
    $id       = (int)($_POST['user_id'] ?? 0);

    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($email === '')    $errors[] = 'Email is required.';
    if ($roleId === 0)    $errors[] = 'Please select a role.';
    if ($id === 0 && $password === '') $errors[] = 'Password is required for new users.';

    if (empty($errors)) {
        if ($id > 0) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
                $db->prepare("UPDATE users SET full_name=?,email=?,phone=?,role_id=?,password_hash=? WHERE user_id=?")
                   ->execute([$fullName,$email,$phone,$roleId,$hash,$id]);
            } else {
                $db->prepare("UPDATE users SET full_name=?,email=?,phone=?,role_id=? WHERE user_id=?")
                   ->execute([$fullName,$email,$phone,$roleId,$id]);
            }
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
            $db->prepare("INSERT INTO users (full_name,email,phone,role_id,password_hash) VALUES (?,?,?,?,?)")
               ->execute([$fullName,$email,$phone,$roleId,$hash]);
        }
        header('Location: index.php?msg=saved'); exit();
    }
}

$users = $db->query(
    "SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id=r.role_id ORDER BY u.full_name"
)->fetchAll();
$roles = $db->query("SELECT * FROM roles ORDER BY role_name")->fetchAll();
$msg   = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Users — Smart Supermarket</title>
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
    tbody td{padding:13px 20px;border-bottom:1px solid var(--border)}
    tbody tr:last-child td{border-bottom:none}
    tbody tr:hover td{background:#f7fbf8}
    .role-badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;text-transform:capitalize}
    .role-admin{background:#fef9e7;color:#9a6d00}
    .role-manager{background:#eaf4fb;color:#1a5276}
    .role-cashier{background:var(--green-light);color:var(--green-mid)}
    .status-active{color:var(--green-accent);font-weight:600;font-size:12px}
    .status-inactive{color:var(--danger);font-weight:600;font-size:12px}
    .actions{display:flex;gap:8px}
    .btn-edit{padding:6px 14px;border-radius:8px;background:#eaf4fb;color:#1a5276;font-size:12px;font-weight:600;text-decoration:none;border:none;cursor:pointer;transition:all .2s}
    .btn-edit:hover{background:#1a5276;color:#fff}
    .btn-delete{padding:6px 14px;border-radius:8px;background:#fdedec;color:#c0392b;font-size:12px;font-weight:600;border:none;cursor:pointer;transition:all .2s}
    .btn-delete:hover{background:#c0392b;color:#fff}
    .form-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden;position:sticky;top:20px}
    .form-body{padding:24px}
    .form-group{margin-bottom:16px}
    label{display:block;font-size:13px;font-weight:500;color:var(--muted);margin-bottom:6px}
    input[type=text],input[type=email],input[type=password],select{width:100%;padding:11px 14px;border:1px solid var(--border);border-radius:10px;font-size:14px;font-family:'DM Sans',sans-serif;color:var(--text);outline:none;transition:border-color .2s}
    input:focus,select:focus{border-color:var(--green-accent);box-shadow:0 0 0 3px rgba(39,174,96,.1)}
    .btn-primary{width:100%;padding:12px;border:none;border-radius:10px;background:var(--green-accent);color:#fff;font-family:'Syne',sans-serif;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s}
    .btn-primary:hover{background:#1e8449}
    .btn-cancel{display:block;text-align:center;margin-top:10px;font-size:13px;color:var(--muted);text-decoration:none}
    .hint{font-size:11.5px;color:var(--muted);margin-top:4px}
    .user-cell{display:flex;align-items:center;gap:10px}
    .u-avatar{width:32px;height:32px;border-radius:50%;background:var(--green-accent);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0}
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
    <a href="index.php" class="nav-item active"><span class="nav-icon">👤</span> Users</a>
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
  <div class="topbar"><div><h1>👤 Users</h1><p>Manage system users and roles</p></div></div>
  <div class="page-body">
    <div>
      <?php if($msg==='saved'):?><div class="alert alert-success">✅ User saved successfully.</div><?php endif?>
      <?php if($msg==='deleted'):?><div class="alert alert-danger">🗑️ User deactivated.</div><?php endif?>
      <?php if(!empty($errors)):?><div class="alert alert-danger">⚠️ <?=htmlspecialchars($errors[0])?></div><?php endif?>
      <div class="card">
        <div class="card-header"><div class="card-title">System Users</div><span class="count-badge"><?=count($users)?> users</span></div>
        <table>
          <thead><tr><th>User</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach($users as $u):?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="u-avatar"><?=strtoupper(substr($u['full_name'],0,1))?></div>
                  <strong><?=htmlspecialchars($u['full_name'])?></strong>
                </div>
              </td>
              <td style="color:var(--muted)"><?=htmlspecialchars($u['email'])?></td>
              <td><?=htmlspecialchars($u['phone']??'—')?></td>
              <td><span class="role-badge role-<?=$u['role_name']?>"><?=$u['role_name']?></span></td>
              <td><?=$u['is_active']?'<span class="status-active">● Active</span>':'<span class="status-inactive">● Inactive</span>'?></td>
              <td style="color:var(--muted)"><?=date('d M Y',strtotime($u['created_at']))?></td>
              <td><div class="actions">
                <a href="?edit=<?=$u['user_id']?>" class="btn-edit">✏️ Edit</a>
                <?php if($u['user_id'] != $_SESSION['user_id']):?>
                <button class="btn-delete" onclick="if(confirm('Deactivate this user?'))window.location='?delete=<?=$u['user_id']?>'">🗑️</button>
                <?php endif?>
              </div></td>
            </tr>
            <?php endforeach?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="form-card">
      <div class="card-header"><div class="card-title"><?=$editUser?'✏️ Edit User':'➕ New User'?></div></div>
      <div class="form-body">
        <form method="POST">
          <?php if($editUser):?><input type="hidden" name="user_id" value="<?=$editUser['user_id']?>"><?php endif?>
          <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" value="<?=htmlspecialchars($editUser['full_name']??'')?>" required placeholder="John Doe"/></div>
          <div class="form-group"><label>Email *</label><input type="email" name="email" value="<?=htmlspecialchars($editUser['email']??'')?>" required placeholder="user@smartmarket.com"/></div>
          <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?=htmlspecialchars($editUser['phone']??'')?>" placeholder="+250 780 000 000"/></div>
          <div class="form-group">
            <label>Role *</label>
            <select name="role_id" required>
              <option value="">— Select Role —</option>
              <?php foreach($roles as $r):?>
              <option value="<?=$r['role_id']?>" <?=($editUser['role_id']??'')==$r['role_id']?'selected':''?>><?=ucfirst($r['role_name'])?></option>
              <?php endforeach?>
            </select>
          </div>
          <div class="form-group">
            <label>Password <?=$editUser?'(leave blank to keep current)':' *'?></label>
            <input type="password" name="password" placeholder="••••••••" <?=$editUser?'':'required'?>/>
            <div class="hint">Minimum 8 characters recommended</div>
          </div>
          <button type="submit" class="btn-primary"><?=$editUser?'💾 Save Changes':'➕ Add User'?></button>
          <?php if($editUser):?><a href="index.php" class="btn-cancel">Cancel</a><?php endif?>
        </form>
      </div>
    </div>
  </div>
</div>
</body>
</html>
