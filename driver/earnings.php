<?php
// RideConnect Driver Earnings Ledger
require_once __DIR__ . '/../config.php';
check_login('driver');

$driver_id = $_SESSION['driver_id'];
$earnings = [];
$total_earned = 0;

try {
    // Fetch completed trips logs with customer name and ratings received
    $stmt = $pdo->prepare("
        SELECT b.*, u.name as customer_name, r.rating as review_rating, r.comment as review_comment 
        FROM bookings b 
        LEFT JOIN users u ON b.user_id = u.id 
        LEFT JOIN reviews r ON r.booking_id = b.id 
        WHERE b.driver_id = ? AND b.status = 'Completed' 
        ORDER BY b.id DESC
    ");
    $stmt->execute([$driver_id]);
    $earnings = $stmt->fetchAll();

    // Sum earnings
    foreach ($earnings as $ride) {
        $total_earned += $ride['fare'];
    }

} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>My Earnings Ledger</h2>
            <p>Track your trip commissions, payouts, and customer reviews.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-primary"><i class="fas fa-desktop"></i> Go to Console</a>
        </div>
    </div>

    <!-- Stats row -->
    <div class="stats-grid animate-fade-in-up">
        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Gross Earnings</div>
                <div class="stat-val">₹<?php echo number_format($total_earned, 2); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Platform Commission (15%)</div>
                <div class="stat-val">₹<?php echo number_format($total_earned * 0.15, 2); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--danger); background-color: rgba(239, 68, 68, 0.15);"><i class="fas fa-hand-holding-usd"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Net Payout (85%)</div>
                <div class="stat-val" style="color: var(--success);">₹<?php echo number_format($total_earned * 0.85, 2); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success); background-color: rgba(16, 185, 129, 0.15);"><i class="fas fa-wallet"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Completed Trips</div>
                <div class="stat-val"><?php echo count($earnings); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--info); background-color: rgba(6, 182, 212, 0.15);"><i class="fas fa-route"></i></div>
        </div>
    </div>

    <!-- Earnings Logs Table -->
    <div class="glass-card dashboard-list-card animate-fade-in-up">
        <h4 style="margin-bottom: 1.5rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-history"></i> Completed Bookings Logs</h4>
        
        <?php if (count($earnings) === 0): ?>
            <div style="text-align: center; padding: 3rem 0; color: var(--text-muted);">
                <i class="fas fa-wallet" style="font-size: 3rem; opacity: 0.5; margin-bottom: 1rem;"></i>
                <h4>No earnings logged yet.</h4>
                <p style="font-size: 0.85rem;">Complete active booking rides to start generating revenue payouts.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Customer details</th>
                            <th>Route details</th>
                            <th>Trip Fare</th>
                            <th>Date / Schedule</th>
                            <th>Rating Received</th>
                            <th>Customer Feedback</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($earnings as $ride): ?>
                            <tr>
                                <td>#RC-<?php echo str_pad($ride['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.85rem;"><?php echo htmlspecialchars($ride['customer_name']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($ride['mobile_number']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 0.8rem; font-weight: 500;"><span style="color: #10b981;">From:</span> <?php echo htmlspecialchars($ride['pickup_location']); ?></div>
                                    <div style="font-size: 0.8rem; font-weight: 500; margin-top: 2px;"><span style="color: #ef4444;">To:</span> <?php echo htmlspecialchars($ride['destination']); ?></div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 2px;">Distance: <?php echo $ride['distance']; ?> km</div>
                                </td>
                                <td style="font-weight: 700; color: var(--primary-blue);">₹<?php echo number_format($ride['fare'], 2); ?></td>
                                <td style="font-size: 0.85rem;"><?php echo date('d M Y, h:i A', strtotime($ride['created_at'])); ?></td>
                                <td>
                                    <?php if ($ride['review_rating']): ?>
                                        <div style="color: var(--warning); font-size: 0.82rem;">
                                            <?php for ($i = 0; $i < $ride['review_rating']; $i++): ?>
                                                <i class="fas fa-star"></i>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.78rem;">No rating yet</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 0.82rem; max-width: 200px; font-style: italic; color: var(--text-muted);">
                                    <?php echo $ride['review_comment'] ? htmlspecialchars('"' . $ride['review_comment'] . '"') : '--'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
