<?php
// RideConnect Ride Booking & Tracking Controller
require_once __DIR__ . '/config.php';
check_login('user');

$user_id = $_SESSION['user_id'];
$tracking_booking = null;
$driver_details = null;
$vehicle_details = null;

// STATE check: Are we tracking a specific booking?
if (isset($_GET['track'])) {
    $booking_id = intval($_GET['track']);
    try {
        // Fetch Booking Details
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
        $stmt->execute([$booking_id, $user_id]);
        $tracking_booking = $stmt->fetch();

        if ($tracking_booking) {
            // If booking is pending, let's simulate automatic driver assignment after 10 seconds of creation
            $created_time = strtotime($tracking_booking['created_at']);
            $current_time = time();
            
            if ($tracking_booking['status'] === 'Pending' && ($current_time - $created_time) > 10) {
                // Find an available driver matching the vehicle type, or just any driver
                $drv_stmt = $pdo->prepare("
                    SELECT d.id, d.name, d.phone, v.model, v.plate_number, v.color 
                    FROM drivers d 
                    JOIN vehicles v ON v.driver_id = d.id 
                    WHERE d.status = 'Available' AND v.vehicle_type = ? 
                    LIMIT 1
                ");
                $drv_stmt->execute([$tracking_booking['vehicle_type']]);
                $matching_driver = $drv_stmt->fetch();

                if (!$matching_driver) {
                    // Fallback to any available driver
                    $drv_stmt = $pdo->prepare("
                        SELECT d.id, d.name, d.phone, v.model, v.plate_number, v.color 
                        FROM drivers d 
                        JOIN vehicles v ON v.driver_id = d.id 
                        WHERE d.status = 'Available' 
                        LIMIT 1
                    ");
                    $drv_stmt->execute();
                    $matching_driver = $drv_stmt->fetch();
                }

                if ($matching_driver) {
                    // Assign driver automatically
                    $assign_stmt = $pdo->prepare("UPDATE bookings SET driver_id = ?, status = 'Accepted' WHERE id = ?");
                    $assign_stmt->execute([$matching_driver['id'], $booking_id]);

                    // Update driver status
                    $up_drv = $pdo->prepare("UPDATE drivers SET status = 'Busy' WHERE id = ?");
                    $up_drv->execute([$matching_driver['id']]);

                    // Add Notification
                    create_notification($pdo, $user_id, null, "Driver Assigned", "Driver " . $matching_driver['name'] . " has accepted your ride request.");
                    create_notification($pdo, null, $matching_driver['id'], "New Booking Assigned", "Booking RC-" . str_pad($booking_id, 5, '0', STR_PAD_LEFT) . " has been assigned to you.");

                    // Reload page details
                    $stmt->execute([$booking_id, $user_id]);
                    $tracking_booking = $stmt->fetch();
                }
            }

            // Fetch Driver details if assigned
            if ($tracking_booking['driver_id']) {
                $stmt_drv = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
                $stmt_drv->execute([$tracking_booking['driver_id']]);
                $driver_details = $stmt_drv->fetch();

                $stmt_veh = $pdo->prepare("SELECT * FROM vehicles WHERE driver_id = ?");
                $stmt_veh->execute([$tracking_booking['driver_id']]);
                $vehicle_details = $stmt_veh->fetch();
            }
        }
    } catch (PDOException $e) {
        set_flash_message('danger', "Error: " . $e->getMessage());
    }
}

// ACTION: Handle Cancel Booking
if (isset($_POST['cancel_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    try {
        // Fetch status to ensure cancel is valid (only Pending/Accepted allowed to cancel)
        $chk_stmt = $pdo->prepare("SELECT status, driver_id FROM bookings WHERE id = ? AND user_id = ?");
        $chk_stmt->execute([$booking_id, $user_id]);
        $bk = $chk_stmt->fetch();

        if ($bk && in_array($bk['status'], ['Pending', 'Accepted', 'Arrived'])) {
            $up_stmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
            $up_stmt->execute([$booking_id]);

            if ($bk['driver_id']) {
                // Free the driver
                $up_drv = $pdo->prepare("UPDATE drivers SET status = 'Available' WHERE id = ?");
                $up_drv->execute([$bk['driver_id']]);
                create_notification($pdo, null, $bk['driver_id'], "Booking Cancelled", "Booking RC-" . str_pad($booking_id, 5, '0', STR_PAD_LEFT) . " was cancelled by the passenger.");
            }

            set_flash_message('success', "Your ride booking has been cancelled.");
            header("Location: history.php");
            exit;
        } else {
            set_flash_message('danger', "Active or Completed rides cannot be cancelled.");
        }
    } catch (PDOException $e) {
        set_flash_message('danger', "Error: " . $e->getMessage());
    }
}

// ACTION: Handle Booking Form Submission
if (isset($_POST['book_ride'])) {
    $passenger_name = clean_input($_POST['passenger_name']);
    $mobile_number = clean_input($_POST['mobile_number']);
    $pickup_location = clean_input($_POST['pickup_location']);
    $destination = clean_input($_POST['destination']);
    $pickup_date = clean_input($_POST['pickup_date']);
    $pickup_time = clean_input($_POST['pickup_time']);
    $passenger_count = intval($_POST['passenger_count']);
    $luggage_option = clean_input($_POST['luggage_option']);
    $vehicle_type = clean_input($_POST['vehicle_type']);
    $payment_method = clean_input($_POST['payment_method']);

    // Computed fields from estimation script
    $distance = floatval($_POST['distance']);
    $duration = intval($_POST['duration']);
    $fare = floatval($_POST['fare']);

    $errs = [];
    if (empty($passenger_name) || empty($mobile_number) || empty($pickup_location) || empty($destination) || empty($pickup_date) || empty($pickup_time)) {
        $errs[] = "Please fill in all booking fields.";
    }
    if (!preg_match("/^[6-9]\d{9}$/", $mobile_number)) {
        $errs[] = "Passenger phone number must be 10 digits.";
    }
    if ($distance <= 0 || $fare <= 0) {
        $errs[] = "Unable to estimate fare. Please select distinct locations.";
    }

    if (empty($errs)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert Booking Record
            $stmt = $pdo->prepare("
                INSERT INTO bookings (
                    user_id, passenger_name, mobile_number, pickup_location, destination, 
                    pickup_date, pickup_time, passenger_count, luggage_option, vehicle_type, 
                    distance, duration, fare, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([
                $user_id, $passenger_name, $mobile_number, $pickup_location, $destination,
                $pickup_date, $pickup_time, $passenger_count, $luggage_option, $vehicle_type,
                $distance, $duration, $fare
            ]);
            $new_booking_id = $pdo->lastInsertId();

            // 2. Insert Payment Record (Status: Pending or Paid based on transaction)
            $pay_status = 'Pending';
            $txn_id = null;
            if ($payment_method !== 'Cash') {
                $pay_status = 'Paid';
                $txn_id = 'TXN' . rand(100000000, 999999999);
            }

            $pay_stmt = $pdo->prepare("
                INSERT INTO payments (booking_id, payment_method, amount, payment_status, transaction_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $pay_stmt->execute([$new_booking_id, $payment_method, $fare, $pay_status, $txn_id]);

            $pdo->commit();

            create_notification($pdo, $user_id, null, "Ride Request Sent", "Your request for a " . $vehicle_type . " has been sent. Searching for nearby drivers.");

            set_flash_message('success', "Ride request sent successfully!");
            header("Location: bookride.php?track=" . $new_booking_id);
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errs[] = "Booking transaction failed: " . $e->getMessage();
        }
    }

    if (!empty($errs)) {
        set_flash_message('danger', implode('<br>', $errs));
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-container">
    
    <?php if ($tracking_booking): ?>
        <!-- ==================== STATE 2 & 3: RIDE TRACKING & CONFIRMATION ==================== -->
        
        <!-- Emergency SOS Banner Form -->
        <div class="sos-container">
            <input type="hidden" id="sos-pickup" value="<?php echo htmlspecialchars($tracking_booking['pickup_location']); ?>">
            <input type="hidden" id="sos-vehicle" value="<?php echo $driver_details ? htmlspecialchars($driver_details['name'] . ' - ' . $vehicle_details['model'] . ' (' . $vehicle_details['plate_number'] . ')') : 'No Driver Assigned'; ?>">
            <button class="sos-btn" onclick="triggerSOS()"><i class="fas fa-exclamation-triangle"></i> EMERGENCY SOS</button>
        </div>

        <div class="booking-container animate-fade-in-up">
            
            <!-- Map and Route Visualizer -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h4 style="margin-bottom: 0.8rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-map-marked-alt"></i> Live Booking Status Map</h4>
                <div id="map-container" style="height: 320px;"></div>
                
                <script>
                    document.addEventListener("DOMContentLoaded", () => {
                        if (window.appMap) {
                            // Set route instantly on load
                            window.appMap.setRoute(
                                "<?php echo addslashes($tracking_booking['pickup_location']); ?>",
                                "<?php echo addslashes($tracking_booking['destination']); ?>"
                            );
                            // Auto-refresh page every 7 seconds to check driver status updates if Pending
                            <?php if ($tracking_booking['status'] === 'Pending' || $tracking_booking['status'] === 'Accepted' || $tracking_booking['status'] === 'Arrived' || $tracking_booking['status'] === 'Active'): ?>
                                setTimeout(() => {
                                    window.location.reload();
                                }, 7000);
                            <?php endif; ?>
                        }
                    });
                </script>

                <div style="display: flex; gap: 1rem; justify-content: space-between; margin-top: 1rem; font-size: 0.85rem; color: var(--text-muted);">
                    <span><i class="fas fa-road"></i> Distance: <?php echo $tracking_booking['distance']; ?> km</span>
                    <span><i class="fas fa-clock"></i> Duration: ~<?php echo $tracking_booking['duration']; ?> mins</span>
                    <span><i class="fas fa-wallet"></i> Fare: ₹<?php echo number_format($tracking_booking['fare'], 2); ?></span>
                </div>
            </div>

            <!-- Booking Progress and Details -->
            <div class="glass-card" id="receipt-print-area" style="padding: 1.8rem; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--card-border); padding-bottom: 0.8rem; margin-bottom: 1rem;">
                        <h4 style="font-weight: 800; color: var(--primary-blue);">Booking Details</h4>
                        <span class="status-badge badge-<?php echo strtolower($tracking_booking['status']); ?>">
                            <?php echo $tracking_booking['status']; ?>
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.8rem; font-size: 0.9rem;">
                        <div><strong>Booking ID:</strong> RC-<?php echo str_pad($tracking_booking['id'], 5, '0', STR_PAD_LEFT); ?></div>
                        <div><strong>Passenger:</strong> <?php echo htmlspecialchars($tracking_booking['passenger_name']); ?> (<?php echo htmlspecialchars($tracking_booking['mobile_number']); ?>)</div>
                        <div><strong>Pickup:</strong> <?php echo htmlspecialchars($tracking_booking['pickup_location']); ?></div>
                        <div><strong>Destination:</strong> <?php echo htmlspecialchars($tracking_booking['destination']); ?></div>
                        <div><strong>Schedule:</strong> <?php echo date('d M Y', strtotime($tracking_booking['pickup_date'])) . ' at ' . date('h:i A', strtotime($tracking_booking['pickup_time'])); ?></div>
                        <div><strong>Vehicle Category:</strong> <?php echo htmlspecialchars($tracking_booking['vehicle_type']); ?></div>
                    </div>

                    <!-- Driver Assignment state card -->
                    <div style="margin-top: 1.5rem; padding: 1rem; border-radius: 12px; background-color: var(--card-border); border: 1px solid var(--card-border);">
                        <?php if ($tracking_booking['status'] === 'Pending'): ?>
                            <div style="text-align: center; color: var(--text-muted);">
                                <i class="fas fa-spinner fa-spin" style="font-size: 1.8rem; color: var(--primary-blue); margin-bottom: 0.5rem;"></i>
                                <h5>Searching for nearby cabs...</h5>
                                <p style="font-size: 0.78rem;">Please wait. A driver will accept your request momentarily.</p>
                            </div>
                        <?php elseif ($driver_details): ?>
                            <div style="display: flex; gap: 1rem; align-items: center;">
                                <img src="images/<?php echo htmlspecialchars($driver_details['avatar'] ?: 'default_driver.png'); ?>" alt="Driver" style="width: 55px; height: 55px; border-radius: 50%; object-fit: cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
                                <div style="flex: 1; font-size: 0.85rem;">
                                    <h5 style="font-weight: 700;"><?php echo htmlspecialchars($driver_details['name']); ?></h5>
                                    <span style="color: var(--warning);"><i class="fas fa-star"></i> <?php echo $driver_details['rating']; ?> rating</span>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($driver_details['phone']); ?></div>
                                </div>
                            </div>
                            <div style="border-top: 1px solid var(--input-border); margin-top: 0.75rem; padding-top: 0.75rem; font-size: 0.82rem;">
                                <div><strong>Cab Model:</strong> <?php echo htmlspecialchars($vehicle_details['color'] . ' ' . $vehicle_details['model']); ?></div>
                                <div><strong>Plate Number:</strong> <?php echo htmlspecialchars($vehicle_details['plate_number']); ?></div>
                                <div><strong>Est. Arrival:</strong> <?php echo $tracking_booking['status'] == 'Accepted' ? '5 - 8 mins' : ($tracking_booking['status'] == 'Arrived' ? 'Cab at Doorstep' : ($tracking_booking['status'] == 'Active' ? 'In Transit' : 'Completed')); ?></div>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; color: var(--text-muted);">
                                <h5>No driver details found.</h5>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Action Footer Buttons -->
                <div style="margin-top: 1.5rem; display: flex; flex-direction: column; gap: 0.8rem;">
                    <?php if (in_array($tracking_booking['status'], ['Pending', 'Accepted', 'Arrived'])): ?>
                        <form action="bookride.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                            <input type="hidden" name="booking_id" value="<?php echo $tracking_booking['id']; ?>">
                            <button type="submit" name="cancel_booking" class="btn btn-danger" style="width: 100%;">
                                <i class="fas fa-times-circle"></i> Cancel Ride Request
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($tracking_booking['status'] === 'Completed'): ?>
                        <div class="alert alert-success" style="padding: 0.8rem; font-size: 0.85rem;"><i class="fas fa-check-double"></i> Thank you! Ride completed successfully.</div>
                        <button class="btn btn-primary" onclick="window.print();" style="width: 100%;">
                            <i class="fas fa-print"></i> Download Receipt (PDF)
                        </button>
                    <?php endif; ?>

                    <a href="dashboard.php" class="btn btn-secondary" style="width: 100%;">
                        <i class="fas fa-chevron-left"></i> Return to Dashboard
                    </a>
                </div>

            </div>

        </div>

    <?php else: ?>
        <!-- ==================== STATE 1: BOOKING CREATION FORM ==================== -->
        <div class="booking-container animate-fade-in-up">
            
            <!-- Left Form Area -->
            <div class="glass-card" style="padding: 2rem;">
                <h3 style="font-weight: 800; color: var(--primary-blue); margin-bottom: 1.5rem;"><i class="fas fa-map-marker-alt"></i> Request a Ride</h3>
                
                <form action="bookride.php" method="POST" class="validated-form">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="passenger_name">Passenger Name *</label>
                            <input type="text" name="passenger_name" id="passenger_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="mobile_number">Mobile Number *</label>
                            <input type="text" name="mobile_number" id="mobile_number" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_phone']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pickup_location">Pickup Location *</label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" name="pickup_location" id="pickup_location" class="form-control" placeholder="Search pickup address..." required>
                            <button type="button" class="btn btn-secondary" onclick="detectLiveLocation()" title="Detect Location"><i class="fas fa-crosshairs"></i></button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="destination">Destination *</label>
                        <input type="text" name="destination" id="destination" class="form-control" placeholder="Search destination address..." required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="pickup_date">Pickup Date *</label>
                            <input type="date" name="pickup_date" id="pickup_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="pickup_time">Pickup Time *</label>
                            <input type="time" name="pickup_time" id="pickup_time" class="form-control" value="<?php echo date('H:i'); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="passenger_count">Passengers</label>
                            <select name="passenger_count" id="passenger_count" class="form-control">
                                <option value="1">1 Passenger</option>
                                <option value="2">2 Passengers</option>
                                <option value="3">3 Passengers</option>
                                <option value="4">4+ Passengers</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="luggage_option">Luggage Option</label>
                            <select name="luggage_option" id="luggage_option" class="form-control">
                                <option value="No Luggage">No Luggage</option>
                                <option value="Small Bag">Small Bag</option>
                                <option value="Medium Bag">Medium Bag</option>
                                <option value="Large Bag">Large Bag</option>
                                <option value="Multiple Bags">Multiple Bags</option>
                            </select>
                        </div>
                    </div>

                    <!-- Hidden Estimation inputs -->
                    <input type="hidden" name="distance" id="hidden-distance" value="0">
                    <input type="hidden" name="duration" id="hidden-duration" value="0">
                    <input type="hidden" name="fare" id="hidden-fare" value="0">

                    <!-- Vehicle range selection grid -->
                    <h5 style="font-weight: 700; margin-top: 1rem; margin-bottom: 0.8rem;">Select Vehicle Class</h5>
                    <div class="vehicle-selector">
                        <label class="vehicle-option selected">
                            <input type="radio" name="vehicle_type" value="Sedan" checked style="display: none;">
                            <i class="fas fa-car-side"></i>
                            <span class="vehicle-name">Sedan</span>
                            <span class="vehicle-rate">₹18/km</span>
                        </label>
                        
                        <label class="vehicle-option">
                            <input type="radio" name="vehicle_type" value="Bike" style="display: none;">
                            <i class="fas fa-motorcycle"></i>
                            <span class="vehicle-name">Eco Bike</span>
                            <span class="vehicle-rate">₹8/km</span>
                        </label>
                        
                        <label class="vehicle-option">
                            <input type="radio" name="vehicle_type" value="Auto" style="display: none;">
                            <i class="fas fa-shuttle-van"></i>
                            <span class="vehicle-name">Auto</span>
                            <span class="vehicle-rate">₹12/km</span>
                        </label>
                        
                        <label class="vehicle-option">
                            <input type="radio" name="vehicle_type" value="Mini Cab" style="display: none;">
                            <i class="fas fa-car"></i>
                            <span class="vehicle-name">Mini</span>
                            <span class="vehicle-rate">₹15/km</span>
                        </label>
                        
                        <label class="vehicle-option">
                            <input type="radio" name="vehicle_type" value="SUV" style="display: none;">
                            <i class="fas fa-truck-monster"></i>
                            <span class="vehicle-name">SUV</span>
                            <span class="vehicle-rate">₹25/km</span>
                        </label>
                    </div>

                    <!-- Payment Mode Selector -->
                    <div class="form-group">
                        <label for="payment_method"><i class="fas fa-credit-card"></i> Payment Method</label>
                        <select name="payment_method" id="payment_method" class="form-control">
                            <option value="Cash">Cash (Pay Driver directly)</option>
                            <option value="UPI">UPI/QR Code (Mock Instant)</option>
                            <option value="Wallet">RideConnect Wallet</option>
                            <option value="Debit Card">Debit Card</option>
                            <option value="Credit Card">Credit Card</option>
                        </select>
                    </div>

                    <button type="submit" name="book_ride" class="btn btn-primary" style="width: 100%; margin-top: 1rem; padding: 1rem;">
                        <i class="fas fa-check-circle"></i> Confirm & Book Cab
                    </button>
                </form>
            </div>

            <!-- Right Interactive Map & Estimation Card -->
            <div class="glass-card" style="padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; min-height: 480px;">
                <div>
                    <h4 style="margin-bottom: 0.8rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-map-marked-alt"></i> Booking Visualizer</h4>
                    <div id="map-container" style="height: 280px;"></div>
                </div>

                <!-- Fare estimation metrics summary box -->
                <div style="background-color: var(--card-border); padding: 1.2rem; border-radius: 15px; margin-top: 1rem; border: 1px solid var(--card-border);">
                    <h5 style="font-weight: 700; margin-bottom: 0.6rem;"><i class="fas fa-calculator"></i> Fare Estimation Summary</h5>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; font-size: 0.85rem;">
                        <div>Distance:</div>
                        <div id="est-distance" style="font-weight: 700; text-align: right;">-- km</div>
                        <div>Duration:</div>
                        <div id="est-duration" style="font-weight: 700; text-align: right;">-- mins</div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: var(--primary-blue);">Total Fare:</div>
                        <div id="est-fare" style="font-size: 1.15rem; font-weight: 800; color: var(--primary-blue); text-align: right;">₹0</div>
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
