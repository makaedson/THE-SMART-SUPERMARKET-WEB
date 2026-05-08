<?php
// ============================================================
//  Smart Supermarket — POS Terminal
//  Place at: smart_supermarket/cashier/pos.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'manager', 'cashier']);

$db = getDB();

// ── Fetch all active products for search ─────────────────
$products = $db->query(
    "SELECT p.product_id, p.product_name, p.barcode,
            p.unit_price, p.stock_quantity, p.unit_of_measure,
            c.category_name
     FROM   products p
     JOIN   categories c ON p.category_id = c.category_id
     WHERE  p.is_active = 1 AND p.stock_quantity > 0
     ORDER  BY p.product_name ASC"
)->fetchAll();

$categories = $db->query(
    "SELECT DISTINCT c.category_id, c.category_name
     FROM categories c
     JOIN products p ON p.category_id = c.category_id
     WHERE p.is_active=1 AND p.stock_quantity > 0
     ORDER BY c.category_name"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>POS Terminal — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --green-dark:   #0a3d1f;
      --green-mid:    #145a32;
      --green-accent: #27ae60;
      --green-light:  #d5f5e3;
      --gold:         #f0c040;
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
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }

    body {
      font-family:'DM Sans',sans-serif;
      background:var(--green-dark);
      color:var(--text);
      height:100vh;
      overflow:hidden;
      display:flex;
      flex-direction:column;
    }

    /* ── Top Bar ── */
    .pos-topbar {
      background:var(--green-mid);
      padding:12px 24px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      border-bottom:1px solid rgba(255,255,255,0.1);
      flex-shrink:0;
    }
    .pos-brand {
      display:flex; align-items:center; gap:10px;
      font-family:'Syne',sans-serif; font-size:16px; font-weight:800; color:#fff;
    }
    .pos-brand .icon { font-size:22px; }
    .pos-brand span { color:var(--gold); }

    .pos-meta { display:flex; align-items:center; gap:16px; }
    .pos-meta .chip {
      background:rgba(255,255,255,0.1);
      border:1px solid rgba(255,255,255,0.15);
      color:rgba(255,255,255,0.8);
      padding:5px 12px; border-radius:20px; font-size:12.5px;
    }
    .pos-meta .chip strong { color:#fff; }

    .pos-actions { display:flex; gap:10px; }
    .btn-topbar {
      padding:7px 16px; border-radius:8px; font-size:13px; font-weight:600;
      cursor:pointer; border:none; text-decoration:none;
      display:inline-flex; align-items:center; gap:6px;
      transition:all 0.2s;
    }
    .btn-dashboard { background:rgba(255,255,255,0.1); color:#fff; }
    .btn-dashboard:hover { background:rgba(255,255,255,0.18); }
    .btn-logout-sm { background:rgba(231,76,60,0.2); color:#f1948a; border:1px solid rgba(231,76,60,0.3); }
    .btn-logout-sm:hover { background:rgba(231,76,60,0.35); color:#fff; }

    /* ── Main POS Layout ── */
    .pos-body {
      display:grid;
      grid-template-columns:1fr 400px;
      gap:0;
      flex:1;
      overflow:hidden;
    }

    /* ── LEFT — Product Panel ── */
    .product-panel {
      display:flex; flex-direction:column;
      background:var(--bg);
      overflow:hidden;
    }

    .product-search-bar {
      padding:16px 20px;
      background:var(--white);
      border-bottom:1px solid var(--border);
      display:flex; gap:10px;
    }
    .search-input-wrap {
      position:relative; flex:1;
    }
    .search-input-wrap input {
      width:100%; padding:11px 16px 11px 42px;
      border:2px solid var(--border); border-radius:10px;
      font-size:14px; font-family:'DM Sans',sans-serif;
      outline:none; transition:border-color 0.2s;
      background:var(--bg);
    }
    .search-input-wrap input:focus { border-color:var(--green-accent); background:#fff; }
    .search-input-wrap .s-icon {
      position:absolute; left:13px; top:50%;
      transform:translateY(-50%); font-size:16px; pointer-events:none;
    }
    .barcode-btn {
      padding:0 16px; background:var(--green-dark); color:#fff;
      border:none; border-radius:10px; cursor:pointer; font-size:18px;
      transition:background 0.2s;
    }
    .barcode-btn:hover { background:var(--green-mid); }

    /* Category filter pills */
    .cat-pills {
      display:flex; gap:8px; padding:12px 20px;
      overflow-x:auto; background:var(--white);
      border-bottom:1px solid var(--border);
      flex-shrink:0;
    }
    .cat-pills::-webkit-scrollbar { height:3px; }
    .cat-pills::-webkit-scrollbar-thumb { background:var(--border); border-radius:10px; }
    .cat-pill {
      padding:6px 14px; border-radius:20px; font-size:12.5px; font-weight:600;
      cursor:pointer; white-space:nowrap; border:1px solid var(--border);
      background:var(--bg); color:var(--muted);
      transition:all 0.2s;
    }
    .cat-pill:hover { background:var(--green-light); color:var(--green-mid); border-color:var(--green-accent); }
    .cat-pill.active { background:var(--green-dark); color:#fff; border-color:var(--green-dark); }

    /* Product Grid */
    .product-grid {
      flex:1; overflow-y:auto;
      padding:16px 20px;
      display:grid;
      grid-template-columns:repeat(auto-fill, minmax(160px, 1fr));
      gap:12px;
      align-content:start;
    }
    .product-grid::-webkit-scrollbar { width:4px; }
    .product-grid::-webkit-scrollbar-thumb { background:var(--border); border-radius:10px; }

    .prod-card {
      background:var(--white);
      border:2px solid var(--border);
      border-radius:var(--radius);
      padding:16px 14px;
      cursor:pointer;
      transition:all 0.18s;
      position:relative;
      user-select:none;
    }
    .prod-card:hover {
      border-color:var(--green-accent);
      transform:translateY(-2px);
      box-shadow:0 6px 20px rgba(39,174,96,0.15);
    }
    .prod-card:active { transform:scale(0.97); }
    .prod-card.out-of-stock { opacity:0.45; cursor:not-allowed; pointer-events:none; }

    .prod-emoji { font-size:28px; margin-bottom:10px; display:block; }
    .prod-name {
      font-size:13px; font-weight:600; color:var(--text);
      line-height:1.3; margin-bottom:6px;
      display:-webkit-box; -webkit-line-clamp:2;
      -webkit-box-orient:vertical; overflow:hidden;
    }
    .prod-price {
      font-family:'Syne',sans-serif; font-size:15px; font-weight:800;
      color:var(--green-accent);
    }
    .prod-stock {
      font-size:10.5px; color:var(--muted); margin-top:3px;
    }
    .prod-cat-tag {
      position:absolute; top:10px; right:10px;
      background:var(--green-light); color:var(--green-mid);
      font-size:9px; font-weight:700; padding:2px 7px; border-radius:10px;
      text-transform:uppercase; letter-spacing:0.5px;
    }

    /* ── RIGHT — Cart Panel ── */
    .cart-panel {
      background:var(--green-dark);
      display:flex; flex-direction:column;
      border-left:1px solid rgba(255,255,255,0.1);
    }

    .cart-header {
      padding:18px 20px 14px;
      border-bottom:1px solid rgba(255,255,255,0.1);
      display:flex; align-items:center; justify-content:space-between;
    }
    .cart-header h2 {
      font-family:'Syne',sans-serif; font-size:16px; font-weight:800; color:#fff;
    }
    .cart-count {
      background:var(--gold); color:var(--green-dark);
      font-size:12px; font-weight:800;
      padding:3px 10px; border-radius:20px;
    }

    /* Customer selector */
    .customer-bar {
      padding:12px 20px;
      border-bottom:1px solid rgba(255,255,255,0.08);
      display:flex; align-items:center; gap:10px;
    }
    .customer-bar select {
      flex:1; padding:8px 12px;
      background:rgba(255,255,255,0.08);
      border:1px solid rgba(255,255,255,0.15);
      border-radius:8px; color:#fff; font-size:13px;
      font-family:'DM Sans',sans-serif; outline:none;
    }
    .customer-bar select option { background:var(--green-dark); color:#fff; }
    .customer-bar label { font-size:12px; color:rgba(255,255,255,0.5); white-space:nowrap; }

    /* Cart Items */
    .cart-items {
      flex:1; overflow-y:auto; padding:8px 0;
    }
    .cart-items::-webkit-scrollbar { width:3px; }
    .cart-items::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.15); border-radius:10px; }

    .cart-empty {
      display:flex; flex-direction:column; align-items:center; justify-content:center;
      height:100%; color:rgba(255,255,255,0.3);
      font-size:14px; gap:12px;
    }
    .cart-empty .e-icon { font-size:48px; }

    .cart-item {
      padding:12px 20px;
      border-bottom:1px solid rgba(255,255,255,0.06);
      display:flex; align-items:center; gap:12px;
      animation:slideIn 0.2s ease;
    }
    @keyframes slideIn {
      from { opacity:0; transform:translateX(10px); }
      to   { opacity:1; transform:translateX(0); }
    }
    .ci-info { flex:1; min-width:0; }
    .ci-name { font-size:13px; font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ci-price { font-size:12px; color:rgba(255,255,255,0.5); margin-top:2px; }
    .ci-controls {
      display:flex; align-items:center; gap:6px;
    }
    .ci-btn {
      width:26px; height:26px; border-radius:6px; border:none;
      cursor:pointer; font-size:14px; font-weight:700;
      display:flex; align-items:center; justify-content:center;
      transition:all 0.15s;
    }
    .ci-btn.minus { background:rgba(231,76,60,0.2); color:#f1948a; }
    .ci-btn.minus:hover { background:rgba(231,76,60,0.4); }
    .ci-btn.plus  { background:rgba(39,174,96,0.2); color:#a9dfbf; }
    .ci-btn.plus:hover { background:rgba(39,174,96,0.4); }
    .ci-qty {
      font-family:'Syne',sans-serif; font-size:15px; font-weight:800;
      color:#fff; min-width:24px; text-align:center;
    }
    .ci-total {
      font-family:'Syne',sans-serif; font-size:14px; font-weight:700;
      color:var(--gold); min-width:80px; text-align:right;
    }

    /* Cart Footer */
    .cart-footer {
      border-top:1px solid rgba(255,255,255,0.1);
      padding:16px 20px;
      background:rgba(0,0,0,0.2);
    }

    .totals-row {
      display:flex; justify-content:space-between; align-items:center;
      padding:4px 0; font-size:13.5px; color:rgba(255,255,255,0.65);
    }
    .totals-row.total {
      border-top:1px solid rgba(255,255,255,0.15);
      margin-top:10px; padding-top:12px;
      font-family:'Syne',sans-serif; font-size:22px; font-weight:800; color:#fff;
    }
    .totals-row.total span:last-child { color:var(--gold); }

    /* Payment method */
    .payment-methods {
      display:grid; grid-template-columns:1fr 1fr 1fr;
      gap:8px; margin:14px 0;
    }
    .pay-btn {
      padding:9px 4px; border-radius:10px; border:2px solid rgba(255,255,255,0.1);
      background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.6);
      font-size:12px; font-weight:600; cursor:pointer;
      text-align:center; transition:all 0.2s;
      display:flex; flex-direction:column; align-items:center; gap:4px;
    }
    .pay-btn .pay-icon { font-size:18px; }
    .pay-btn:hover { border-color:var(--green-accent); color:#fff; }
    .pay-btn.selected { border-color:var(--gold); background:rgba(240,192,64,0.15); color:var(--gold); }

    .checkout-btn {
      width:100%; padding:16px; border:none; border-radius:12px;
      background:linear-gradient(135deg, var(--green-accent), #1e8449);
      color:#fff; font-family:'Syne',sans-serif; font-size:17px; font-weight:800;
      cursor:pointer; transition:all 0.2s;
      box-shadow:0 4px 20px rgba(39,174,96,0.3);
      display:flex; align-items:center; justify-content:center; gap:10px;
    }
    .checkout-btn:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(39,174,96,0.4); }
    .checkout-btn:disabled { opacity:0.4; cursor:not-allowed; transform:none; }

    .clear-btn {
      width:100%; padding:9px; border:1px solid rgba(231,76,60,0.3);
      border-radius:10px; background:rgba(231,76,60,0.1);
      color:#f1948a; font-size:13px; font-weight:600;
      cursor:pointer; margin-top:8px; transition:all 0.2s;
    }
    .clear-btn:hover { background:rgba(231,76,60,0.25); color:#fff; }

    /* ── Receipt Modal ── */
    .modal-overlay {
      position:fixed; inset:0; background:rgba(0,0,0,0.7);
      backdrop-filter:blur(6px);
      display:none; align-items:center; justify-content:center;
      z-index:1000;
    }
    .modal-overlay.open { display:flex; }

    .modal {
      background:#fff; border-radius:20px;
      width:100%; max-width:420px;
      padding:32px; box-shadow:0 30px 80px rgba(0,0,0,0.4);
      animation:popIn 0.3s cubic-bezier(0.34,1.56,0.64,1) both;
    }
    @keyframes popIn {
      from { opacity:0; transform:scale(0.85); }
      to   { opacity:1; transform:scale(1); }
    }

    .receipt-header { text-align:center; margin-bottom:20px; }
    .receipt-header .r-icon { font-size:48px; margin-bottom:8px; }
    .receipt-header h2 { font-family:'Syne',sans-serif; font-size:22px; font-weight:800; color:var(--green-dark); }
    .receipt-header p { font-size:13px; color:var(--muted); margin-top:4px; }

    .receipt-divider { border:none; border-top:1px dashed var(--border); margin:16px 0; }

    .receipt-row { display:flex; justify-content:space-between; font-size:13.5px; padding:4px 0; }
    .receipt-row.total-row {
      font-family:'Syne',sans-serif; font-size:18px; font-weight:800;
      color:var(--green-dark); border-top:2px solid var(--border);
      padding-top:10px; margin-top:6px;
    }
    .receipt-change {
      background:var(--green-light); border-radius:10px; padding:10px 14px;
      text-align:center; margin:12px 0;
    }
    .receipt-change .change-label { font-size:12px; color:var(--muted); }
    .receipt-change .change-val { font-family:'Syne',sans-serif; font-size:24px; font-weight:800; color:var(--green-accent); }

    .modal-actions { display:flex; gap:10px; margin-top:20px; }
    .btn-new-sale {
      flex:1; padding:13px; border:none; border-radius:10px;
      background:var(--green-accent); color:#fff;
      font-family:'Syne',sans-serif; font-size:15px; font-weight:700;
      cursor:pointer; transition:all 0.2s;
    }
    .btn-new-sale:hover { background:#1e8449; }
    .btn-print {
      padding:13px 18px; border:1px solid var(--border); border-radius:10px;
      background:#fff; color:var(--text); font-size:13px; font-weight:600;
      cursor:pointer; transition:all 0.2s;
    }
    .btn-print:hover { background:var(--bg); }

    /* Amount paid input */
    .amount-paid-wrap { margin:10px 0; }
    .amount-paid-wrap label { font-size:12px; color:rgba(255,255,255,0.5); display:block; margin-bottom:5px; }
    .amount-paid-wrap input {
      width:100%; padding:10px 14px;
      background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.15);
      border-radius:8px; color:#fff; font-size:16px; font-family:'Syne',sans-serif; font-weight:700;
      outline:none; text-align:right;
      transition:border-color 0.2s;
    }
    .amount-paid-wrap input:focus { border-color:var(--gold); }

    .no-results { grid-column:1/-1; text-align:center; padding:48px 20px; color:var(--muted); }
    .no-results .nr-icon { font-size:40px; margin-bottom:10px; }
  </style>
</head>
<body>

<!-- TOP BAR -->
<div class="pos-topbar">
  <div class="pos-brand">
    <span class="icon">🛒</span>
    Smart <span>&nbsp;Supermarket</span>&nbsp;— POS Terminal
  </div>
  <div class="pos-meta">
    <div class="chip">👤 <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></div>
    <div class="chip">📅 <strong><?= date('d M Y, H:i') ?></strong></div>
  </div>
  <div class="pos-actions">
    <a href="../admin/dashboard.php" class="btn-topbar btn-dashboard">📊 Dashboard</a>
    <a href="../logout.php" class="btn-topbar btn-logout-sm">🚪 Logout</a>
  </div>
</div>

<!-- POS BODY -->
<div class="pos-body">

  <!-- LEFT: Products -->
  <div class="product-panel">

    <!-- Search Bar -->
    <div class="product-search-bar">
      <div class="search-input-wrap">
        <span class="s-icon">🔍</span>
        <input type="text" id="productSearch" placeholder="Search product by name or barcode…" autocomplete="off" autofocus/>
      </div>
      <button class="barcode-btn" title="Barcode scan (type barcode then Enter)">📷</button>
    </div>

    <!-- Category Pills -->
    <div class="cat-pills">
      <div class="cat-pill active" data-cat="all">All</div>
      <?php foreach ($categories as $cat): ?>
        <div class="cat-pill" data-cat="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></div>
      <?php endforeach; ?>
    </div>

    <!-- Product Grid -->
    <div class="product-grid" id="productGrid">
      <?php
      $emojis = ['🥤','🥛','🍞','🥦','🍗','🧴','🧼','🍪','🧃','🥚','🧈','🍫','🥩','🧹','🍵'];
      foreach ($products as $i => $p):
        $emoji = $emojis[$i % count($emojis)];
        $outOfStock = $p['stock_quantity'] <= 0;
      ?>
      <div class="prod-card <?= $outOfStock ? 'out-of-stock' : '' ?>"
           data-id="<?= $p['product_id'] ?>"
           data-name="<?= htmlspecialchars($p['product_name']) ?>"
           data-price="<?= $p['unit_price'] ?>"
           data-stock="<?= $p['stock_quantity'] ?>"
           data-barcode="<?= htmlspecialchars($p['barcode'] ?? '') ?>"
           data-cat="<?= $p['category_id'] ?? '' ?>"
           onclick="addToCart(this)">
        <span class="prod-emoji"><?= $emoji ?></span>
        <span class="prod-cat-tag"><?= htmlspecialchars(substr($p['category_name'],0,8)) ?></span>
        <div class="prod-name"><?= htmlspecialchars($p['product_name']) ?></div>
        <div class="prod-price">RWF <?= number_format($p['unit_price'],0) ?></div>
        <div class="prod-stock"><?= $p['stock_quantity'] ?> <?= htmlspecialchars($p['unit_of_measure']) ?> left</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- RIGHT: Cart -->
  <div class="cart-panel">

    <div class="cart-header">
      <h2>🧾 Current Sale</h2>
      <span class="cart-count" id="cartCount">0 items</span>
    </div>

    <!-- Customer -->
    <div class="customer-bar">
      <label>👥</label>
      <select id="customerSelect">
        <option value="">Walk-in Customer</option>
        <?php
        $customers = $db->query("SELECT customer_id, full_name, loyalty_points FROM customers ORDER BY full_name")->fetchAll();
        foreach ($customers as $c):
        ?>
          <option value="<?= $c['customer_id'] ?>"><?= htmlspecialchars($c['full_name']) ?> (<?= $c['loyalty_points'] ?> pts)</option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Cart Items -->
    <div class="cart-items" id="cartItems">
      <div class="cart-empty" id="cartEmpty">
        <div class="e-icon">🛒</div>
        <div>Click products to add them here</div>
      </div>
    </div>

    <!-- Cart Footer -->
    <div class="cart-footer">
      <div class="totals-row"><span>Subtotal</span><span id="subtotalDisplay">RWF 0</span></div>
      <div class="totals-row"><span>Tax (0%)</span><span>RWF 0</span></div>
      <div class="totals-row total"><span>TOTAL</span><span id="totalDisplay">RWF 0</span></div>

      <!-- Payment Method -->
      <div class="payment-methods">
        <div class="pay-btn selected" data-method="cash" onclick="selectPayment(this)">
          <span class="pay-icon">💵</span> Cash
        </div>
        <div class="pay-btn" data-method="card" onclick="selectPayment(this)">
          <span class="pay-icon">💳</span> Card
        </div>
        <div class="pay-btn" data-method="mobile_money" onclick="selectPayment(this)">
          <span class="pay-icon">📱</span> Mobile
        </div>
      </div>

      <!-- Amount Paid (cash only) -->
      <div class="amount-paid-wrap" id="amountPaidWrap">
        <label>Amount Received (RWF)</label>
        <input type="number" id="amountPaid" placeholder="0" min="0" oninput="calcChange()"/>
      </div>

      <button class="checkout-btn" id="checkoutBtn" onclick="processCheckout()" disabled>
        ✅ Complete Sale
      </button>
      <button class="clear-btn" onclick="clearCart()">🗑️ Clear Cart</button>
    </div>
  </div>
</div>

<!-- RECEIPT MODAL -->
<div class="modal-overlay" id="receiptModal">
  <div class="modal">
    <div class="receipt-header">
      <div class="r-icon">✅</div>
      <h2>Sale Complete!</h2>
      <p id="receiptSaleId">Sale #—</p>
    </div>

    <div id="receiptItems"></div>
    <hr class="receipt-divider"/>

    <div class="receipt-row"><span>Subtotal</span><span id="rSubtotal">RWF 0</span></div>
    <div class="receipt-row total-row"><span>Total</span><span id="rTotal">RWF 0</span></div>

    <div class="receipt-change" id="receiptChange" style="display:none">
      <div class="change-label">Change to give customer</div>
      <div class="change-val" id="rChange">RWF 0</div>
    </div>

    <div class="modal-actions">
      <button class="btn-print" onclick="window.print()">🖨️ Print</button>
      <button class="btn-new-sale" onclick="newSale()">➕ New Sale</button>
    </div>
  </div>
</div>

<!-- Embed product data for JS -->
<script>
const ALL_PRODUCTS = <?= json_encode($products) ?>;

// ── Cart State ──────────────────────────────────────────
let cart = {};           // { product_id: { name, price, qty, stock } }
let paymentMethod = 'cash';

// ── Add to Cart ─────────────────────────────────────────
function addToCart(card) {
  const id    = card.dataset.id;
  const name  = card.dataset.name;
  const price = parseFloat(card.dataset.price);
  const stock = parseInt(card.dataset.stock);

  if (cart[id]) {
    if (cart[id].qty >= cart[id].stock) {
      flashCard(card, 'red');
      return;
    }
    cart[id].qty++;
  } else {
    cart[id] = { name, price, qty: 1, stock };
  }
  flashCard(card, 'green');
  renderCart();
}

function flashCard(card, color) {
  card.style.borderColor = color === 'green' ? 'var(--green-accent)' : 'var(--danger)';
  card.style.background  = color === 'green' ? '#eafaf1' : '#fdedec';
  setTimeout(() => {
    card.style.borderColor = '';
    card.style.background  = '';
  }, 300);
}

// ── Change Qty ───────────────────────────────────────────
function changeQty(id, delta) {
  if (!cart[id]) return;
  cart[id].qty += delta;
  if (cart[id].qty <= 0) delete cart[id];
  renderCart();
}

// ── Render Cart ──────────────────────────────────────────
function renderCart() {
  const container = document.getElementById('cartItems');
  const empty     = document.getElementById('cartEmpty');
  const ids       = Object.keys(cart);

  document.getElementById('cartCount').textContent = ids.length + (ids.length === 1 ? ' item' : ' items');

  if (ids.length === 0) {
    container.innerHTML = '';
    container.appendChild(empty);
    empty.style.display = 'flex';
    document.getElementById('checkoutBtn').disabled = true;
    updateTotals(0);
    return;
  }

  empty.style.display = 'none';
  let html = '';
  let subtotal = 0;

  ids.forEach(id => {
    const item     = cart[id];
    const lineTotal = item.price * item.qty;
    subtotal += lineTotal;
    html += `
      <div class="cart-item">
        <div class="ci-info">
          <div class="ci-name">${item.name}</div>
          <div class="ci-price">RWF ${fmt(item.price)} × ${item.qty}</div>
        </div>
        <div class="ci-controls">
          <button class="ci-btn minus" onclick="changeQty('${id}', -1)">−</button>
          <span class="ci-qty">${item.qty}</span>
          <button class="ci-btn plus" onclick="changeQty('${id}', 1)" ${item.qty >= item.stock ? 'disabled style="opacity:0.3"' : ''}>+</button>
        </div>
        <div class="ci-total">RWF ${fmt(lineTotal)}</div>
      </div>`;
  });

  container.innerHTML = html;
  updateTotals(subtotal);
  document.getElementById('checkoutBtn').disabled = false;
  calcChange();
}

function updateTotals(subtotal) {
  document.getElementById('subtotalDisplay').textContent = 'RWF ' + fmt(subtotal);
  document.getElementById('totalDisplay').textContent    = 'RWF ' + fmt(subtotal);
}

function fmt(n) { return Math.round(n).toLocaleString(); }

// ── Payment Method ───────────────────────────────────────
function selectPayment(el) {
  document.querySelectorAll('.pay-btn').forEach(b => b.classList.remove('selected'));
  el.classList.add('selected');
  paymentMethod = el.dataset.method;
  document.getElementById('amountPaidWrap').style.display =
    paymentMethod === 'cash' ? 'block' : 'none';
}

// ── Calc Change ──────────────────────────────────────────
function calcChange() {
  const total = getTotal();
  const paid  = parseFloat(document.getElementById('amountPaid').value) || 0;
  // Visual feedback only — actual change shown in receipt
}

function getTotal() {
  return Object.values(cart).reduce((s, i) => s + i.price * i.qty, 0);
}

// ── Process Checkout ────────────────────────────────────
async function processCheckout() {
  const ids = Object.keys(cart);
  if (ids.length === 0) return;

  const total      = getTotal();
  const amountPaid = parseFloat(document.getElementById('amountPaid').value) || total;
  const customerId = document.getElementById('customerSelect').value;

  if (paymentMethod === 'cash' && amountPaid < total) {
    alert('Amount received is less than the total. Please collect the correct amount.');
    return;
  }

  const btn = document.getElementById('checkoutBtn');
  btn.disabled = true;
  btn.textContent = '⏳ Processing…';

  const payload = {
    cart: Object.entries(cart).map(([id, item]) => ({
      product_id: id,
      qty:        item.qty,
      unit_price: item.price
    })),
    payment_method: paymentMethod,
    amount_paid:    amountPaid,
    customer_id:    customerId || null,
    total:          total
  };

  try {
    const res  = await fetch('process_sale.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify(payload)
    });
    const data = await res.json();

    if (data.success) {
      showReceipt(data.sale_id, total, amountPaid);
    } else {
      alert('Error: ' + (data.error || 'Sale failed. Please try again.'));
      btn.disabled = false;
      btn.textContent = '✅ Complete Sale';
    }
  } catch (e) {
    alert('Network error. Please try again.');
    btn.disabled = false;
    btn.textContent = '✅ Complete Sale';
  }
}

// ── Show Receipt ─────────────────────────────────────────
function showReceipt(saleId, total, amountPaid) {
  document.getElementById('receiptSaleId').textContent = 'Sale #' + saleId;

  let itemsHtml = '';
  Object.values(cart).forEach(item => {
    itemsHtml += `<div class="receipt-row">
      <span>${item.name} ×${item.qty}</span>
      <span>RWF ${fmt(item.price * item.qty)}</span>
    </div>`;
  });
  document.getElementById('receiptItems').innerHTML = itemsHtml;
  document.getElementById('rSubtotal').textContent = 'RWF ' + fmt(total);
  document.getElementById('rTotal').textContent    = 'RWF ' + fmt(total);

  if (paymentMethod === 'cash') {
    const change = amountPaid - total;
    document.getElementById('rChange').textContent = 'RWF ' + fmt(change);
    document.getElementById('receiptChange').style.display = 'block';
  } else {
    document.getElementById('receiptChange').style.display = 'none';
  }

  document.getElementById('receiptModal').classList.add('open');
}

// ── New Sale ─────────────────────────────────────────────
function newSale() {
  cart = {};
  document.getElementById('receiptModal').classList.remove('open');
  document.getElementById('amountPaid').value = '';
  document.getElementById('customerSelect').value = '';
  document.getElementById('productSearch').value = '';
  document.getElementById('checkoutBtn').textContent = '✅ Complete Sale';
  filterProducts('all');
  renderCart();
}

// ── Clear Cart ───────────────────────────────────────────
function clearCart() {
  if (Object.keys(cart).length === 0) return;
  if (confirm('Clear all items from the cart?')) {
    cart = {};
    renderCart();
  }
}

// ── Product Search ───────────────────────────────────────
document.getElementById('productSearch').addEventListener('input', function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll('.prod-card').forEach(card => {
    const name    = card.dataset.name.toLowerCase();
    const barcode = card.dataset.barcode.toLowerCase();
    card.style.display = (name.includes(q) || barcode.includes(q)) ? '' : 'none';
  });
  checkNoResults();
});

// Barcode: press Enter to add by barcode
document.getElementById('productSearch').addEventListener('keydown', function (e) {
  if (e.key === 'Enter') {
    const q = this.value.trim().toLowerCase();
    const card = document.querySelector(`.prod-card[data-barcode="${q}"]`);
    if (card) { addToCart(card); this.value = ''; }
  }
});

// ── Category Filter ──────────────────────────────────────
document.querySelectorAll('.cat-pill').forEach(pill => {
  pill.addEventListener('click', function () {
    document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
    this.classList.add('active');
    filterProducts(this.dataset.cat);
  });
});

function filterProducts(cat) {
  document.getElementById('productSearch').value = '';
  document.querySelectorAll('.prod-card').forEach(card => {
    card.style.display = (cat === 'all' || card.dataset.cat === cat) ? '' : 'none';
  });
  checkNoResults();
}

function checkNoResults() {
  const grid    = document.getElementById('productGrid');
  const visible = [...grid.querySelectorAll('.prod-card')].filter(c => c.style.display !== 'none');
  const existing = grid.querySelector('.no-results');
  if (existing) existing.remove();
  if (visible.length === 0) {
    grid.insertAdjacentHTML('beforeend',
      `<div class="no-results"><div class="nr-icon">🔍</div><div>No products found</div></div>`);
  }
}
</script>

</body>
</html>
