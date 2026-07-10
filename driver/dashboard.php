<?php
// RideConnect Driver Console Dashboard
require_once __DIR__ . '/../config.php';
check_login('driver');

$driver_id = $_SESSION['driver_id'];

// Fetch Driver & Vehicle details
try {
    $stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch();

    $stmt_v = $pdo->prepare("SELECT * FROM vehicles WHERE driver_id = ?");
    $stmt_v->execute([$driver_id]);
    $vehicle = $stmt_v->fetch();
    $vehicle_type = $vehicle ? $vehicle['vehicle_type'] : 'Sedan';

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// 1. ACTION: Toggle Status
if (isset($_POST['toggle_status'])) {
    $new_status = clean_input($_POST['status']);
    if (in_array($new_status, ['Available', 'Offline'])) {
        try {
            $up_stmt = $pdo->prepare("UPDATE drivers SET status = ? WHERE id = ?");
            $up_stmt->execute([$new_status, $driver_id]);
            $driver['status'] = $new_status;
            set_flash_message('success', "Your status is now: " . $new_status);
        } catch (PDOException $e) {
            set_flash_message('danger', "Failed to toggle status.");
        }
        header("Location: dashboard.php");
        exit;
    }
}

// 2. ACTION: Accept Booking
if (isset($_GET['accept'])) {
    $b_id = intval($_GET['accept']);
    try {
        $pdo->beginTransaction();

        // Ensure booking is still Pending
        $chk = $pdo->prepare("SELECT status, user_id FROM bookings WHERE id = ? FOR UPDATE");
        $chk->execute([$b_id]);
        $booking = $chk->fetch();

        if ($booking && $booking['status'] === 'Pending') {
            // Assign driver, change booking status
            $up_b = $pdo->prepare("UPDATE bookings SET driver_id = ?, status = 'Accepted' WHERE id = ?");
            $up_b->execute([$driver_id, $b_id]);

            // Set driver status to Busy
            $up_d = $pdo->prepare("UPDATE drivers SET status = 'Busy' WHERE id = ?");
            $up_d->execute([$driver_id]);

            // Notify passenger
            create_notification($pdo, $booking['user_id'], null, "Ride Request Accepted", "Your booking has been accepted by " . $driver['name'] . ". Check details in your tracker.");

            $pdo->commit();
            set_flash_message('success', "Booking accepted. Navigate to passenger location.");
        } else {
            $pdo->rollBack();
            set_flash_message('warning', "This booking has already been accepted or cancelled by someone else.");
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        set_flash_message('danger', "Database error: " . $e->getMessage());
    }
    header("Location: dashboard.php");
    exit;
}

// 3. ACTION: Update Ride Status (Arrived / Started / Completed)
if (isset($_POST['update_ride_status'])) {
    $b_id = intval($_POST['booking_id']);
    $new_status = clean_input($_POST['status']);
    
    if (in_array($new_status, ['Arrived', 'Active', 'Completed'])) {
        try {
            $pdo->beginTransaction();

            $stmt_b = $pdo->prepare("SELECT user_id, fare FROM bookings WHERE id = ?");
            $stmt_b->execute([$b_id]);
            $booking = $stmt_b->fetch();

            if ($booking) {
                // Update booking status
                $up_b = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
                $up_b->execute([$new_status, $b_id]);

                // Create passenger notification
                $title = "";
                $msg = "";
                if ($new_status === 'Arrived') {
                    $title = "Driver Arrived";
                    $msg = "Your driver has arrived at your pickup location. Please board the cab.";
                } elseif ($new_status === 'Active') {
                    $title = "Ride Started";
                    $msg = "Your journey has started. Drive safe! Track route inside booking tracker.";
                } elseif ($new_status === 'Completed') {
                    $title = "Ride Completed";
                    $msg = "You have safely arrived at your destination. Receipt invoice generated.";

                    // Update payment status to paid
                    $up_pay = $pdo->prepare("UPDATE payments SET payment_status = 'Paid' WHERE booking_id = ?");
                    $up_pay->execute([$b_id]);

                    // Free Driver status back to Available
                    $up_d = $pdo->prepare("UPDATE drivers SET status = 'Available' WHERE id = ?");
                    $up_d->execute([$driver_id]);
                }

                create_notification($pdo, $booking['user_id'], null, $title, $msg);
                
                $pdo->commit();
                set_flash_message('success', "Ride status updated to: " . $new_status);
            } else {
                $pdo->rollBack();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            set_flash_message('danger', "Failed to update status: " . $e->getMessage());
        }
    }
    header("Location: dashboard.php");
    exit;
}

// Fetch stats and lists for display
try {
    // 1. Completed trips count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE driver_id = ? AND status = 'Completed'");
    $stmt->execute([$driver_id]);
    $total_trips = $stmt->fetchColumn();

    // 2. Sum earnings
    $stmt = $pdo->prepare("SELECT SUM(fare) FROM bookings WHERE driver_id = ? AND status = 'Completed'");
    $stmt->execute([$driver_id]);
    $total_earnings = $stmt->fetchColumn() ?: 0;

    // 3. Current active ride assigned to driver
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE driver_id = ? AND status IN ('Accepted', 'Arrived', 'Active') LIMIT 1");
    $stmt->execute([$driver_id]);
    $active_ride = $stmt->fetch();

    // 4. Fetch available ride requests matching vehicle type
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE status = 'Pending' AND vehicle_type = ? ORDER BY id ASC");
    $stmt->execute([$vehicle_type]);
    $ride_requests = $stmt->fetchAll();

    // 5. Fetch recent driver notifications (Last 4)
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE driver_id = ? ORDER BY id DESC LIMIT 4");
    $stmt->execute([$driver_id]);
    $notifications = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">

    <!-- Header bar -->
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Driver Dashboard</h2>
            <p>Welcome back, <?php echo htmlspecialchars($driver['name']); ?>! Manage your status and rides.</p>
        </div>
        
        <!-- Toggle Status Form -->
        <div class="glass-card" style="padding: 0.5rem 1rem; display: flex; align-items: center; gap: 1rem;">
            <span style="font-size: 0.85rem; font-weight: 600;">Status:</span>
            <span class="status-badge <?php echo $driver['status'] === 'Available' ? 'badge-completed' : ($driver['status'] === 'Busy' ? 'badge-active' : 'badge-cancelled'); ?>">
                <?php echo $driver['status']; ?>
            </span>
            <form action="dashboard.php" method="POST" style="margin: 0;">
                <?php if ($driver['status'] === 'Offline'): ?>
                    <input type="hidden" name="status" value="Available">
                    <button type="submit" name="toggle_status" class="btn btn-success" style="padding: 0.35rem 0.8rem; font-size: 0.78rem;">
                        <i class="fas fa-toggle-on"></i> Go Online
                    </button>
                <?php else: ?>
                    <input type="hidden" name="status" value="Offline">
                    <button type="submit" name="toggle_status" class="btn btn-danger" style="padding: 0.35rem 0.8rem; font-size: 0.78rem;" <?php echo $driver['status'] == 'Busy' ? 'disabled title="Cannot go offline while on a ride"' : ''; ?>>
                        <i class="fas fa-toggle-off"></i> Go Offline
                    </button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Stats row -->
    <div class="stats-grid animate-fade-in-up">
        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">My Earnings</div>
                <div class="stat-val">₹<?php echo number_format($total_earnings, 2); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Trips Completed</div>
                <div class="stat-val"><?php echo $total_trips; ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success); background-color: rgba(16, 185, 129, 0.15);"><i class="fas fa-car"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Driver Rating</div>
                <div class="stat-val"><?php echo $driver['rating']; ?> / 5.0</div>
            </div>
            <div class="stat-icon" style="color: var(--warning); background-color: rgba(245, 158, 11, 0.15);"><i class="fas fa-star"></i></div>
        </div>

        <div class="glass-card stat-card">
            <div>
                <div class="stat-lbl">Vehicle Category</div>
                <div class="stat-val" style="font-size: 1.25rem; margin-top: 5px;"><?php echo htmlspecialchars($vehicle_type); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--info); background-color: rgba(6, 182, 212, 0.15);"><i class="fas fa-shuttle-van"></i></div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="dashboard-grid animate-fade-in-up">
        
        <!-- Left Area: Active Ride or Booking Offers -->
        <div style="display: flex; flex-direction: column; gap: 2rem;">
            
            <?php if ($active_ride): ?>
                <!-- ==================== RENDER ACTIVE RIDE PANEL ==================== -->
                <div class="glass-card" style="border: 2px solid var(--primary-light-blue); padding: 2rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--card-border); padding-bottom: 0.8rem; margin-bottom: 1rem;">
                        <h4 style="font-weight: 800; color: var(--primary-blue);"><i class="fas fa-spinner fa-spin"></i> Active Trip Console</h4>
                        <span class="status-badge badge-<?php echo strtolower($active_ride['status']); ?>"><?php echo $active_ride['status']; ?></span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 1.5rem; font-size: 0.9rem;">
                        <div>
                            <div style="margin-bottom: 0.6rem;"><strong>Booking ID:</strong> RC-<?php echo str_pad($active_ride['id'], 5, '0', STR_PAD_LEFT); ?></div>
                            <div style="margin-bottom: 0.6rem;"><strong>Passenger:</strong> <?php echo htmlspecialchars($active_ride['passenger_name']); ?></div>
                            <div style="margin-bottom: 0.6rem;"><strong>Contact Mobile:</strong> <?php echo htmlspecialchars($active_ride['mobile_number']); ?></div>
                            <div style="margin-bottom: 0.6rem;"><strong>Pickup:</strong> <?php echo htmlspecialchars($active_ride['pickup_location']); ?></div>
                            <div style="margin-bottom: 0.6rem;"><strong>Destination:</strong> <?php echo htmlspecialchars($active_ride['destination']); ?></div>
                        </div>
                        
                        <div style="background-color: var(--card-border); padding: 1rem; border-radius: 12px; display: flex; flex-direction: column; justify-content: space-between; text-align: center; border: 1px solid var(--card-border);">
                            <div>
                                <span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 500;">EST. FARE ON TRIP</span>
                                <h3 style="font-weight: 800; color: var(--primary-blue); margin-top: 5px;">₹<?php echo number_format($active_ride['fare'], 2); ?></h3>
                                <p style="font-size: 0.78rem; color: var(--text-muted);"><?php echo $active_ride['distance']; ?> km (~<?php echo $active_ride['duration']; ?> mins)</p>
                            </div>

                            <!-- State Updates Trigger Buttons -->
                            <form action="dashboard.php" method="POST" style="margin-top: 1rem;">
                                <input type="hidden" name="booking_id" value="<?php echo $active_ride['id']; ?>">
                                
                                <?php if ($active_ride['status'] === 'Accepted'): ?>
                                    <input type="hidden" name="status" value="Arrived">
                                    <button type="submit" name="update_ride_status" class="btn btn-primary" style="width: 100%;">
                                        <i class="fas fa-map-pin"></i> I Have Arrived
                                    </button>
                                <?php elseif ($active_ride['status'] === 'Arrived'): ?>
                                    <input type="hidden" name="status" value="Active">
                                    <button type="submit" name="update_ride_status" class="btn btn-success" style="width: 100%;">
                                        <i class="fas fa-play"></i> Start Journey
                                    </button>
                                <?php elseif ($active_ride['status'] === 'Active'): ?>
                                    <input type="hidden" name="status" value="Completed">
                                    <button type="submit" name="update_ride_status" class="btn btn-danger" style="width: 100%;">
                                        <i class="fas fa-flag-checkered"></i> Complete Journey
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- ==================== RENDER AVAILABLE OFFERS ==================== -->
                <div class="glass-card dashboard-list-card">
                    <div class="list-header">
                        <span class="list-title"><i class="fas fa-bell"></i> Incoming Ride Offers (<?php echo htmlspecialchars($vehicle_type); ?>)</span>
                    </div>

                    <?php if ($driver['status'] === 'Offline'): ?>
                        <div style="text-align: center; padding: 3rem 0; color: var(--text-muted);">
                            <i class="fas fa-toggle-off" style="font-size: 3rem; opacity: 0.5; margin-bottom: 1rem;"></i>
                            <h4>You are currently offline.</h4>
                            <p style="font-size: 0.85rem;">Toggle status to "Online" above to start receiving ride booking dispatch offers.</p>
                        </div>
                    <?php elseif (count($ride_requests) === 0): ?>
                        <div style="text-align: center; padding: 3rem 0; color: var(--text-muted);">
                            <i class="fas fa-clock" style="font-size: 3rem; opacity: 0.5; margin-bottom: 1rem; animation: floating 3s ease infinite;"></i>
                            <h4>Waiting for bookings...</h4>
                            <p style="font-size: 0.85rem;">Currently there are no open ride requests matching your vehicle category. This list updates automatically.</p>
                        </div>
                        <script>
                            // Auto-refresh offers page every 10 seconds if online
                            setTimeout(() => {
                                window.location.reload();
                            }, 10000);
                        </script>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="custom-table">
                                <thead>
                                    <tr>
                                        <th>Route Details</th>
                                        <th>Details</th>
                                        <th>Trip Fare</th>
                                        <th style="text-align: center;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ride_requests as $req): ?>
                                        <tr>
                                            <td>
                                                <div style="font-weight: 600; font-size: 0.85rem;"><i class="fas fa-map-pin" style="color: #10b981; font-size: 0.75rem;"></i> <?php echo htmlspecialchars($req['pickup_location']); ?></div>
                                                <div style="font-weight: 600; font-size: 0.85rem; margin-top: 4px;"><i class="fas fa-map-marker-alt" style="color: #ef4444; font-size: 0.75rem;"></i> <?php echo htmlspecialchars($req['destination']); ?></div>
                                            </td>
                                            <td style="font-size: 0.8rem; color: var(--text-muted);">
                                                <div>Distance: <?php echo $req['distance']; ?> km</div>
                                                <div>Luggage: <?php echo htmlspecialchars($req['luggage_option']); ?></div>
                                                <div>Passengers: <?php echo $req['passenger_count']; ?></div>
                                            </td>
                                            <td style="font-weight: 700; color: var(--primary-blue); font-size: 1.05rem;">₹<?php echo number_format($req['fare'], 2); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                                    <a href="dashboard.php?accept=<?php echo $req['id']; ?>" class="btn btn-success" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">
                                                        <i class="fas fa-check"></i> Accept
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Side Panel: Notification feed -->
        <div style="display: flex; flex-direction: column; gap: 2rem;">
            
            <!-- Quick Vehicle Info Card -->
            <div class="glass-card" style="padding: 1.5rem; text-align: center;">
                <h4 style="font-weight: 700; color: var(--primary-blue); margin-bottom: 0.5rem;"><i class="fas fa-taxi"></i> Vehicle Info</h4>
                <?php if ($vehicle): ?>
                    <p style="font-size: 1.05rem; font-weight: 700;"><?php echo htmlspecialchars($vehicle['color'] . ' ' . $vehicle['model']); ?></p>
                    <span class="status-badge badge-pending" style="font-size: 0.78rem; font-weight: bold;"><?php echo htmlspecialchars($vehicle['plate_number']); ?></span>
                <?php else: ?>
                    <p style="color: var(--danger);">No vehicle registered to driver.</p>
                <?php endif; ?>
            </div>

            <!-- Notifications Card -->
            <div class="glass-card" style="padding: 1.8rem;">
                <h4 style="margin-bottom: 1rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-bell"></i> Alerts Feed</h4>
                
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
