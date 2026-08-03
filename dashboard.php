<?php
// ============================================
// CRM Pro - User Dashboard
// File: user/dashboard.php
// ============================================
session_start();
require_once __DIR__ . '/../config/db.php';
requireLogin();
if ($_SESSION['role'] === 'admin') {
    header('Location: /crm-pro/admin/dashboard.php'); exit;
}
$user = currentUser();
$uid  = $user['id'];

// Stats for this user
$myCustomers = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE assigned_to=?");
$myCustomers->execute([$uid]);
$myCustomers = $myCustomers->fetchColumn();

$myTasksPending = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to=? AND status='pending'");
$myTasksPending->execute([$uid]);
$myTasksPending = $myTasksPending->fetchColumn();

$myTasksDone = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to=? AND status='done'");
$myTasksDone->execute([$uid]);
$myTasksDone = $myTasksDone->fetchColumn();

$myInvoices = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE created_by=?");
$myInvoices->execute([$uid]);
$myInvoices = $myInvoices->fetchColumn();

// My upcoming tasks
$upcomingTasks = $pdo->prepare("
  SELECT t.*, c.name as customer_name FROM tasks t
  LEFT JOIN customers c ON t.customer_id = c.id
  WHERE t.assigned_to=? AND t.status != 'done'
  ORDER BY t.due_date ASC LIMIT 5
");
$upcomingTasks->execute([$uid]);
$upcomingTasks = $upcomingTasks->fetchAll();

// My customers
$myRecentCustomers = $pdo->prepare("SELECT * FROM customers WHERE assigned_to=? ORDER BY created_at DESC LIMIT 5");
$myRecentCustomers->execute([$uid]);
$myRecentCustomers = $myRecentCustomers->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — CRM Pro</title>
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="page-header">
      <h1 class="page-title">My Dashboard</h1>
      <p class="page-subtitle">Good <?= date('H')<12?'morning':(date('H')<17?'afternoon':'evening') ?>, <?= htmlspecialchars($user['name']) ?>.</p>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">My Customers</div>
        <div class="stat-value"><?= $myCustomers ?></div>
        <div class="stat-meta">Assigned to me</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Pending Tasks</div>
        <div class="stat-value"><?= $myTasksPending ?></div>
        <div class="stat-meta"><?= $myTasksDone ?> completed</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">My Invoices</div>
        <div class="stat-value"><?= $myInvoices ?></div>
        <div class="stat-meta">Total created</div>
      </div>
    </div>

    <div class="grid-2">
      <!-- Upcoming Tasks -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">Upcoming Tasks</span>
          <a href="/crm-pro/user/tasks.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <?php if ($upcomingTasks): ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($upcomingTasks as $t): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px;background:var(--surface2);border-radius:var(--radius-sm);">
            <div style="width:8px;height:8px;border-radius:50%;flex-shrink:0;background:<?= $t['priority']==='high'?'var(--danger)':($t['priority']==='medium'?'var(--warn)':'var(--success)') ?>"></div>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:500;font-size:14px;"><?= htmlspecialchars($t['title']) ?></div>
              <div style="font-size:12px;color:var(--text-3);"><?= htmlspecialchars($t['customer_name'] ?? 'No customer') ?></div>
            </div>
            <div style="font-size:12px;color:<?= $t['due_date'] && $t['due_date'] < date('Y-m-d') ? 'var(--danger)' : 'var(--text-3)' ?>">
              <?= $t['due_date'] ? date('M d', strtotime($t['due_date'])) : '—' ?>
            </div>
            <span class="badge badge-<?= $t['status'] ?>"><?= str_replace('_',' ',$t['status']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <div class="empty-state"><p>No upcoming tasks. Great work! 🎉</p></div>
        <?php endif; ?>
      </div>

      <!-- My Customers -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">My Customers</span>
          <a href="/crm-pro/user/customers.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <?php if ($myRecentCustomers): ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($myRecentCustomers as $c): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px;background:var(--surface2);border-radius:var(--radius-sm);">
            <div class="user-avatar" style="width:32px;height:32px;font-size:13px;background:var(--accent-l);color:var(--accent);">
              <?= strtoupper(substr($c['name'],0,1)) ?>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:500;font-size:14px;"><?= htmlspecialchars($c['name']) ?></div>
              <div style="font-size:12px;color:var(--text-3);"><?= htmlspecialchars($c['email'] ?? $c['company'] ?? '—') ?></div>
            </div>
            <span class="badge badge-<?= $c['status'] ?>"><?= $c['status'] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <div class="empty-state"><p>No customers assigned yet.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="/crm-pro/assets/js/app.js"></script>
</body>
</html>
