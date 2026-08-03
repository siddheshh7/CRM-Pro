<?php
// ============================================
// CRM Pro - User: My Tasks
// File: user/tasks.php
// ============================================
session_start();
require_once __DIR__ . '/../config/db.php';
requireLogin();
$user = currentUser();
$uid  = $user['id'];

$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title       = trim($_POST['title'] ?? '');
        $desc        = trim($_POST['description'] ?? '');
        $priority    = $_POST['priority'] ?? 'medium';
        $customer_id = $_POST['customer_id'] ?: null;
        $due_date    = $_POST['due_date'] ?: null;
        if ($title) {
            $pdo->prepare("INSERT INTO tasks (title,description,status,priority,assigned_to,customer_id,due_date) VALUES (?,?,'pending',?,?,?,?)")
                ->execute([$title,$desc,$priority,$uid,$customer_id,$due_date]);
            $msg = 'Task created.';
        } else { $msg = 'Title required.'; $msgType = 'danger'; }
    }

    if ($action === 'update_status') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if ($id && in_array($status,['pending','in_progress','done'])) {
            $pdo->prepare("UPDATE tasks SET status=? WHERE id=? AND assigned_to=?")->execute([$status,$id,$uid]);
            $msg = 'Task updated.';
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) { $pdo->prepare("DELETE FROM tasks WHERE id=? AND assigned_to=?")->execute([$id,$uid]); $msg = 'Task deleted.'; }
    }
}

$filterStatus = $_GET['status'] ?? '';
$sql = "SELECT t.*, c.name as customer_name FROM tasks t LEFT JOIN customers c ON t.customer_id=c.id WHERE t.assigned_to=?";
$params = [$uid];
if ($filterStatus) { $sql .= " AND t.status=?"; $params[] = $filterStatus; }
$sql .= " ORDER BY FIELD(t.status,'pending','in_progress','done'), t.due_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$myCustomers = $pdo->prepare("SELECT id,name FROM customers WHERE assigned_to=? ORDER BY name");
$myCustomers->execute([$uid]);
$myCustomers = $myCustomers->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Tasks — CRM Pro</title>
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title">My Tasks</h1>
        <p class="page-subtitle">Track your assigned tasks and progress.</p>
      </div>
      <button class="btn btn-primary" onclick="openModal('modal-add-task')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Task
      </button>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msgType ?>" data-auto-dismiss><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="flex gap-8 mb-24">
      <a href="?" class="btn <?= !$filterStatus ? 'btn-primary' : 'btn-secondary' ?> btn-sm">All</a>
      <a href="?status=pending" class="btn <?= $filterStatus==='pending' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Pending</a>
      <a href="?status=in_progress" class="btn <?= $filterStatus==='in_progress' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">In Progress</a>
      <a href="?status=done" class="btn <?= $filterStatus==='done' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Done</a>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Title</th><th>Customer</th><th>Priority</th><th>Status</th><th>Due Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($tasks as $t): ?>
          <tr>
            <td>
              <div style="font-weight:500;"><?= htmlspecialchars($t['title']) ?></div>
              <?php if ($t['description']): ?>
                <div style="font-size:12px;color:var(--text-3);margin-top:2px;"><?= htmlspecialchars(mb_substr($t['description'],0,60)) . (mb_strlen($t['description'])>60?'…':'') ?></div>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($t['customer_name'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $t['priority'] ?>"><?= $t['priority'] ?></span></td>
            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <select name="status" class="form-control" style="width:auto;padding:4px 28px 4px 8px;font-size:12px;" onchange="this.form.submit()">
                  <option value="pending"     <?= $t['status']==='pending'     ?'selected':'' ?>>Pending</option>
                  <option value="in_progress" <?= $t['status']==='in_progress' ?'selected':'' ?>>In Progress</option>
                  <option value="done"        <?= $t['status']==='done'        ?'selected':'' ?>>Done</option>
                </select>
              </form>
            </td>
            <td style="color:<?= $t['due_date'] && $t['due_date'] < date('Y-m-d') && $t['status']!=='done' ? 'var(--danger)' : 'var(--text-3)' ?>">
              <?= $t['due_date'] ? date('M d, Y', strtotime($t['due_date'])) : '—' ?>
              <?php if ($t['due_date'] && $t['due_date'] < date('Y-m-d') && $t['status']!=='done'): ?>
                <span style="font-size:10px;display:block;font-weight:600;">OVERDUE</span>
              <?php endif; ?>
            </td>
            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete task?')">Delete</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$tasks): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-3);padding:32px;">No tasks found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<!-- Add Task Modal -->
<div class="modal-overlay" id="modal-add-task">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">New Task</span>
      <button class="modal-close" onclick="closeModal('modal-add-task')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Task Title *</label>
        <input type="text" name="title" class="form-control" required placeholder="e.g. Send follow-up email">
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" placeholder="Optional details..."></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-control">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Customer</label>
          <select name="customer_id" class="form-control">
            <option value="">— No customer —</option>
            <?php foreach ($myCustomers as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Due Date</label>
        <input type="date" name="due_date" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">Create Task</button>
    </form>
  </div>
</div>

<script src="/crm-pro/assets/js/app.js"></script>
</body>
</html>
