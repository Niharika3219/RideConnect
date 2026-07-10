<?php
// RideConnect Customer Dashboard
require_once __DIR__ . '/config.php';
check_login('user');

$user_id = $_SESSION['user_id'];

try {
    // 1. Fetch Stats
    // Total bookings count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_rides = $stmt->fetchColumn();

    // Active/Pending bookings count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('Pending', 'Accepted', 'Arrived', 'Active')");
    $stmt->execute([$user_id]);
    $active_rides = $stmt->fetchColumn();

    // Completed bookings count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'Completed'");
    $stmt->execute([$user_id]);
    $completed_rides = $stmt->fetchColumn();

    // Total spent
    $stmt = $pdo->prepare("SELECT SUM(fare) FROM bookings WHERE user_id = ? AND status = 'Completed'");
    $stmt->execute([$user_id]);
    $total_spent = $stmt->fetchColumn() ?: 0;

    // 2. Fetch Recent Rides (Last 3)
    $stmt = $pdo->prepare("
        SELECT b.*, d.name as driver_name 
        FROM bookings b 
        LEFT JOIN drivers d ON b.driver_id = d.id 
        WHERE b.user_id = ? 
        ORDER BY b.id DESC 
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $recent_rides = $stmt->fetchAll();

    // 3. Fetch Recent Notifications (Last 4)
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 4");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Query Error: " . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-container">
    
    <!-- Welcome Header -->
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <p>Ready to ride? Book your cab or track your ongoing bookings below.</p>
        </div>
        <div>
            <a href="bookride.php" class="btn btn-primary"><i class="fas fa-taxi"></i> Book New Ride</a>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="stats-grid animate-fade-in-up">
        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Total Bookings</div>
                <div class="stat-val"><?php echo $total_rides; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-history"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Ongoing Rides</div>
                <div class="stat-val"><?php echo $active_rides; ?></div>
            </div>
            <div class="stat-icon" style="color: var(--warning); background-color: rgba(245, 158, 11, 0.15);"><i class="fas fa-spinner fa-spin"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Completed Rides</div>
                <div class="stat-val"><?php echo $completed_rides; ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success); background-color: rgba(16, 185, 129, 0.15);"><i class="fas fa-check-circle"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Wallet Balance</div>
                <div class="stat-val">₹750.00</div>
            </div>
            <div class="stat-icon" style="color: var(--info); background-color: rgba(6, 182, 212, 0.15);"><i class="fas fa-wallet"></i></div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="dashboard-grid animate-fade-in-up">
        
        <!-- Left Column: Map Tracking and Recent Rides -->
        <div style="display: flex; flex-direction: column; gap: 2rem;">
            
            <!-- Map Card -->
            <div class="glass-card map-panel">
                <h4 style="margin-bottom: 0.8rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-compass"></i> Live Cab Tracking Map</h4>
                <div id="map-container"></div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.8rem; font-size: 0.82rem; color: var(--text-muted);">
                    <span><i class="fas fa-satellite"></i> Map simulation active</span>
                    <button class="btn btn-secondary" onclick="window.appMap.generateNearbyCabs()" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;"><i class="fas fa-sync"></i> Refresh Drivers</button>
                </div>
            </div>

            <!-- Recent Rides Table -->
            <div class="glass-card dashboard-list-card">
                <div class="list-header">
                    <span class="list-title"><i class="fas fa-route"></i> Recent Bookings</span>
                    <a href="history.php" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">View All</a>
                </div>
                
                <?php if (count($recent_rides) === 0): ?>
                    <div style="text-align: center; padding: 2rem 0; color: var(--text-muted);">
                        <i class="fas fa-car-side" style="font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <p>You haven't booked any rides yet!</p>
                        <a href="bookride.php" class="btn btn-primary" style="margin-top: 1rem;">Book Your First Ride</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Route</th>
                                    <th>Vehicle</th>
                                    <th>Fare</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_rides as $ride): ?>
                                    <tr>
                                        <td>#RC-<?php echo str_pad($ride['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td>
                                            <div style="font-weight: 600; font-size: 0.85rem;"><?php echo htmlspecialchars($ride['pickup_location']); ?></div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-arrow-down" style="font-size: 0.7rem; margin: 2px 0;"></i></div>
                                            <div style="font-weight: 600; font-size: 0.85rem;"><?php echo htmlspecialchars($ride['destination']); ?></div>
                                        </td>
                                        <td><i class="fas fa-car" style="color: var(--primary-blue);"></i> <?php echo htmlspecialchars($ride['vehicle_type']); ?></td>
                                        <td style="font-weight: 700;">₹<?php echo number_format($ride['fare'], 2); ?></td>
                                        <td style="font-size: 0.8rem;"><?php echo date('d M Y', strtotime($ride['pickup_date'])); ?></td>
                                        <td>
                                            <span class="status-badge badge-<?php echo strtolower($ride['status']); ?>">
                                                <?php echo htmlspecialchars($ride['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="bookride.php?track=<?php echo $ride['id']; ?>" class="btn btn-primary" style="padding: 0.35rem 0.7rem; font-size: 0.75rem;">
                                                <i class="fas <?php echo $ride['status'] == 'Completed' ? 'fa-receipt' : 'fa-eye'; ?>"></i> <?php echo $ride['status'] == 'Completed' ? 'Receipt' : 'Track'; ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Notifications & Profile Summary -->
        <div style="display: flex; flex-direction: column; gap: 2rem;">
            
            <!-- Quick Profile Card -->
            <div class="glass-card" style="text-align: center; padding: 1.8rem;">
                <div style="position: relative; display: inline-block;">
                    <img src="images/<?php echo htmlspecialchars($_SESSION['user_avatar'] ?: 'default_avatar.png'); ?>" alt="Avatar" style="width: 80px; height: 80px; border-radius: 50%; border: 3px solid var(--primary-blue); object-fit: cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
                </div>
                <h4 style="margin-top: 0.8rem; font-weight: 700;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h4>
                <p style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                <div style="display: flex; gap: 0.5rem; justify-content: center; margin-top: 1rem;">
                    <a href="profile.php" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;"><i class="fas fa-user-edit"></i> Edit Profile</a>
                </div>
            </div>

            <!-- Notifications Card -->
            <div class="glass-card" style="padding: 1.8rem;">
                <h4 style="margin-bottom: 1rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-bell"></i> Alerts & Notifications</h4>
                
                <?php if (count($notifications) === 0): ?>
                    <p style="font-size: 0.85rem; color: var(--text-muted); text-align: center;">No new alerts.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <?php foreach ($notifications as $noti): ?>
                            <div class="notification-item">
                                <div class="noti-icon"><i class="fas fa-envelope-open-text"></i></div>
                                <div class="noti-content">
                                    <h5><?php echo htmlspecialchars($noti['title']); ?></h5>
                                    <p><?php echo htmlspecialchars($noti['message']); ?></p>
                                    <span class="noti-time"><?php echo date('d M, h:i A', strtotime($noti['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
