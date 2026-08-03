<?php
// ============================================
// CRM Pro - User: My Customers
// File: user/customers.php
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
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $status  = $_POST['status'] ?? 'lead';
        if ($name) {
            $pdo->prepare("INSERT INTO customers (name,email,phone,company,status,assigned_to) VALUES (?,?,?,?,?,?)")
                ->execute([$name,$email,$phone,$company,$status,$uid]);
            $msg = 'Customer added.';
        } else { $msg = 'Name required.'; $msgType = 'danger'; }
    }

    if ($action === 'edit') {
        $id      = (int)($_POST['id'] ?? 0);
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $status  = $_POST['status'] ?? 'lead';
        if ($id && $name) {
            $pdo->prepare("UPDATE customers SET name=?,email=?,phone=?,company=?,status=? WHERE id=? AND assigned_to=?")
                ->execute([$name,$email,$phone,$company,$status,$id,$uid]);
            $msg = 'Customer updated.';
        }
    }

    if ($action === 'add_note') {
        $customer_id = (int)($_POST['customer_id'] ?? 0);
        $content     = trim($_POST['content'] ?? '');
        if ($customer_id && $content) {
            $pdo->prepare("INSERT INTO notes (customer_id,user_id,content) VALUES (?,?,?)")
                ->execute([$customer_id,$uid,$content]);
            $msg = 'Note added.';
        }
    }
}

$customers = $pdo->prepare("SELECT * FROM customers WHERE assigned_to=? ORDER BY created_at DESC");
$customers->execute([$uid]);
$customers = $customers->fetchAll();

// For notes modal - get customer for notes
$viewCid  = (int)($_GET['notes'] ?? 0);
$viewNotes = [];
$viewCust  = null;
if ($viewCid) {
    $s = $pdo->prepare("SELECT * FROM customers WHERE id=? AND assigned_to=?");
    $s->execute([$viewCid,$uid]);
    $viewCust = $s->fetch();
    if ($viewCust) {
        $sn = $pdo->prepare("SELECT n.*,u.name as author FROM notes n JOIN users u ON n.user_id=u.id WHERE n.customer_id=? ORDER BY n.created_at DESC");
        $sn->execute([$viewCid]);
        $viewNotes = $sn->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Customers — CRM Pro</title>
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title">My Customers</h1>
        <p class="page-subtitle">Customers assigned to you.</p>
      </div>
      <button class="btn btn-primary" onclick="openModal('modal-add-customer')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Customer
      </button>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msgType ?>" data-auto-dismiss><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Notes Modal (auto-open) -->
    <?php if ($viewCust): ?>
    <div class="modal-overlay open" id="modal-notes">
      <div class="modal">
        <div class="modal-header">
          <span class="modal-title">Notes — <?= htmlspecialchars($viewCust['name']) ?></span>
          <a href="/crm-pro/user/customers.php" class="modal-close">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </a>
        </div>
        <?php if ($viewNotes): ?>
        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:20px;">
          <?php foreach ($viewNotes as $n): ?>
          <div style="background:var(--surface2);border-radius:var(--radius-sm);padding:12px 14px;">
            <div style="font-size:13px;"><?= nl2br(htmlspecialchars($n['content'])) ?></div>
            <div style="font-size:11px;color:var(--text-3);margin-top:6px;"><?= htmlspecialchars($n['author']) ?> · <?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <p style="color:var(--text-3);font-size:13px;margin-bottom:16px;">No notes yet. Add the first one!</p>
        <?php endif; ?>
        <form method="POST">
          <input type="hidden" name="action" value="add_note">
          <input type="hidden" name="customer_id" value="<?= $viewCid ?>">
          <div class="form-group">
            <label class="form-label">Add Note</label>
            <textarea name="content" class="form-control" rows="3" required placeholder="Write a note..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">Save Note</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Company</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
          <tr>
            <td style="color:var(--text-3)"><?= $c['id'] ?></td>
            <td style="font-weight:500"><?= htmlspecialchars($c['name']) ?></td>
            <td>
              <?php if ($c['email']): ?>
                <a href="mailto:<?= htmlspecialchars($c['email']) ?>"><?= htmlspecialchars($c['email']) ?></a>
              <?php else: ?><span style="color:var(--text-3)">—</span><?php endif; ?>
            </td>
            <td><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
            <td><?= htmlspecialchars($c['company'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $c['status'] ?>"><?= $c['status'] ?></span></td>
            <td>
              <div class="flex gap-8">
                <button class="btn btn-secondary btn-sm" onclick="openEditCustomer(<?= htmlspecialchars(json_encode($c)) ?>)">Edit</button>
                <a href="?notes=<?= $c['id'] ?>" class="btn btn-ghost btn-sm">Notes</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$customers): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--text-3);padding:32px;">No customers assigned to you yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<!-- Add Customer Modal -->
<div class="modal-overlay" id="modal-add-customer">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Add Customer</span>
      <button class="modal-close" onclick="closeModal('modal-add-customer')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" required placeholder="John Smith">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" placeholder="john@example.com">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" placeholder="+1-555-0000">
        </div>
        <div class="form-group">
          <label class="form-label">Company</label>
          <input type="text" name="company" class="form-control" placeholder="Company Name">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <option value="lead">Lead</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">Add Customer</button>
    </form>
  </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal-overlay" id="modal-edit-customer">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Edit Customer</span>
      <button class="modal-close" onclick="closeModal('modal-edit-customer')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="ec-id">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" id="ec-name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" id="ec-email" class="form-control">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" id="ec-phone" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Company</label>
          <input type="text" name="company" id="ec-company" class="form-control">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" id="ec-status" class="form-control">
          <option value="lead">Lead</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">Save Changes</button>
    </form>
  </div>
</div>

<script src="/crm-pro/assets/js/app.js"></script>
<script>
function openEditCustomer(c) {
  document.getElementById('ec-id').value      = c.id;
  document.getElementById('ec-name').value    = c.name;
  document.getElementById('ec-email').value   = c.email || '';
  document.getElementById('ec-phone').value   = c.phone || '';
  document.getElementById('ec-company').value = c.company || '';
  document.getElementById('ec-status').value  = c.status;
  openModal('modal-edit-customer');
}
</script>
</body>
</html>
