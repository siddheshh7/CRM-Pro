<?php
// ============================================
// CRM Pro - Database Configuration
// File: config/db.php
// ============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'crm_pro');
define('DB_USER', 'root');
define('DB_PASS', '');  // XAMPP default = empty password

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// ============================================
// Session helper
// ============================================
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /crm-pro/index.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: /crm-pro/user/dashboard.php');
        exit;
    }
}

function currentUser() {
    return [
        'id'   => $_SESSION['user_id']   ?? null,
        'name' => $_SESSION['name']       ?? '',
        'role' => $_SESSION['role']       ?? 'user',
        'email'=> $_SESSION['email']      ?? '',
    ];
}
?>
