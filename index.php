<?php
// ============================================
// CRM Pro - Login Page (index.php)
// File: index.php  (root of crm-pro/)
// ============================================
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '/crm-pro/admin/dashboard.php' : '/crm-pro/user/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/config/db.php';
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['email']   = $user['email'];
            header('Location: ' . ($user['role'] === 'admin' ? '/crm-pro/admin/dashboard.php' : '/crm-pro/user/dashboard.php'));
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please enter email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CRM Pro — Login</title>
  <meta name="description" content="CRM Pro — Customer Relationship Management Login">
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="login-logo-text">CRM<span class="login-logo-dot"> Pro</span></div>
      <div class="login-logo-sub">Customer Relationship Management</div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger" data-auto-dismiss><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <input
          type="email"
          id="email"
          name="email"
          class="form-control"
          placeholder="you@example.com"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
          required
          autocomplete="email"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          class="form-control"
          placeholder="••••••••"
          required
          autocomplete="current-password"
        >
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:12px;">
        Sign In
      </button>
    </form>

    <div class="text-center mt-24" style="color:var(--text-3);font-size:12px;line-height:1.8;">
    </div>
  </div>
</div>
<script src="/crm-pro/assets/js/app.js"></script>
</body>
</html>
