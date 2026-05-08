<?php
require_once __DIR__ . '/config/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>Unauthorized — Smart Supermarket</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans&display=swap" rel="stylesheet"/>
  <style>
    body { min-height:100vh; display:flex; align-items:center; justify-content:center;
           background:#0a3d1f; font-family:'DM Sans',sans-serif; color:#fff; text-align:center; }
    h1 { font-family:'Syne',sans-serif; font-size:80px; font-weight:800; color:#f0c040; margin:0; }
    h2 { font-family:'Syne',sans-serif; font-size:24px; margin:8px 0 16px; }
    p  { color:rgba(255,255,255,0.55); margin-bottom:32px; }
    a  { display:inline-block; padding:12px 28px; background:#27ae60; color:#fff;
         border-radius:10px; text-decoration:none; font-weight:600; }
    a:hover { background:#1e8449; }
  </style>
</head>
<body>
  <div>
    <h1>403</h1>
    <h2>Access Denied</h2>
    <p>You don't have permission to view that page.</p>
    <a href="javascript:history.back()">← Go Back</a>
  </div>
</body>
</html>
