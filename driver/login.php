<?php
// RideConnect Driver Login Portal
require_once __DIR__ . '/../config.php';

// Redirect if already logged in
redirect_if_logged_in('driver');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errors[] = "Please fill in all credentials.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM drivers WHERE email = ?");
            $stmt->execute([$email]);
            $driver = $stmt->fetch();

            if ($driver && password_verify($password, $driver['password'])) {
                $_SESSION['driver_id'] = $driver['id'];
                $_SESSION['driver_name'] = $driver['name'];
                $_SESSION['driver_email'] = $driver['email'];
                $_SESSION['driver_phone'] = $driver['phone'];
                $_SESSION['driver_rating'] = $driver['rating'];

                // Mark online immediately
                $up_stmt = $pdo->prepare("UPDATE drivers SET status = 'Available' WHERE id = ?");
                $up_stmt->execute([$driver['id']]);

                create_notification($pdo, null, $driver['id'], "Console Connected", "Your status is set to Available. Keep this tab open to monitor incoming bookings.");

                set_flash_message('success', "Driver console connected successfully!");
                header("Location: dashboard.php");
                exit;
            } else {
                $errors[] = "Invalid driver email or password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container">
    <div class="glass-card animate-fade-in-up" style="border-color: rgba(96, 165, 250, 0.3);">
        <div class="auth-header">
            <h2 style="color: var(--primary-blue);"><i class="fas fa-car-side"></i> Driver Partner Portal</h2>
            <p>Log in to access your dispatch console and track earnings.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul style="margin-left: 1.25rem; list-style: none;">
                    <?php foreach ($errors as $error): ?>
                        <li><i class="fas fa-times-circle"></i> <?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="validated-form">
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Driver Email</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="driver@example.com" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-key"></i> Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem; background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));">
                <i class="fas fa-sign-in-alt"></i> Access Console
            </button>
        </form>

        <div class="auth-footer" style="display: flex; flex-direction: column; gap: 0.5rem;">
            <span>Want to partner with us? <a href="../register.php?role=driver">Register here</a></span>
            <span style="font-size: 0.8rem; margin-top: 0.5rem;"><i class="fas fa-user"></i> Passenger login? <a href="../login.php">Click here</a></span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
