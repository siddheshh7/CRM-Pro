<?php
// ============================================
// CRM Pro - User: Invoices
// File: user/invoices.php
// ============================================
session_start();
require_once __DIR__ . '/../config/db.php';
requireLogin();
$user = currentUser();
$uid  = $user['id'];

$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $customer_id = (int)($_POST['customer_id'] ?? 0);
        $due_date    = $_POST['due_date'] ?: null;
        $tax         = (float)($_POST['tax'] ?? 18);
        $subtotal    = (float)($_POST['subtotal'] ?? 0);
        $total       = (float)($_POST['total'] ?? 0);
        $status      = $_POST['inv_status'] ?? 'draft';

        $items = [];
        if (isset($_POST['items'])) {
            foreach ($_POST['items'] as $item) {
                if (!empty($item['desc'])) {
                    $items[] = [
                        'desc'  => trim($item['desc']),
                        'qty'   => (float)($item['qty'] ?? 1),
                        'price' => (float)($item['price'] ?? 0),
                        'total' => (float)($item['qty'] ?? 1) * (float)($item['price'] ?? 0),
                    ];
                }
            }
        }

        if ($customer_id && !empty($items)) {
            $last   = $pdo->query("SELECT MAX(id) FROM invoices")->fetchColumn();
            $invNum = 'INV-' . str_pad(($last + 1), 4, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO invoices (invoice_number,customer_id,created_by,items,subtotal,tax,total,status,due_date) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$invNum,$customer_id,$uid,json_encode($items),$subtotal,$tax,$total,$status,$due_date]);
            $msg = "Invoice $invNum created.";
        } else {
            $msg = 'Select a customer and add at least one item.';
            $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) { $pdo->prepare("DELETE FROM invoices WHERE id=? AND created_by=?")->execute([$id,$uid]); $msg = 'Invoice deleted.'; }
    }
}

$invoices = $pdo->prepare("
  SELECT i.*, c.name as customer_name, c.email as customer_email
  FROM invoices i
  LEFT JOIN customers c ON i.customer_id = c.id
  WHERE i.created_by=?
  ORDER BY i.created_at DESC
");
$invoices->execute([$uid]);
$invoices = $invoices->fetchAll();

$myCustomers = $pdo->prepare("SELECT id,name,email FROM customers WHERE assigned_to=? ORDER BY name");
$myCustomers->execute([$uid]);
$myCustomers = $myCustomers->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoices — CRM Pro</title>
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
  <style>
    .inv-items-table th, .inv-items-table td { padding: 10px 12px; }
    .inv-items-table thead th { background: var(--surface2); font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: var(--text-3); }
    .inv-totals { display: flex; flex-direction: column; align-items: flex-end; margin-top: 16px; gap: 6px; }
    .inv-total-row { display: flex; gap: 32px; font-size: 14px; }
    .inv-total-row.grand { font-weight: 700; font-size: 16px; border-top: 1px solid var(--border); padding-top: 8px; }
    .inv-total-label { color: var(--text-3); min-width: 80px; text-align: right; }
    .inv-total-val { min-width: 80px; text-align: right; }
  </style>
</head>
<body>
<div class="layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title">Invoices</h1>
        <p class="page-subtitle">Invoices you have created.</p>
      </div>
      <button class="btn btn-primary" onclick="openModal('modal-create-invoice')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New Invoice
      </button>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msgType ?>" data-auto-dismiss><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Invoice #</th><th>Customer</th><th>Email</th><th>Total</th><th>Status</th><th>Due Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($invoices as $inv): ?>
          <tr>
            <td style="font-weight:600;color:var(--accent)"><?= htmlspecialchars($inv['invoice_number']) ?></td>
            <td style="font-weight:500"><?= htmlspecialchars($inv['customer_name'] ?? '—') ?></td>
            <td>
              <?php if ($inv['customer_email']): ?>
                <a href="mailto:<?= htmlspecialchars($inv['customer_email']) ?>"><?= htmlspecialchars($inv['customer_email']) ?></a>
              <?php else: ?><span style="color:var(--text-3)">—</span><?php endif; ?>
            </td>
            <td style="font-weight:600">₹<?= number_format($inv['total'], 2) ?></td>
            <td><span class="badge badge-<?= $inv['status'] ?>"><?= $inv['status'] ?></span></td>
            <td style="color:var(--text-3)"><?= $inv['due_date'] ? date('M d, Y', strtotime($inv['due_date'])) : '—' ?></td>
            <td>
              <div class="flex gap-8">
                <a href="/crm-pro/admin/invoice_print.php?id=<?= $inv['id'] ?>" target="_blank" class="btn btn-secondary btn-sm">View / Print</a>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete invoice?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$invoices): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--text-3);padding:32px;">No invoices yet. Create your first one!</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<!-- Create Invoice Modal -->
<div class="modal-overlay" id="modal-create-invoice">
  <div class="modal" style="max-width:720px;">
    <div class="modal-header">
      <span class="modal-title">Create Invoice</span>
      <button class="modal-close" onclick="closeModal('modal-create-invoice')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="subtotal" id="subtotal-val">
      <input type="hidden" name="total" id="total-val">

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Customer *</label>
          <select name="customer_id" class="form-control" required>
            <option value="">— Select customer —</option>
            <?php foreach ($myCustomers as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?><?= $c['email'] ? ' ('.$c['email'].')' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="inv_status" class="form-control">
            <option value="draft">Draft</option>
            <option value="sent">Sent</option>
            <option value="paid">Paid</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Due Date</label>
          <input type="date" name="due_date" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Tax Rate (%)</label>
          <input type="number" id="tax-rate" name="tax" class="form-control" value="18" min="0" max="100" step="0.1" oninput="recalculate()">
        </div>
      </div>

      <div style="margin:8px 0 12px;font-weight:600;font-size:14px;">Line Items</div>
      <div class="table-wrap" style="margin-bottom:12px;">
        <table class="inv-items-table">
          <thead><tr><th>Description</th><th style="width:90px;">Qty</th><th style="width:110px;">Unit Price (₹)</th><th style="width:90px;text-align:right;padding-right:12px;">Total</th><th style="width:40px;"></th></tr></thead>
          <tbody id="invoice-items-body"></tbody>
        </table>
      </div>
      <button type="button" class="btn btn-secondary btn-sm mb-16" onclick="addLineItem()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Line Item
      </button>

      <div class="inv-totals">
        <div class="inv-total-row"><span class="inv-total-label">Subtotal</span><span class="inv-total-val">₹<span id="subtotal-display">0.00</span></span></div>
        <div class="inv-total-row"><span class="inv-total-label">Tax</span><span class="inv-total-val">₹<span id="tax-display">0.00</span></span></div>
        <div class="inv-total-row grand"><span class="inv-total-label">Total</span><span class="inv-total-val" style="color:var(--accent)">₹<span id="total-display">0.00</span></span></div>
      </div>

      <button type="submit" class="btn btn-primary w-full mt-24" style="justify-content:center;">Create Invoice</button>
    </form>
  </div>
</div>

<script src="/crm-pro/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => { addLineItem(); });
</script>
</body>
</html>
