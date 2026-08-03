<?php
// ============================================
// CRM Pro - Invoice Print/Preview Page
// File: admin/invoice_print.php
// ============================================
session_start();
require_once __DIR__ . '/../config/db.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /crm-pro/admin/invoices.php'); exit; }

$inv = $pdo->prepare("
  SELECT i.*, c.name as customer_name, c.email as customer_email, c.phone as customer_phone,
         c.company as customer_company, u.name as creator_name
  FROM invoices i
  LEFT JOIN customers c ON i.customer_id = c.id
  LEFT JOIN users u ON i.created_by = u.id
  WHERE i.id = ?
");
$inv->execute([$id]);
$inv = $inv->fetch();

if (!$inv) { echo "Invoice not found."; exit; }

$items = json_decode($inv['items'], true) ?: [];
$backUrl = $_SESSION['role'] === 'admin' ? '/crm-pro/admin/invoices.php' : '/crm-pro/user/invoices.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($inv['invoice_number']) ?> — CRM Pro</title>
  <link rel="stylesheet" href="/crm-pro/assets/css/style.css">
  <style>
    body { background: var(--bg); }
    .invoice-wrap { max-width: 860px; margin: 0 auto; padding: 32px 24px; }
    .action-bar { display: flex; gap: 12px; margin-bottom: 24px; }
    @media print {
      .action-bar { display: none; }
      body { background: #fff; }
      .invoice-wrap { padding: 0; }
    }
  </style>
</head>
<body>
<div class="invoice-wrap">
  <!-- Action Bar -->
  <div class="action-bar no-print">
    <a href="<?= $backUrl ?>" class="btn btn-secondary">← Back to Invoices</a>
    <button class="btn btn-primary" onclick="window.print()">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      Print / Save PDF
    </button>
  </div>

  <!-- Invoice Paper -->
  <div class="invoice-paper">
    <!-- Header -->
    <div class="invoice-head">
      <div>
        <div class="invoice-company">CRM<span style="color:var(--accent)"> Pro</span></div>
        <div class="invoice-company-sub">Customer Relationship Management</div>
        <div style="font-size:13px;color:var(--text-3);margin-top:8px;">crmpro@company.com</div>
      </div>
      <div style="text-align:right;">
        <div class="invoice-status-label">INVOICE</div>
        <div class="invoice-number"><?= htmlspecialchars($inv['invoice_number']) ?></div>
        <div style="margin-top:8px;">
          <span class="badge badge-<?= $inv['status'] ?>"><?= strtoupper($inv['status']) ?></span>
        </div>
      </div>
    </div>

    <!-- Meta: Bill To + Invoice Details -->
    <div class="invoice-meta">
      <div>
        <div class="invoice-meta-label">Bill To</div>
        <div class="invoice-meta-val" style="font-weight:600;font-size:15px;"><?= htmlspecialchars($inv['customer_name']) ?></div>
        <?php if ($inv['customer_company']): ?>
          <div class="invoice-meta-val"><?= htmlspecialchars($inv['customer_company']) ?></div>
        <?php endif; ?>
        <?php if ($inv['customer_email']): ?>
          <div class="invoice-meta-val" style="color:var(--accent)"><?= htmlspecialchars($inv['customer_email']) ?></div>
        <?php endif; ?>
        <?php if ($inv['customer_phone']): ?>
          <div class="invoice-meta-val"><?= htmlspecialchars($inv['customer_phone']) ?></div>
        <?php endif; ?>
      </div>
      <div>
        <div style="display:grid;gap:12px;">
          <div>
            <div class="invoice-meta-label">Invoice Date</div>
            <div class="invoice-meta-val"><?= date('F d, Y', strtotime($inv['created_at'])) ?></div>
          </div>
          <?php if ($inv['due_date']): ?>
          <div>
            <div class="invoice-meta-label">Due Date</div>
            <div class="invoice-meta-val" style="<?= $inv['due_date'] < date('Y-m-d') && $inv['status'] !== 'paid' ? 'color:var(--danger);font-weight:600;' : '' ?>">
              <?= date('F d, Y', strtotime($inv['due_date'])) ?>
            </div>
          </div>
          <?php endif; ?>
          <div>
            <div class="invoice-meta-label">Prepared By</div>
            <div class="invoice-meta-val"><?= htmlspecialchars($inv['creator_name']) ?></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Line Items -->
    <div class="invoice-items">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Description</th>
              <th style="text-align:right;">Qty</th>
              <th style="text-align:right;">Unit Price</th>
              <th style="text-align:right;">Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
              <td style="color:var(--text-3)"><?= $i+1 ?></td>
              <td><?= htmlspecialchars($item['desc']) ?></td>
              <td style="text-align:right;"><?= $item['qty'] ?></td>
              <td style="text-align:right;">₹<?= number_format($item['price'], 2) ?></td>
              <td style="text-align:right;font-weight:500;">₹<?= number_format($item['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Totals -->
    <div class="invoice-total-table">
      <div class="invoice-total-row">
        <span style="color:var(--text-3)">Subtotal</span>
        <span>₹<?= number_format($inv['subtotal'], 2) ?></span>
      </div>
      <div class="invoice-total-row">
        <span style="color:var(--text-3)">Tax (<?= $inv['tax'] ?>%)</span>
        <span>₹<?= number_format($inv['subtotal'] * ($inv['tax']/100), 2) ?></span>
      </div>
      <div class="invoice-total-row grand">
        <span>Total</span>
        <span style="color:var(--accent)">₹<?= number_format($inv['total'], 2) ?></span>
      </div>
    </div>

    <!-- Footer -->
    <div class="invoice-footer">
      <div style="border-top:1px solid var(--border);padding-top:24px;margin-top:48px;">
        Thank you for your business!<br>
        <span style="color:var(--accent)">CRM Pro</span> — Generated on <?= date('F d, Y') ?>
      </div>
    </div>
  </div>
</div>
<script src="/crm-pro/assets/js/app.js"></script>
</body>
</html>
