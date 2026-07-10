<?php
// RideConnect Header Component
require_once __DIR__ . '/../config.php';

// Detect Active Page
$current_page = basename($_SERVER['PHP_SELF']);

// Determine active login type
$is_user = isset($_SESSION['user_id']);
$is_driver = isset($_SESSION['driver_id']);
$is_admin = isset($_SESSION['admin_id']);

// Determine if we are running in a subfolder (admin or driver)
$is_subfolder = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) || (strpos($_SERVER['PHP_SELF'], '/driver/') !== false);

$user_display_name = "";
if ($is_user) {
    $user_display_name = $_SESSION['user_name'];
} elseif ($is_driver) {
    $user_display_name = $_SESSION['driver_name'];
} elseif ($is_admin) {
    $user_display_name = "Admin (" . $_SESSION['admin_username'] . ")";
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> – Smart Cab Booking System</title>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Base Stylesheet -->
    <link rel="stylesheet" href="<?php echo $is_subfolder ? '../css/style.css' : 'css/style.css'; ?>">
</head>
<body>

    <!-- Loading Spinner Overlay -->
    <div id="loading-spinner">
        <div class="spinner"></div>
    </div>

    <!-- Navigation Header -->
    <header class="site-header">
        <div class="nav-container">
            <a href="<?php echo $is_subfolder ? '../index.php' : 'index.php'; ?>" class="logo-link">
                <i class="fas fa-taxi logo-icon"></i>
                <span><?php echo APP_NAME; ?></span>
            </a>

            <!-- Navigation Menu -->
            <ul class="nav-menu">
                <?php if ($is_admin): ?>
                    <li><a href="../admin/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="../admin/manage_bookings.php" class="nav-link <?php echo $current_page == 'manage_bookings.php' ? 'active' : ''; ?>">Bookings</a></li>
                    <li><a href="../admin/manage_drivers.php" class="nav-link <?php echo $current_page == 'manage_drivers.php' ? 'active' : ''; ?>">Drivers</a></li>
                    <li><a href="../admin/manage_users.php" class="nav-link <?php echo $current_page == 'manage_users.php' ? 'active' : ''; ?>">Customers</a></li>
                    <li><a href="../admin/manage_vehicles.php" class="nav-link <?php echo $current_page == 'manage_vehicles.php' ? 'active' : ''; ?>">Vehicles</a></li>
                <?php elseif ($is_driver): ?>
                    <li><a href="../driver/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Ride Console</a></li>
                    <li><a href="../driver/earnings.php" class="nav-link <?php echo $current_page == 'earnings.php' ? 'active' : ''; ?>">My Earnings</a></li>
                <?php else: ?>
                    <li><a href="index.php#home" class="nav-link">Home</a></li>
                    <li><a href="index.php#about" class="nav-link">About</a></li>
                    <li><a href="index.php#services" class="nav-link">Services</a></li>
                    <li><a href="index.php#contact" class="nav-link">Contact</a></li>
                    <?php if ($is_user): ?>
                        <li><a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                        <li><a href="bookride.php" class="nav-link <?php echo $current_page == 'bookride.php' ? 'active' : ''; ?>">Book Ride</a></li>
                        <li><a href="history.php" class="nav-link <?php echo $current_page == 'history.php' ? 'active' : ''; ?>">Rides</a></li>
                        <li><a href="profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">Profile</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <!-- Navigation Action Buttons -->
            <div class="nav-buttons">
                <!-- Theme Toggle -->
                <button type="button" class="theme-toggle-btn" id="theme-toggle" title="Toggle Light/Dark Theme">
                    <i class="fas fa-moon"></i>
                </button>

                <?php if ($is_user || $is_driver || $is_admin): ?>
                    <span class="user-greeting" style="font-size: 0.9rem; font-weight: 500; display: none;">Hi, <?php echo explode(' ', $user_display_name)[0]; ?></span>
                    <a href="<?php echo $is_subfolder ? '../logout.php' : 'logout.php'; ?>" class="btn btn-outline" style="padding: 0.5rem 1rem;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="<?php echo $is_subfolder ? '../login.php' : 'login.php'; ?>" class="btn btn-secondary" style="padding: 0.5rem 1rem;">Login</a>
                    <a href="<?php echo $is_subfolder ? '../register.php' : 'register.php'; ?>" class="btn btn-primary" style="padding: 0.5rem 1rem;">Register</a>
                <?php endif; ?>

                <!-- Mobile Menu Button -->
                <button class="mobile-nav-toggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Alert Container -->
    <div class="dashboard-container" style="margin-top: 1rem; margin-bottom: 0; padding-top: 0; padding-bottom: 0;">
        <?php 
        $flash = get_flash_message();
        if ($flash): 
        ?>
            <div class="alert alert-<?php echo $flash['type']; ?> animate-fade-in" style="margin-bottom: 1rem;">
                <i class="fas <?php 
                    echo $flash['type'] == 'success' ? 'fa-check-circle' : 
                        ($flash['type'] == 'danger' ? 'fa-exclamation-circle' : 
                        ($flash['type'] == 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle')); 
                ?>"></i>
                <div><?php echo $flash['text']; ?></div>
            </div>
        <?php endif; ?>
    </div>
