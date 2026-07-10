<?php
// RideConnect Admin: Manage Vehicles Panel
require_once __DIR__ . '/../config.php';
check_login('admin');

$errors = [];
$success = false;

// 1. ACTION: Register / Save Vehicle
if (isset($_POST['add_vehicle'])) {
    $driver_id = intval($_POST['driver_id']);
    $vehicle_type = clean_input($_POST['vehicle_type']);
    $model = clean_input($_POST['model']);
    $plate_number = clean_input($_POST['plate_number']);
    $color = clean_input($_POST['color']);

    if (empty($vehicle_type) || empty($model) || empty($plate_number) || empty($color)) {
        $errors[] = "Please fill in all vehicle parameters.";
    }

    // Check if plate already registered
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM vehicles WHERE plate_number = ?");
        $chk->execute([$plate_number]);
        if ($chk->rowCount() > 0) {
            $errors[] = "This plate number is already registered.";
        }
    }

    // Check if driver already has a vehicle assigned
    if (empty($errors) && $driver_id > 0) {
        $chk_d = $pdo->prepare("SELECT id FROM vehicles WHERE driver_id = ?");
        $chk_d->execute([$driver_id]);
        if ($chk_d->rowCount() > 0) {
            $errors[] = "Selected driver already has a vehicle assigned.";
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO vehicles (driver_id, vehicle_type, model, plate_number, color) 
                VALUES (?, ?, ?, ?, ?)
            ");
            // Set driver_id to NULL if 0 (no driver selected)
            $drv_val = $driver_id === 0 ? null : $driver_id;
            $stmt->execute([$drv_val, $vehicle_type, $model, $plate_number, $color]);

            set_flash_message('success', "Vehicle [" . $plate_number . "] registered successfully.");
            header("Location: manage_vehicles.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Failed to register vehicle: " . $e->getMessage();
        }
    }
}

// 2. ACTION: Delete Vehicle
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
        $stmt->execute([$del_id]);
        set_flash_message('success', "Vehicle record deleted successfully.");
    } catch (PDOException $e) {
        set_flash_message('danger', "Failed to delete vehicle: " . $e->getMessage());
    }
    header("Location: manage_vehicles.php");
    exit;
}

// List & Fetch data
$vehicles = [];
$drivers_without_cabs = [];

try {
    // Fetch all registered vehicles with driver names
    $vehicles = $pdo->query("
        SELECT v.*, d.name as driver_name 
        FROM vehicles v 
        LEFT JOIN drivers d ON v.driver_id = d.id 
        ORDER BY v.id DESC
    ")->fetchAll();

    // Fetch drivers who do not have any vehicle assigned currently
    $drivers_without_cabs = $pdo->query("
        SELECT d.id, d.name 
        FROM drivers d 
        LEFT JOIN vehicles v ON v.driver_id = d.id 
        WHERE v.id IS NULL
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Manage Fleet Vehicles</h2>
            <p>Add vehicles to the fleet and link them to active driver partners.</p>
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
        
        <!-- Left Column: Add Vehicle Form -->
        <div class="glass-card" style="padding: 2rem;">
            <h4 style="font-weight: 800; color: var(--primary-blue); margin-bottom: 1.2rem;"><i class="fas fa-plus-circle"></i> Add Vehicle</h4>
            
            <form action="manage_vehicles.php" method="POST" class="validated-form">
                <div class="form-group">
                    <label for="vehicle_type">Vehicle Class *</label>
                    <select name="vehicle_type" id="vehicle_type" class="form-control" required>
                        <option value="Sedan">Premium Sedan</option>
                        <option value="Bike">Eco Bike</option>
                        <option value="Auto">Auto Cabin</option>
                        <option value="Mini Cab">City Mini Cab</option>
                        <option value="SUV">Luxury SUV</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="model">Model / Make *</label>
                    <input type="text" name="model" id="model" class="form-control" placeholder="e.g. Toyota Camry" required>
                </div>

                <div class="form-group">
                    <label for="plate_number">License Plate Number *</label>
                    <input type="text" name="plate_number" id="plate_number" class="form-control" placeholder="e.g. NY-7722-AB" required>
                </div>

                <div class="form-group">
                    <label for="color">Color *</label>
                    <input type="text" name="color" id="color" class="form-control" placeholder="e.g. Silver" required>
                </div>

                <div class="form-group">
                    <label for="driver_id">Assign Driver (Optional)</label>
                    <select name="driver_id" id="driver_id" class="form-control">
                        <option value="0">-- Keep Unassigned --</option>
                        <?php foreach ($drivers_without_cabs as $drv): ?>
                            <option value="<?php echo $drv['id']; ?>"><?php echo htmlspecialchars($drv['name']); ?> (ID: <?php echo $drv['id']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" name="add_vehicle" class="btn btn-primary" style="width: 100%; margin-top: 1rem;"><i class="fas fa-save"></i> Save Vehicle</button>
            </form>
        </div>

        <!-- Right Column: Vehicle Roster -->
        <div class="glass-card" style="padding: 2rem;">
            <h4 style="font-weight: 800; color: var(--primary-blue); margin-bottom: 1.2rem;"><i class="fas fa-shuttle-van"></i> Registered Vehicles</h4>

            <?php if (count($vehicles) === 0): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">No vehicles registered.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>Class & Model</th>
                                <th>Plate #</th>
                                <th>Color</th>
                                <th>Assigned Driver</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehicles as $row): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><i class="fas fa-car" style="color: var(--primary-blue);"></i> <?php echo htmlspecialchars($row['model']); ?></div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted);"><?php echo htmlspecialchars($row['vehicle_type']); ?></div>
                                    </td>
                                    <td><span style="font-family: monospace; font-weight: bold;"><?php echo htmlspecialchars($row['plate_number']); ?></span></td>
                                    <td><?php echo htmlspecialchars($row['color']); ?></td>
                                    <td>
                                        <?php if ($row['driver_name']): ?>
                                            <span style="font-weight: 500;"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($row['driver_name']); ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 0.78rem;">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.3rem; justify-content: center;">
                                            <a href="manage_vehicles.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding: 0.3rem 0.5rem; font-size: 0.72rem;" onclick="return confirm('Confirm deletion of vehicle record?');">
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
