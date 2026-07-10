<?php
// RideConnect Ride History & Receipts
require_once __DIR__ . '/config.php';
check_login('user');

$user_id = $_SESSION['user_id'];
$invoice_booking = null;
$invoice_driver = null;
$invoice_vehicle = null;
$invoice_payment = null;

// STATE: If viewing invoice receipt
if (isset($_GET['invoice'])) {
    $invoice_id = intval($_GET['invoice']);
    try {
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = 'Completed'");
        $stmt->execute([$invoice_id, $user_id]);
        $invoice_booking = $stmt->fetch();

        if ($invoice_booking) {
            // Fetch driver details
            if ($invoice_booking['driver_id']) {
                $stmt_d = $pdo->prepare("SELECT name, phone FROM drivers WHERE id = ?");
                $stmt_d->execute([$invoice_booking['driver_id']]);
                $invoice_driver = $stmt_d->fetch();

                $stmt_v = $pdo->prepare("SELECT model, plate_number FROM vehicles WHERE driver_id = ?");
                $stmt_v->execute([$invoice_booking['driver_id']]);
                $invoice_vehicle = $stmt_v->fetch();
            }

            // Fetch payment details
            $stmt_p = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ?");
            $stmt_p->execute([$invoice_id]);
            $invoice_payment = $stmt_p->fetch();
        }
    } catch (PDOException $e) {
        set_flash_message('danger', "Error: " . $e->getMessage());
    }
}

// Handle Ratings & Reviews submission from History
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $b_id = intval($_POST['booking_id']);
    $rating = intval($_POST['rating']);
    $comment = clean_input($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        set_flash_message('danger', "Please select a rating between 1 and 5 stars.");
    } else {
        try {
            // Check if review already exists
            $chk = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ?");
            $chk->execute([$b_id]);
            if ($chk->rowCount() > 0) {
                set_flash_message('warning', "You have already reviewed this ride.");
            } else {
                $stmt = $pdo->prepare("INSERT INTO reviews (booking_id, rating, comment) VALUES (?, ?, ?)");
                $stmt->execute([$b_id, $rating, $comment]);

                // Update Driver average rating
                $get_drv = $pdo->prepare("SELECT driver_id FROM bookings WHERE id = ?");
                $get_drv->execute([$b_id]);
                $drv_id = $get_drv->fetchColumn();

                if ($drv_id) {
                    $avg_stmt = $pdo->prepare("
                        SELECT AVG(r.rating) 
                        FROM reviews r 
                        JOIN bookings b ON r.booking_id = b.id 
                        WHERE b.driver_id = ?
                    ");
                    $avg_stmt->execute([$drv_id]);
                    $new_avg = round($avg_stmt->fetchColumn(), 2);

                    $up_drv = $pdo->prepare("UPDATE drivers SET rating = ? WHERE id = ?");
                    $up_drv->execute([$new_avg, $drv_id]);
                }

                set_flash_message('success', "Thank you! Your feedback has been submitted.");
            }
        } catch (PDOException $e) {
            set_flash_message('danger', "Failed to submit review: " . $e->getMessage());
        }
    }
    header("Location: history.php");
    exit;
}

// Search Logic
$search_query = "";
$bookings = [];

