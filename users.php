<?php
// ============================================
// CRM Pro - Admin: Manage Users
// File: admin/users.php
// ============================================
session_start();
require_once __DIR__ . '/../config/db.php';
requireAdmin();
$user = currentUser();

$msg = '';
$msgType = 'success';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? 'user';

        if ($name && $email && $password) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
                $stmt->execute([$name, $email, $hash, $role]);
                $msg = 'User added successfully.';
            } catch (PDOException $e) {
                $msg = 'Email already exists.';
                $msgType = 'danger';
            }
        } else {
            $msg = 'Please fill all required fields.';
            $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $id !== (int)$user['id']) {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            $msg = 'User deleted.';
        } else {
            $msg = 'Cannot delete yourself.';
            $msgType = 'danger';
        }
    }

    if ($action === 'edit') {
        $id    = (int)($_POST['id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = $_POST['role'] ?? 'user';
        if ($id && $name && $email) {
            $pdo->prepare("UPDATE users SET name=?,email=?,role=? WHERE id=?")->execute([$name,$email,$role,$id]);
            if (!empty($_POST['password'])) {
                $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash,$id]);
            }
            $msg = 'User updated.';
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Users — CRM Pro Admin</title>
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title">Users</h1>
        <p class="page-subtitle">Manage team members and access roles.</p>
      </div>
      <button class="btn btn-primary" onclick="openModal('modal-add-user')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add User
      </button>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msgType ?>" data-auto-dismiss><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td style="color:var(--text-3)"><?= $u['id'] ?></td>
            <td>
              <div class="flex-center gap-8">
                <div class="user-avatar" style="width:28px;height:28px;font-size:11px;"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                <span style="font-weight:500;"><?= htmlspecialchars($u['name']) ?></span>
              </div>
            </td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge <?= $u['role']==='admin' ? 'badge-active' : 'badge-pending' ?>"><?= $u['role'] ?></span></td>
            <td style="color:var(--text-3)"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
            <td>
              <div class="flex gap-8">
                <button class="btn btn-secondary btn-sm"
                  onclick="openEditUser(<?= htmlspecialchars(json_encode($u)) ?>)">Edit</button>
                <?php if ($u['id'] != $user['id']): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $u['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm"
                    onclick="return confirm('Delete this user?')">Delete</button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="modal-add-user">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Add New User</span>
      <button class="modal-close" onclick="closeModal('modal-add-user')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" required placeholder="John Doe">
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" required placeholder="john@example.com">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password *</label>
          <input type="password" name="password" class="form-control" required placeholder="Min 8 chars">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" class="form-control">
            <option value="user">User</option>
            <option value="admin">Admin</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">Add User</button>
    </form>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal-overlay" id="modal-edit-user">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Edit User</span>
      <button class="modal-close" onclick="closeModal('modal-edit-user')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST" id="edit-user-form">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-user-id">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" id="edit-user-name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" id="edit-user-email" class="form-control" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">New Password <span style="color:var(--text-3)">(leave blank to keep)</span></label>
          <input type="password" name="password" class="form-control" placeholder="••••••••">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" id="edit-user-role" class="form-control">
            <option value="user">User</option>
            <option value="admin">Admin</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">Save Changes</button>
    </form>
  </div>
</div>

<script src="/crm-pro/assets/js/app.js"></script>
<script>
function openEditUser(u) {
  document.getElementById('edit-user-id').value    = u.id;
  document.getElementById('edit-user-name').value  = u.name;
  document.getElementById('edit-user-email').value = u.email;
  document.getElementById('edit-user-role').value  = u.role;
  openModal('modal-edit-user');
}
</script>
</body>
</html>
