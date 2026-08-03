<?php
// ============================================
// CRM Pro - User Sidebar (shared partial)
// File: user/sidebar.php
// ============================================
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-text">CRM<span class="logo-dot"> Pro</span></div>
    <div class="logo-badge">My Portal</div>
  </div>

  <nav class="nav-section">
    <div class="nav-section-label">Main</div>
    <a href="/crm-pro/user/dashboard.php" class="nav-link">
      <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Dashboard
    </a>
    <a href="/crm-pro/user/customers.php" class="nav-link">
      <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      My Customers
    </a>
    <a href="/crm-pro/user/tasks.php" class="nav-link">
      <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
      My Tasks
    </a>
    <a href="/crm-pro/user/invoices.php" class="nav-link">
      <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      Invoices
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-pill">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?></div>
      <div class="user-pill-info">
        <div class="user-pill-name"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></div>
        <div class="user-pill-role">Team Member</div>
      </div>
    </div>
    <a href="/crm-pro/logout.php" class="nav-link mt-8" style="color:var(--danger);">
      <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Sign Out
    </a>
  </div>
</aside>
