<?php
// RideConnect Admin: Manage Bookings Panel
require_once __DIR__ . '/../config.php';
check_login('admin');

// 1. ACTION: Cancel Booking
if (isset($_GET['cancel'])) {
    $cancel_id = intval($_GET['cancel']);
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT status, driver_id FROM bookings WHERE id = ? FOR UPDATE");
        $stmt->execute([$cancel_id]);
        $bk = $stmt->fetch();

        if ($bk && in_array($bk['status'], ['Pending', 'Accepted', 'Arrived'])) {
            $up = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
            $up->execute([$cancel_id]);

            if ($bk['driver_id']) {
                $up_drv = $pdo->prepare("UPDATE drivers SET status = 'Available' WHERE id = ?");
                $up_drv->execute([$bk['driver_id']]);
            }

            $pdo->commit();
            set_flash_message('success', "Booking request cancelled successfully.");
        } else {
            $pdo->rollBack();
            set_flash_message('warning', "Active or completed trips cannot be cancelled.");
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        set_flash_message('danger', "Database error: " . $e->getMessage());
    }
    header("Location: manage_bookings.php");
    exit;
}

// 2. ACTION: Delete Booking
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$del_id]);
        set_flash_message('success', "Booking record deleted from database.");
    } catch (PDOException $e) {
        set_flash_message('danger', "Failed to delete booking: " . $e->getMessage());
    }
    header("Location: manage_bookings.php");
    exit;
}

// Search & List Logic
$search = "";
$bookings = [];

try {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search = clean_input($_GET['search']);
        $wildcard = "%" . $search . "%";
        $stmt = $pdo->prepare("
            SELECT b.*, u.name as customer_account, d.name as driver_name 
            FROM bookings b 
            LEFT JOIN users u ON b.user_id = u.id 
            LEFT JOIN drivers d ON b.driver_id = d.id 
            WHERE b.passenger_name LIKE ? OR b.pickup_location LIKE ? OR b.destination LIKE ? OR b.status LIKE ? 
            ORDER BY b.id DESC
        ");
        $stmt->execute([$wildcard, $wildcard, $wildcard, $wildcard]);
        $bookings = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("
            SELECT b.*, u.name as customer_account, d.name as driver_name 
            FROM bookings b 
            LEFT JOIN users u ON b.user_id = u.id 
            LEFT JOIN drivers d ON b.driver_id = d.id 
            ORDER BY b.id DESC
        ");
        $bookings = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Manage Bookings</h2>
            <p>Admin Control Panel: Track passenger route requests, status, and cancel assignments.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-chevron-left"></i> Dashboard</a>
        </div>
    </div>

    <!-- Search Box -->
    <div class="glass-card search-container animate-fade-in-up">
        <form action="manage_bookings.php" method="GET" style="display: flex; gap: 1rem; width: 100%;">
            <input type="text" name="search" class="form-control search-input" placeholder="Search by passenger, route pickup/dest, or status..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <?php if (!empty($search)): ?>
                <a href="manage_bookings.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Bookings list -->
    <div class="glass-card dashboard-list-card animate-fade-in-up" style="margin-top: 1.5rem;">
        <?php if (count($bookings) === 0): ?>
            <p style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No bookings match filter criteria.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table" style="font-size: 0.85rem;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Passenger Details</th>
                            <th>Route (Pickup & Dest)</th>
                            <th>Vehicle & Fare</th>
                            <th>Driver Assigned</th>
                            <th>Scheduled Date</th>
                            <th>Status</th>
                            <th style="text-align: center; width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $row): ?>
                            <tr>
                                <td>RC-<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($row['passenger_name']); ?></div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($row['mobile_number']); ?></div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">Acct: <?php echo htmlspecialchars($row['customer_account'] ?: 'Guest'); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 0.8rem;"><span style="color: #10b981;">From:</span> <?php echo htmlspecialchars($row['pickup_location']); ?></div>
                                    <div style="font-size: 0.8rem; margin-top: 2px;"><span style="color: #ef4444;">To:</span> <?php echo htmlspecialchars($row['destination']); ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><i class="fas fa-car-side"></i> <?php echo htmlspecialchars($row['vehicle_type']); ?></div>
                                    <div style="font-weight: 700; color: var(--primary-blue); margin-top: 2px;">₹<?php echo number_format($row['fare'], 2); ?></div>
                                    <div style="font-size: 0.7rem; color: var(--text-muted);"><?php echo $row['distance']; ?> km</div>
                                </td>
                                <td>
                                    <?php if ($row['driver_name']): ?>
                                        <span style="font-weight: 500;"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($row['driver_name']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.78rem;">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 0.8rem;">
                                    <div><?php echo date('d M Y', strtotime($row['pickup_date'])); ?></div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);"><?php echo date('h:i A', strtotime($row['pickup_time'])); ?></div>
                                </td>
                                <td>
                                    <span class="status-badge badge-<?php echo strtolower($row['status']); ?>" style="font-size: 0.7rem; padding: 0.2rem 0.4rem;">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.3rem; justify-content: center; align-items: center;">
                                        <?php if (in_array($row['status'], ['Pending', 'Accepted', 'Arrived'])): ?>
                                            <a href="manage_bookings.php?cancel=<?php echo $row['id']; ?>" class="btn btn-secondary" style="padding: 0.3rem 0.5rem; font-size: 0.72rem;" title="Cancel Booking" onclick="return confirm('Confirm cancellation of booking request?');">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="manage_bookings.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding: 0.3rem 0.5rem; font-size: 0.72rem;" title="Delete Record" onclick="return confirm('WARNING: Confirm database deletion of booking record?');">
                                            <i class="fas fa-trash-alt"></i>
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

</div>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
