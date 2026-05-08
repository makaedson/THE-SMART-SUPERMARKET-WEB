<?php
// ============================================================
//  Smart Supermarket — Login Page
//  Place this file in: smart_supermarket/login.php
// ============================================================

require_once __DIR__ . '/config/auth.php';

// Already logged in? Redirect to dashboard
if (!empty($_SESSION['user_id'])) {
    redirectToDashboard();
}

// Error messages
$errors = [
    'empty'   => 'Please enter your email and password.',
    'invalid' => 'Invalid email or password. Please try again.',
];
$errorMsg   = isset($_GET['error']) ? ($errors[$_GET['error']] ?? '') : '';
$loggedOut  = isset($_GET['logged_out']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Smart Supermarket — Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    /* ── CSS Variables ───────────────────────────── */
    :root {
      --green-dark:   #0a3d1f;
      --green-mid:    #145a32;
      --green-accent: #27ae60;
      --green-light:  #a9dfbf;
      --gold:         #f0c040;
      --white:        #f8fdf9;
      --card-bg:      rgba(255,255,255,0.06);
      --border:       rgba(255,255,255,0.12);
      --text-muted:   rgba(255,255,255,0.55);
      --error:        #e74c3c;
      --success:      #2ecc71;
      --radius:       14px;
      --transition:   0.3s cubic-bezier(0.4,0,0.2,1);
    }

    /* ── Reset ───────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    /* ── Body & Background ───────────────────────── */
    body {
      min-height: 100vh;
      font-family: 'DM Sans', sans-serif;
      background: var(--green-dark);
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      position: relative;
    }

    /* Animated background circles */
    body::before, body::after {
      content: '';
      position: fixed;
      border-radius: 50%;
      pointer-events: none;
    }
    body::before {
      width: 600px; height: 600px;
      background: radial-gradient(circle, rgba(39,174,96,0.18) 0%, transparent 70%);
      top: -150px; right: -150px;
      animation: floatA 8s ease-in-out infinite alternate;
    }
    body::after {
      width: 500px; height: 500px;
      background: radial-gradient(circle, rgba(240,192,64,0.10) 0%, transparent 70%);
      bottom: -120px; left: -100px;
      animation: floatB 10s ease-in-out infinite alternate;
    }

    @keyframes floatA {
      from { transform: translate(0, 0) scale(1); }
      to   { transform: translate(30px, 40px) scale(1.1); }
    }
    @keyframes floatB {
      from { transform: translate(0, 0) scale(1); }
      to   { transform: translate(-20px, -30px) scale(1.08); }
    }

    /* Grid texture overlay */
    .bg-grid {
      position: fixed; inset: 0; pointer-events: none; z-index: 0;
      background-image:
        linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
      background-size: 40px 40px;
    }

    /* ── Main Layout ─────────────────────────────── */
    .page-wrapper {
      position: relative; z-index: 1;
      display: flex;
      width: 100%; max-width: 980px;
      min-height: 560px;
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 40px 100px rgba(0,0,0,0.5);
      animation: slideUp 0.7s cubic-bezier(0.22,1,0.36,1) both;
    }
    @keyframes slideUp {
      from { opacity: 0; transform: translateY(40px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* ── Left Panel (branding) ───────────────────── */
    .left-panel {
      flex: 1;
      background: linear-gradient(145deg, var(--green-mid), var(--green-dark));
      padding: 60px 50px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
      border-right: 1px solid var(--border);
    }

    .left-panel::before {
      content: '';
      position: absolute;
      width: 320px; height: 320px;
      border-radius: 50%;
      border: 1px solid rgba(255,255,255,0.08);
      top: -80px; right: -80px;
    }
    .left-panel::after {
      content: '';
      position: absolute;
      width: 200px; height: 200px;
      border-radius: 50%;
      border: 1px solid rgba(255,255,255,0.05);
      bottom: 60px; left: -60px;
    }

    .brand-logo {
      display: flex; align-items: center; gap: 14px;
    }
    .logo-icon {
      width: 52px; height: 52px;
      background: var(--gold);
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 26px;
      box-shadow: 0 8px 24px rgba(240,192,64,0.35);
    }
    .brand-name {
      font-family: 'Syne', sans-serif;
      font-size: 20px;
      font-weight: 800;
      color: #fff;
      line-height: 1.1;
    }
    .brand-name span { color: var(--gold); }

    .left-content { position: relative; z-index: 1; }
    .left-content h1 {
      font-family: 'Syne', sans-serif;
      font-size: 38px;
      font-weight: 800;
      color: #fff;
      line-height: 1.15;
      margin-bottom: 18px;
    }
    .left-content h1 em {
      font-style: normal;
      color: var(--gold);
    }
    .left-content p {
      color: var(--text-muted);
      font-size: 15px;
      line-height: 1.7;
      max-width: 280px;
    }

    .feature-pills {
      display: flex; flex-direction: column; gap: 10px;
      position: relative; z-index: 1;
    }
    .pill {
      display: inline-flex; align-items: center; gap: 10px;
      background: rgba(255,255,255,0.06);
      border: 1px solid var(--border);
      border-radius: 50px;
      padding: 8px 16px;
      font-size: 13px;
      color: rgba(255,255,255,0.75);
      width: fit-content;
    }
    .pill-dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      background: var(--green-accent);
      box-shadow: 0 0 8px var(--green-accent);
    }

    /* ── Right Panel (form) ──────────────────────── */
    .right-panel {
      width: 420px;
      background: rgba(8, 35, 18, 0.92);
      backdrop-filter: blur(20px);
      padding: 60px 48px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .form-header { margin-bottom: 36px; }
    .form-header h2 {
      font-family: 'Syne', sans-serif;
      font-size: 28px;
      font-weight: 700;
      color: #fff;
      margin-bottom: 6px;
    }
    .form-header p { color: var(--text-muted); font-size: 14px; }

    /* ── Alert Banners ───────────────────────────── */
    .alert {
      padding: 12px 16px;
      border-radius: 10px;
      font-size: 13.5px;
      margin-bottom: 24px;
      display: flex; align-items: center; gap: 10px;
      animation: fadeIn 0.4s ease both;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-6px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .alert-error {
      background: rgba(231,76,60,0.12);
      border: 1px solid rgba(231,76,60,0.3);
      color: #f1948a;
    }
    .alert-success {
      background: rgba(46,204,113,0.1);
      border: 1px solid rgba(46,204,113,0.25);
      color: var(--green-light);
    }

    /* ── Form Fields ─────────────────────────────── */
    .field { margin-bottom: 20px; }

    .field label {
      display: block;
      font-size: 13px;
      font-weight: 500;
      color: rgba(255,255,255,0.6);
      margin-bottom: 8px;
      letter-spacing: 0.5px;
    }

    .input-wrap { position: relative; }
    .input-wrap .icon {
      position: absolute;
      left: 16px; top: 50%;
      transform: translateY(-50%);
      font-size: 16px;
      opacity: 0.4;
      pointer-events: none;
      transition: opacity var(--transition);
    }

    .field input {
      width: 100%;
      background: rgba(255,255,255,0.05);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      color: #fff;
      font-family: 'DM Sans', sans-serif;
      font-size: 15px;
      padding: 14px 16px 14px 44px;
      outline: none;
      transition: border-color var(--transition), background var(--transition), box-shadow var(--transition);
    }
    .field input::placeholder { color: rgba(255,255,255,0.25); }
    .field input:focus {
      border-color: var(--green-accent);
      background: rgba(39,174,96,0.06);
      box-shadow: 0 0 0 3px rgba(39,174,96,0.12);
    }
    .field input:focus + .icon,
    .input-wrap:focus-within .icon { opacity: 0.8; }

    /* toggle password visibility */
    .toggle-pass {
      position: absolute;
      right: 14px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none;
      cursor: pointer; font-size: 16px;
      opacity: 0.4;
      transition: opacity var(--transition);
      color: #fff;
    }
    .toggle-pass:hover { opacity: 0.9; }

    /* ── Submit Button ───────────────────────────── */
    .btn-login {
      width: 100%;
      padding: 15px;
      border: none; border-radius: var(--radius);
      background: linear-gradient(135deg, var(--green-accent), #1e8449);
      color: #fff;
      font-family: 'Syne', sans-serif;
      font-size: 16px;
      font-weight: 700;
      cursor: pointer;
      margin-top: 8px;
      position: relative; overflow: hidden;
      transition: transform var(--transition), box-shadow var(--transition);
      box-shadow: 0 6px 24px rgba(39,174,96,0.35);
      letter-spacing: 0.3px;
    }
    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 32px rgba(39,174,96,0.45);
    }
    .btn-login:active { transform: translateY(0); }
    .btn-login::after {
      content: '';
      position: absolute; inset: 0;
      background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
      opacity: 0;
      transition: opacity var(--transition);
    }
    .btn-login:hover::after { opacity: 1; }

    /* ── Footer Note ─────────────────────────────── */
    .form-footer {
      margin-top: 28px;
      text-align: center;
      font-size: 12.5px;
      color: var(--text-muted);
    }
    .form-footer span { color: var(--green-light); }

    /* ── Responsive ──────────────────────────────── */
    @media (max-width: 720px) {
      .left-panel { display: none; }
      .right-panel { width: 100%; padding: 48px 32px; }
      .page-wrapper { max-width: 420px; border-radius: 20px; }
    }
  </style>
</head>
<body>
  <div class="bg-grid"></div>

  <div class="page-wrapper">

    <!-- LEFT BRANDING PANEL -->
    <div class="left-panel">
      <div class="brand-logo">
        <div class="logo-icon">🛒</div>
        <div class="brand-name">Smart<br/><span>Supermarket</span></div>
      </div>

      <div class="left-content">
        <h1>Manage your store <em>smarter</em>.</h1>
        <p>A complete point-of-sale and inventory management platform built for modern supermarkets.</p>
      </div>

      <div class="feature-pills">
        <div class="pill"><span class="pill-dot"></span> Real-time inventory tracking</div>
        <div class="pill"><span class="pill-dot"></span> Multi-role access control</div>
        <div class="pill"><span class="pill-dot"></span> Sales & analytics dashboard</div>
      </div>
    </div>

    <!-- RIGHT FORM PANEL -->
    <div class="right-panel">
      <div class="form-header">
        <h2>Welcome back 👋</h2>
        <p>Sign in to your account to continue</p>
      </div>

      <?php if ($errorMsg): ?>
        <div class="alert alert-error">⚠️ <?= htmlspecialchars($errorMsg) ?></div>
      <?php endif; ?>

      <?php if ($loggedOut): ?>
        <div class="alert alert-success">✅ You have been logged out successfully.</div>
      <?php endif; ?>

      <form action="login_handler.php" method="POST" autocomplete="off">

        <div class="field">
          <label for="email">Email Address</label>
          <div class="input-wrap">
            <input
              type="email"
              id="email"
              name="email"
              placeholder="you@smartmarket.com"
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
              required
              autofocus
            />
            <span class="icon">✉️</span>
          </div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <input
              type="password"
              id="password"
              name="password"
              placeholder="Enter your password"
              required
            />
            <span class="icon">🔒</span>
            <button type="button" class="toggle-pass" onclick="togglePassword()" title="Show/hide password">👁️</button>
          </div>
        </div>

        <button type="submit" class="btn-login">Sign In →</button>
      </form>

      <div class="form-footer">
        Protected by role-based access control &nbsp;·&nbsp;
        <span>Smart Supermarket v1.0</span>
      </div>
    </div>

  </div>

  <script>
    function togglePassword() {
      const input = document.getElementById('password');
      const btn   = document.querySelector('.toggle-pass');
      if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
      } else {
        input.type = 'password';
        btn.textContent = '👁️';
      }
    }
  </script>
</body>
</html>