try {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search_query = clean_input($_GET['search']);
        $search_wildcard = "%" . $search_query . "%";
        
        $stmt = $pdo->prepare("
            SELECT b.*, d.name as driver_name 
            FROM bookings b 
            LEFT JOIN drivers d ON b.driver_id = d.id 
            WHERE b.user_id = ? 
              AND (b.pickup_location LIKE ? OR b.destination LIKE ? OR b.vehicle_type LIKE ? OR b.status LIKE ?) 
            ORDER BY b.id DESC
        ");
        $stmt->execute([$user_id, $search_wildcard, $search_wildcard, $search_wildcard, $search_wildcard]);
        $bookings = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare("
            SELECT b.*, d.name as driver_name 
            FROM bookings b 
            LEFT JOIN drivers d ON b.driver_id = d.id 
            WHERE b.user_id = ? 
            ORDER BY b.id DESC
        ");
        $stmt->execute([$user_id]);
        $bookings = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    die("Query Error: " . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-container">

    <?php if ($invoice_booking): ?>
        <!-- ==================== RENDER INVOICE RECEIPT ==================== -->
        <div style="max-width: 600px; margin: 3rem auto;">
            
            <div id="receipt-print-area" class="glass-card" style="padding: 3rem; background: #ffffff; color: #1e2937; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                <!-- Invoice Header -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #e2e8f0; padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
                    <div>
                        <h2 style="font-weight: 800; color: #2563eb; margin: 0; display: flex; align-items: center; gap: 0.5rem;"><i class="fas fa-taxi"></i> RideConnect</h2>
                        <span style="font-size: 0.8rem; color: #6b7280; font-weight: 500;">Invoice Receipt</span>
                    </div>
                    <div style="text-align: right;">
                        <h4 style="margin: 0; font-weight: 700; color: #2563eb;">RC-<?php echo str_pad($invoice_booking['id'], 5, '0', STR_PAD_LEFT); ?></h4>
                        <span style="font-size: 0.8rem; color: #6b7280;"><?php echo date('d M Y, h:i A', strtotime($invoice_booking['created_at'])); ?></span>
                    </div>
                </div>

                <!-- Customer & Driver details -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; font-size: 0.88rem;">
                    <div>
                        <h5 style="font-weight: 700; color: #6b7280; text-transform: uppercase; margin-bottom: 0.4rem;">Customer</h5>
                        <div><strong>Name:</strong> <?php echo htmlspecialchars($invoice_booking['passenger_name']); ?></div>
                        <div><strong>Phone:</strong> <?php echo htmlspecialchars($invoice_booking['mobile_number']); ?></div>
                        <div><strong>Account Email:</strong> <?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
                    </div>
                    <div>
                        <h5 style="font-weight: 700; color: #6b7280; text-transform: uppercase; margin-bottom: 0.4rem;">Driver & Cab</h5>
                        <?php if ($invoice_driver): ?>
                            <div><strong>Driver Name:</strong> <?php echo htmlspecialchars($invoice_driver['name']); ?></div>
                            <div><strong>Phone:</strong> <?php echo htmlspecialchars($invoice_driver['phone']); ?></div>
                            <div><strong>Cab Model:</strong> <?php echo htmlspecialchars($invoice_vehicle['model'] . ' (' . $invoice_vehicle['plate_number'] . ')'); ?></div>
                        <?php else: ?>
                            <div style="color: #ef4444;">No Driver Assigned</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Journey details -->
                <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem; font-size: 0.88rem;">
                    <h5 style="font-weight: 700; color: #6b7280; text-transform: uppercase; margin-bottom: 0.6rem;"><i class="fas fa-route"></i> Ride Journey</h5>
                    <div style="margin-bottom: 0.5rem;"><strong>Pickup:</strong> <?php echo htmlspecialchars($invoice_booking['pickup_location']); ?></div>
                    <div style="margin-bottom: 0.5rem;"><strong>Destination:</strong> <?php echo htmlspecialchars($invoice_booking['destination']); ?></div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 0.5rem; margin-top: 0.5rem; color: #4b5563;">
                        <span>Distance: <?php echo $invoice_booking['distance']; ?> km</span>
                        <span>Duration: <?php echo $invoice_booking['duration']; ?> mins</span>
                        <span>Luggage: <?php echo htmlspecialchars($invoice_booking['luggage_option']); ?></span>
                    </div>
                </div>

                <!-- Bill breakdown -->
                <div style="font-size: 0.9rem;">
                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0;">
                        <span>Base Ride Fare:</span>
                        <span>₹<?php echo number_format($invoice_booking['fare'] * 0.9, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0;">
                        <span>Service Taxes & Insurance:</span>
                        <span>₹<?php echo number_format($invoice_booking['fare'] * 0.1, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 2px solid #e2e8f0; padding: 0.8rem 0; font-weight: 800; font-size: 1.1rem; color: #2563eb;">
                        <span>Grand Total Paid:</span>
                        <span>₹<?php echo number_format($invoice_booking['fare'], 2); ?></span>
                    </div>
                    
                    <div style="border-top: 1px solid #e2e8f0; padding-top: 1rem; margin-top: 0.5rem; font-size: 0.8rem; color: #6b7280; display: flex; justify-content: space-between;">
                        <span><strong>Payment Method:</strong> <?php echo $invoice_payment ? htmlspecialchars($invoice_payment['payment_method']) : 'Cash'; ?></span>
                        <span><strong>TXN ID:</strong> <?php echo $invoice_payment && $invoice_payment['transaction_id'] ? htmlspecialchars($invoice_payment['transaction_id']) : 'CASH_RECEIPT'; ?></span>
                        <span style="color: #10b981; font-weight: 700;">PAID <i class="fas fa-check-circle"></i></span>
                    </div>
                </div>
            </div>

            <!-- Print Actions -->
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button onclick="window.print();" class="btn btn-primary" style="flex: 1;"><i class="fas fa-print"></i> Print Invoice Receipt</button>
                <a href="history.php" class="btn btn-secondary" style="flex: 1;"><i class="fas fa-history"></i> Return to Logs</a>
            </div>

        </div>

    <?php else: ?>
        <!-- ==================== RENDER HISTORY TABLE & SEARCH ==================== -->
        
        <div class="dashboard-header animate-fade-in">
            <div class="user-welcome">
                <h2>Ride History</h2>
                <p>View all your past bookings and download invoice receipts.</p>
            </div>
            <div>
                <a href="bookride.php" class="btn btn-primary"><i class="fas fa-taxi"></i> Book New Ride</a>
            </div>
        </div>

        <!-- Search Bar Filters -->
        <div class="glass-card search-container animate-fade-in-up">
            <form action="history.php" method="GET" style="display: flex; gap: 1rem; width: 100%;">
                <input type="text" name="search" class="form-control search-input" placeholder="Search by pickup, destination, vehicle, status..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                <?php if (!empty($search_query)): ?>
                    <a href="history.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Bookings Logs -->
        <div class="glass-card dashboard-list-card animate-fade-in-up" style="margin-top: 1.5rem;">
            <?php if (count($bookings) === 0): ?>
                <div style="text-align: center; padding: 3rem 0; color: var(--text-muted);">
                    <i class="fas fa-folder-open" style="font-size: 3rem; opacity: 0.5; margin-bottom: 1rem;"></i>
                    <h4>No rides match your filter.</h4>
                    <p style="font-size: 0.85rem;">Try modifying search keywords or book a new cab ride.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Pickup / Destination</th>
                                <th>Vehicle Type</th>
                                <th>Driver Assigned</th>
                                <th>Fare Paid</th>
                                <th>Schedule Date</th>
                                <th>Status</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $ride): ?>
                                <tr>
                                    <td>#RC-<?php echo str_pad($ride['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div style="font-weight: 600; font-size: 0.85rem;"><i class="fas fa-map-pin" style="color: #10b981; font-size: 0.75rem;"></i> <?php echo htmlspecialchars($ride['pickup_location']); ?></div>
                                        <div style="font-weight: 600; font-size: 0.85rem; margin-top: 4px;"><i class="fas fa-map-marker-alt" style="color: #ef4444; font-size: 0.75rem;"></i> <?php echo htmlspecialchars($ride['destination']); ?></div>
                                    </td>
                                    <td><span style="font-size: 0.88rem;"><i class="fas fa-car" style="color: var(--primary-blue);"></i> <?php echo htmlspecialchars($ride['vehicle_type']); ?></span></td>
                                    <td>
                                        <?php if ($ride['driver_name']): ?>
                                            <span style="font-weight: 500; font-size: 0.85rem;"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($ride['driver_name']); ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 0.8rem;">Not assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: 700;">₹<?php echo number_format($ride['fare'], 2); ?></td>
                                    <td style="font-size: 0.85rem;">
                                        <div><?php echo date('d M Y', strtotime($ride['pickup_date'])); ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo date('h:i A', strtotime($ride['pickup_time'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="status-badge badge-<?php echo strtolower($ride['status']); ?>">
                                            <?php echo htmlspecialchars($ride['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                            <?php if ($ride['status'] === 'Completed'): ?>
                                                <a href="history.php?invoice=<?php echo $ride['id']; ?>" class="btn btn-secondary" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" title="View Invoice">
                                                    <i class="fas fa-receipt"></i> Invoice
                                                </a>
                                                
                                                <!-- Review trigger check -->
                                                <?php
                                                // Check if reviewed already
                                                $rev_stmt = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ?");
                                                $rev_stmt->execute([$ride['id']]);
                                                $is_reviewed = $rev_stmt->rowCount() > 0;
                                                
                                                if (!$is_reviewed):
                                                ?>
                                                    <button class="btn btn-outline" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" onclick="openReviewModal(<?php echo $ride['id']; ?>)">
                                                        <i class="fas fa-star"></i> Review
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <a href="bookride.php?track=<?php echo $ride['id']; ?>" class="btn btn-primary" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;">
                                                    <i class="fas fa-eye"></i> Track
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Rating / Review Modal Popup -->
        <div id="review-modal" class="modal-overlay">
            <div class="glass-card modal-content" style="background: var(--bg-color);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--card-border); padding-bottom: 0.8rem; margin-bottom: 1rem;">
                    <h4 style="font-weight: 700; color: var(--primary-blue);"><i class="fas fa-star-half-alt"></i> Rate Your Journey</h4>
                    <button onclick="closeReviewModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-color);">&times;</button>
                </div>
                <form action="history.php" method="POST" class="validated-form">
                    <input type="hidden" name="booking_id" id="modal-booking-id">
                    <input type="hidden" name="rating" id="rating-value" value="5" required>
                    
                    <div style="text-align: center; margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Select Stars</label>
                        <div class="rating-picker" style="font-size: 2rem; display: flex; gap: 0.8rem; justify-content: center; cursor: pointer;">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="comment">Your Comments (Optional)</label>
                        <textarea name="comment" id="comment" rows="3" class="form-control" placeholder="Tell us about the driver/vehicle..."></textarea>
                    </div>

                    <button type="submit" name="submit_review" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Submit Feedback</button>
                </form>
            </div>
        </div>

        <script>
            function openReviewModal(bookingId) {
                document.getElementById("modal-booking-id").value = bookingId;
                document.getElementById("review-modal").classList.add("active");
            }
            function closeReviewModal() {
                document.getElementById("review-modal").classList.remove("active");
            }
        </script>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
