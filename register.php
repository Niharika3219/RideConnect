<?php
// RideConnect Registration Page
require_once __DIR__ . '/config.php';

// Redirect if already logged in
redirect_if_logged_in('user');
redirect_if_logged_in('driver');

$errors = [];
$success = false;

// Check role from query string (default: user)
$role = isset($_GET['role']) && $_GET['role'] === 'driver' ? 'driver' : 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = isset($_POST['role']) && $_POST['role'] === 'driver' ? 'driver' : 'user';
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validations
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $errors[] = "All fields are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (!preg_match("/^[6-9]\d{9}$/", $phone)) {
        $errors[] = "Phone number must be a valid 10-digit number starting with 6-9.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Check if email already exists
    if (empty($errors)) {
        if ($role === 'user') {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        } else {
            $stmt = $pdo->prepare("SELECT id FROM drivers WHERE email = ?");
        }
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "An account with this email already exists.";
        }
    }

    // Insert user/driver into database
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        try {
            if ($role === 'user') {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $hashed_password]);
                
                // Get newly created user details for automatic login
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                create_notification($pdo, $user_id, null, "Welcome to RideConnect", "Thank you for registering! Start booking rides to experience smart, safe, and comfortable commutes.");
                
                set_flash_message('success', "Registration successful! Welcome to your dashboard.");
                header("Location: dashboard.php");
                exit;
            } else {
                // Register driver
                $stmt = $pdo->prepare("INSERT INTO drivers (name, email, phone, password, status) VALUES (?, ?, ?, ?, 'Offline')");
                $stmt->execute([$name, $email, $phone, $hashed_password]);
                $driver_id = $pdo->lastInsertId();

                // Create a default vehicle for the driver
                $stmt_veh = $pdo->prepare("INSERT INTO vehicles (driver_id, vehicle_type, model, plate_number, color) VALUES (?, 'Sedan', 'Toyota Prius', ?, 'White')");
                $plate = "NY-" . rand(1000, 9999) . "-" . chr(rand(65, 90)) . chr(rand(65, 90));
                $stmt_veh->execute([$driver_id, $plate]);

                $_SESSION['driver_id'] = $driver_id;
                $_SESSION['driver_name'] = $name;
                $_SESSION['driver_email'] = $email;

                create_notification($pdo, null, $driver_id, "Welcome Partner", "Welcome to the RideConnect family. Turn on your status to 'Available' in the console to start receiving ride booking orders.");

                set_flash_message('success', "Driver Registration successful! Welcome to your console.");
                header("Location: driver/dashboard.php");
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="glass-card animate-fade-in-up">
        <div class="auth-header">
            <h2>Join RideConnect</h2>
            <p>Create an account to book your first ride or partner with us.</p>
        </div>

        <!-- Role Select tabs -->
        <div class="role-tabs">
            <div class="role-tab <?php echo $role === 'user' ? 'active' : ''; ?>" onclick="window.location.href='register.php?role=user'">
                <i class="fas fa-user"></i> Passenger
            </div>
            <div class="role-tab <?php echo $role === 'driver' ? 'active' : ''; ?>" onclick="window.location.href='register.php?role=driver'">
                <i class="fas fa-car"></i> Driver Partner
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul style="margin-left: 1rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" class="validated-form">
            <input type="hidden" name="role" value="<?php echo $role; ?>">
            
            <div class="form-group">
                <label for="name"><i class="fas fa-user-circle"></i> Full Name *</label>
                <input type="text" name="name" id="name" class="form-control" placeholder="Enter your full name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Email Address *</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="example@mail.com" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="phone"><i class="fas fa-phone-alt"></i> Phone Number *</label>
                <input type="text" name="phone" id="phone" class="form-control" placeholder="10-digit mobile number" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password"><i class="fas fa-key"></i> Password *</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 chars" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Confirm *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                <i class="fas fa-user-plus"></i> Register
            </button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php?role=<?php echo $role; ?>">Login here</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
