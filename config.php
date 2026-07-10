<?php
// RideConnect Configuration File

// Prevent direct access to includes
if (count(get_included_files()) == ((string)1) && basename(__FILE__) == basename($_SERVER['PHP_SELF'])) {
    header("Location: index.php");
    exit;
}

// Start Session if not already active
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials (Standard for XAMPP / WAMP)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rideconnect_db');

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // In production, log error instead of displaying. For development/college project:
    die("Database Connection Failed: " . $e->getMessage());
}

// Helper: Sanitize inputs to prevent XSS
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Helper: Set dynamic message notifications (flash messages)
function set_flash_message($type, $message) {
    $_SESSION['flash_msg'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'text' => $message
    ];
}

// Helper: Get and clear flash message
function get_flash_message() {
    if (isset($_SESSION['flash_msg'])) {
        $msg = $_SESSION['flash_msg'];
        unset($_SESSION['flash_msg']);
        return $msg;
    }
    return null;
}

// Helper: Check Login State
function redirect_if_logged_in($role = 'user') {
    if ($role == 'user' && isset($_SESSION['user_id'])) {
        header("Location: dashboard.php");
        exit;
    } elseif ($role == 'driver' && isset($_SESSION['driver_id'])) {
        header("Location: dashboard.php");
        exit;
    } elseif ($role == 'admin' && isset($_SESSION['admin_id'])) {
        header("Location: dashboard.php");
        exit;
    }
}

function check_login($role = 'user') {
    if ($role == 'user' && !isset($_SESSION['user_id'])) {
        set_flash_message('warning', 'Please login to access your dashboard.');
        header("Location: login.php");
        exit;
    } elseif ($role == 'driver' && !isset($_SESSION['driver_id'])) {
        set_flash_message('warning', 'Please login to access Driver Panel.');
        header("Location: login.php?role=driver");
        exit;
    } elseif ($role == 'admin' && !isset($_SESSION['admin_id'])) {
        set_flash_message('warning', 'Please login to access Admin Panel.');
        header("Location: admin/login.php");
        exit;
    }
}

// Helper: Add custom notifications
function create_notification($pdo, $user_id, $driver_id, $title, $message) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, driver_id, title, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $driver_id, $title, $message]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// App Constants
define('APP_NAME', 'RideConnect');
define('APP_SLOGAN', 'Smart Cab Booking System');
?>
