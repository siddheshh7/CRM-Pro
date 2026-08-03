// ============================================
// CRM Pro - Global JavaScript
// File: assets/js/app.js
// ============================================

// ============================================
// Toast Notifications
// ============================================
function showToast(message, type = 'default') {
  const container = document.getElementById('toast-container') || createToastContainer();
  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.style.background = type === 'success' ? 'var(--success)' :
                            type === 'danger'  ? 'var(--danger)'  :
                            'var(--text)';
  toast.textContent = message;
  container.appendChild(toast);
  requestAnimationFrame(() => toast.classList.add('show'));
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

function createToastContainer() {
  const div = document.createElement('div');
  div.id = 'toast-container';
  div.className = 'toast-container';
  document.body.appendChild(div);
  return div;
}

// ============================================
// Modal
// ============================================
function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.add('open');
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.remove('open');
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// Close modal on Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
  }
});

// ============================================
// Confirm Delete
// ============================================
function confirmDelete(message, callback) {
  if (confirm(message || 'Are you sure you want to delete this?')) {
    callback();
  }
}

// ============================================
// AJAX Helper
// ============================================
async function apiCall(url, method = 'GET', data = null) {
  const options = {
    method,
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
  };
  if (data) options.body = JSON.stringify(data);
  try {
    const res = await fetch(url, options);
    return await res.json();
  } catch (err) {
    showToast('Network error. Please try again.', 'danger');
    return null;
  }
}

// ============================================
// Invoice Line Items
// ============================================
let lineItemCount = 0;

function addLineItem(desc = '', qty = 1, price = 0) {
  const tbody = document.getElementById('invoice-items-body');
  if (!tbody) return;
  const idx = lineItemCount++;
  const row = document.createElement('tr');
  row.innerHTML = `
    <td><input type="text" name="items[${idx}][desc]" class="form-control" placeholder="Item description" value="${desc}" required></td>
    <td><input type="number" name="items[${idx}][qty]" class="form-control" placeholder="1" min="1" value="${qty}" oninput="recalculate()" required></td>
    <td><input type="number" name="items[${idx}][price]" class="form-control" placeholder="0.00" min="0" step="0.01" value="${price}" oninput="recalculate()" required></td>
    <td style="text-align:right;padding-right:12px;font-weight:500;" class="line-total">${(qty * price).toFixed(2)}</td>
    <td><button type="button" class="btn btn-ghost btn-sm" onclick="removeLineItem(this)">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button></td>
  `;
  tbody.appendChild(row);
  recalculate();
}

function removeLineItem(btn) {
  btn.closest('tr').remove();
  recalculate();
}

function recalculate() {
  let subtotal = 0;
  document.querySelectorAll('#invoice-items-body tr').forEach(row => {
    const qty   = parseFloat(row.querySelector('[name*="[qty]"]')?.value || 0);
    const price = parseFloat(row.querySelector('[name*="[price]"]')?.value || 0);
    const lineTotal = qty * price;
    const cell = row.querySelector('.line-total');
    if (cell) cell.textContent = lineTotal.toFixed(2);
    subtotal += lineTotal;
  });
  const taxRate = parseFloat(document.getElementById('tax-rate')?.value || 18) / 100;
  const tax   = subtotal * taxRate;
  const total = subtotal + tax;
  if (document.getElementById('subtotal-display')) document.getElementById('subtotal-display').textContent = subtotal.toFixed(2);
  if (document.getElementById('tax-display'))      document.getElementById('tax-display').textContent      = tax.toFixed(2);
  if (document.getElementById('total-display'))    document.getElementById('total-display').textContent    = total.toFixed(2);
  if (document.getElementById('subtotal-val'))     document.getElementById('subtotal-val').value           = subtotal.toFixed(2);
  if (document.getElementById('total-val'))        document.getElementById('total-val').value              = total.toFixed(2);
}

// ============================================
// Inline status update
// ============================================
async function updateStatus(endpoint, id, field, value) {
  const res = await apiCall(endpoint, 'POST', { id, field, value, action: 'update_field' });
  if (res && res.success) {
    showToast('Status updated', 'success');
  } else {
    showToast('Update failed', 'danger');
  }
}

// ============================================
// Init
// ============================================
document.addEventListener('DOMContentLoaded', () => {
  // Highlight active nav
  const current = window.location.pathname;
  document.querySelectorAll('.nav-link').forEach(link => {
    if (link.getAttribute('href') && current.endsWith(link.getAttribute('href').split('/').pop())) {
      link.classList.add('active');
    }
  });

  // Auto-dismiss alerts
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
    setTimeout(() => alert.remove(), 4000);
  });
});
