<?php
// RideConnect Admin: Manage Drivers Panel
require_once __DIR__ . '/../config.php';
check_login('admin');

$errors = [];
$success = false;

// 1. ACTION: Register Driver Partner
if (isset($_POST['add_driver'])) {
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $password = $_POST['password'];

    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $errors[] = "Please fill in all driver fields.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (!preg_match("/^[6-9]\d{9}$/", $phone)) {
        $errors[] = "Driver phone must be a 10-digit number.";
    }

    // Check email uniqueness
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM drivers WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->rowCount() > 0) {
            $errors[] = "A driver with this email already exists.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO drivers (name, email, phone, password, status) VALUES (?, ?, ?, ?, 'Offline')");
            $stmt->execute([$name, $email, $phone, $hashed]);
            $driver_id = $pdo->lastInsertId();

            // Create a default vehicle record
            $plate = "NY-" . rand(1000, 9999) . "-" . chr(rand(65, 90)) . chr(rand(65, 90));
            $stmt_v = $pdo->prepare("INSERT INTO vehicles (driver_id, vehicle_type, model, plate_number, color) VALUES (?, 'Sedan', 'Toyota Prius', ?, 'White')");
            $stmt_v->execute([$driver_id, $plate]);

            $pdo->commit();
            set_flash_message('success', "Driver " . $name . " added successfully with default White Toyota Prius cab.");
            header("Location: manage_drivers.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Failed to add driver: " . $e->getMessage();
        }
    }
}

// 2. ACTION: Delete Driver
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM drivers WHERE id = ?");
        $stmt->execute([$del_id]);
        set_flash_message('success', "Driver partner deleted successfully.");
    } catch (PDOException $e) {
        set_flash_message('danger', "Failed to delete driver: " . $e->getMessage());
    }
    header("Location: manage_drivers.php");
    exit;
}

// Search & List Logic
$search = "";
$drivers = [];

try {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search = clean_input($_GET['search']);
        $wildcard = "%" . $search . "%";
        $stmt = $pdo->prepare("
            SELECT d.*, v.model as vehicle_model, v.plate_number as vehicle_plate, v.vehicle_type 
            FROM drivers d 
            LEFT JOIN vehicles v ON v.driver_id = d.id 
            WHERE d.name LIKE ? OR d.email LIKE ? OR d.phone LIKE ? OR v.model LIKE ? 
            ORDER BY d.id DESC
        ");
        $stmt->execute([$wildcard, $wildcard, $wildcard, $wildcard]);
        $drivers = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("
            SELECT d.*, v.model as vehicle_model, v.plate_number as vehicle_plate, v.vehicle_type 
            FROM drivers d 
            LEFT JOIN vehicles v ON v.driver_id = d.id 
            ORDER BY d.id DESC
        ");
        $drivers = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Manage Drivers</h2>
            <p>Register new driver partners or view current active statuses.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-chevron-left"></i> Dashboard</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul style="margin-left: 1rem; list-style: none;">
                <?php foreach ($errors as $error): ?>
                    <li><i class="fas fa-times-circle"></i> <?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="profile-grid animate-fade-in-up">
        
        <!-- Left Side: Add Driver Form -->
        <div class="glass-card" style="padding: 2rem;">
            <h4 style="font-weight: 800; color: var(--primary-blue); margin-bottom: 1.2rem;"><i class="fas fa-user-plus"></i> Add New Driver</h4>
            
            <form action="manage_drivers.php" method="POST" class="validated-form">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" name="name" id="name" class="form-control" placeholder="Driver full name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="driver@example.com" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="10-digit mobile" required>
                </div>
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 characters" required>
                </div>
                <button type="submit" name="add_driver" class="btn btn-primary" style="width: 100%; margin-top: 1rem;"><i class="fas fa-save"></i> Save Driver</button>
            </form>
        </div>

        <!-- Right Side: Driver Listing -->
        <div class="glass-card" style="padding: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem;">
                <h4 style="font-weight: 800; color: var(--primary-blue);"><i class="fas fa-users"></i> Driver Roster</h4>
                
                <!-- Simple filter form -->
                <form action="manage_drivers.php" method="GET" style="display: flex; gap: 0.5rem;">
                    <input type="text" name="search" class="form-control" placeholder="Search roster..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 0.4rem 0.8rem; font-size: 0.82rem; max-width: 150px;">
                    <button type="submit" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <?php if (count($drivers) === 0): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">No drivers found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>Driver Details</th>
                                <th>Vehicle Assigned</th>
                                <th>Rating</th>
                                <th>Status</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($drivers as $row): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($row['name']); ?></div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted);"><?php echo htmlspecialchars($row['email']); ?></div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted);"><?php echo htmlspecialchars($row['phone']); ?></div>
                                    </td>
                                    <td>
                                        <?php if ($row['vehicle_model']): ?>
                                            <div style="font-weight: 500;"><?php echo htmlspecialchars($row['vehicle_model']); ?></div>
                                            <div style="font-size: 0.72rem; color: var(--text-muted);"><?php echo htmlspecialchars($row['vehicle_plate'] . ' [' . $row['vehicle_type'] . ']'); ?></div>
                                        <?php else: ?>
                                            <span style="color: var(--danger); font-size: 0.72rem;">No Vehicle</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="color: var(--warning); font-weight: bold;"><i class="fas fa-star"></i> <?php echo $row['rating']; ?></span></td>
                                    <td>
                                        <span class="status-badge <?php echo $row['status'] == 'Available' ? 'badge-completed' : ($row['status'] == 'Busy' ? 'badge-active' : 'badge-cancelled'); ?>" style="font-size: 0.7rem; padding: 0.2rem 0.4rem;">
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.3rem; justify-content: center;">
                                            <a href="manage_drivers.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding: 0.3rem 0.5rem; font-size: 0.72rem;" onclick="return confirm('Confirm deletion of driver partner?');">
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

</div>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
