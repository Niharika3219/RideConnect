<?php
// RideConnect Admin Dashboard Console
require_once __DIR__ . '/../config.php';
check_login('admin');

try {
    // 1. STATS: Total Users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt->fetchColumn();

    // 2. STATS: Total Drivers
    $stmt = $pdo->query("SELECT COUNT(*) FROM drivers");
    $total_drivers = $stmt->fetchColumn();

    // 3. STATS: Total Bookings
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    $total_bookings = $stmt->fetchColumn();

    // 4. STATS: Total Revenue (Paid payments)
    $stmt = $pdo->query("SELECT SUM(amount) FROM payments WHERE payment_status = 'Paid'");
    $total_revenue = $stmt->fetchColumn() ?: 0;

    // 5. LIST: Recent Bookings (Last 5)
    $stmt = $pdo->query("
        SELECT b.*, u.name as customer_name, d.name as driver_name 
        FROM bookings b 
        LEFT JOIN users u ON b.user_id = u.id 
        LEFT JOIN drivers d ON b.driver_id = d.id 
        ORDER BY b.id DESC 
        LIMIT 5
    ");
    $recent_bookings = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Admin Control Panel</h2>
            <p>System Overview: Monitor registered users, drivers, vehicles, and billing reports.</p>
        </div>
    </div>

    <!-- Stats grid -->
    <div class="stats-grid animate-fade-in-up">
        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Total Passengers</div>
                <div class="stat-val"><?php echo $total_users; ?></div>
            </div>
            <div class="stat-icon" style="color: var(--primary-blue); background-color: var(--glow-color);"><i class="fas fa-users"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Active Drivers</div>
                <div class="stat-val"><?php echo $total_drivers; ?></div>
            </div>
            <div class="stat-icon" style="color: var(--info); background-color: rgba(6, 182, 212, 0.15);"><i class="fas fa-user-tie"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Total Bookings</div>
                <div class="stat-val"><?php echo $total_bookings; ?></div>
            </div>
            <div class="stat-icon" style="color: var(--warning); background-color: rgba(245, 158, 11, 0.15);"><i class="fas fa-receipt"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Total Revenue</div>
                <div class="stat-val" style="color: var(--success);">₹<?php echo number_format($total_revenue, 2); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success); background-color: rgba(16, 185, 129, 0.15);"><i class="fas fa-coins"></i></div>
        </div>
    </div>

    <!-- Admin shortcut grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem;" class="animate-fade-in-up">
        <a href="manage_bookings.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 1.25rem;"><i class="fas fa-route"></i> Manage Bookings</a>
        <a href="manage_drivers.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 1.25rem;"><i class="fas fa-user-edit"></i> Manage Drivers</a>
        <a href="manage_users.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 1.25rem;"><i class="fas fa-users-cog"></i> Manage Customers</a>
        <a href="manage_vehicles.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 1.25rem;"><i class="fas fa-shuttle-van"></i> Manage Vehicles</a>
        <a href="manage_payments.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 1.25rem;"><i class="fas fa-file-invoice-dollar"></i> View Payments</a>
        <a href="manage_reviews.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 1.25rem;"><i class="fas fa-star"></i> View Reviews</a>
    </div>

    <!-- Recent Rides list -->
    <div class="glass-card dashboard-list-card animate-fade-in-up">
        <div class="list-header">
            <span class="list-title"><i class="fas fa-list"></i> Recent Bookings Logs</span>
            <a href="manage_bookings.php" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">View All Bookings</a>
        </div>

        <?php if (count($recent_bookings) === 0): ?>
            <div style="text-align: center; padding: 2rem 0; color: var(--text-muted);">
                <p>No bookings logged on system.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Passenger Name</th>
                            <th>Pickup / Destination Route</th>
                            <th>Vehicle Requested</th>
                            <th>Driver Assigned</th>
                            <th>Gross Fare</th>
                            <th>Trip Status</th>
                            <th>Scheduled Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_bookings as $booking): ?>
                            <tr>
                                <td>#RC-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong></td>
                                <td>
                                    <div style="font-size: 0.8rem;"><span style="color: #10b981;">From:</span> <?php echo htmlspecialchars($booking['pickup_location']); ?></div>
                                    <div style="font-size: 0.8rem; margin-top: 2px;"><span style="color: #ef4444;">To:</span> <?php echo htmlspecialchars($booking['destination']); ?></div>
                                </td>
                                <td><span style="font-size: 0.85rem;"><i class="fas fa-car" style="color: var(--primary-blue);"></i> <?php echo htmlspecialchars($booking['vehicle_type']); ?></span></td>
                                <td>
                                    <?php if ($booking['driver_name']): ?>
                                        <span style="font-size: 0.85rem;"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($booking['driver_name']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem;">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 700;">₹<?php echo number_format($booking['fare'], 2); ?></td>
                                <td>
                                    <span class="status-badge badge-<?php echo strtolower($booking['status']); ?>">
                                        <?php echo htmlspecialchars($booking['status']); ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.82rem;"><?php echo date('d M Y, h:i A', strtotime($booking['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
