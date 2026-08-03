<?php
// ============================================
// CRM Pro - Logout
// File: logout.php
// ============================================
session_start();
session_destroy();
header('Location: /crm-pro/index.php');
exit;
?>
