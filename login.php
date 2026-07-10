<?php
// RideConnect Login Page
require_once __DIR__ . '/config.php';

// Redirect if already logged in
redirect_if_logged_in('user');
redirect_if_logged_in('driver');

$errors = [];
$role = isset($_GET['role']) && $_GET['role'] === 'driver' ? 'driver' : 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = isset($_POST['role']) && $_POST['role'] === 'driver' ? 'driver' : 'user';
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errors[] = "Please enter both email and password.";
    }

    if (empty($errors)) {
        try {
            if ($role === 'user') {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Start user session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_phone'] = $user['phone'];
                    $_SESSION['user_avatar'] = $user['profile_picture'];

                    set_flash_message('success', "Logged in successfully! Welcome back, " . $user['name'] . ".");
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $errors[] = "Invalid email or password.";
                }
            } else {
                // Driver login
                $stmt = $pdo->prepare("SELECT * FROM drivers WHERE email = ?");
                $stmt->execute([$email]);
                $driver = $stmt->fetch();

                if ($driver && password_verify($password, $driver['password'])) {
                    // Start driver session
                    $_SESSION['driver_id'] = $driver['id'];
                    $_SESSION['driver_name'] = $driver['name'];
                    $_SESSION['driver_email'] = $driver['email'];
                    $_SESSION['driver_phone'] = $driver['phone'];
                    $_SESSION['driver_rating'] = $driver['rating'];

                    // Update status to Available on login
                    $up_stmt = $pdo->prepare("UPDATE drivers SET status = 'Available' WHERE id = ?");
                    $up_stmt->execute([$driver['id']]);

                    create_notification($pdo, null, $driver['id'], "Console Connected", "Your status is set to Available. Keep this tab open to monitor incoming customer booking requests.");

                    set_flash_message('success', "Logged in successfully! Driver console loaded.");
                    header("Location: driver/dashboard.php");
                    exit;
                } else {
                    $errors[] = "Invalid driver email or password.";
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Connection error: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="glass-card animate-fade-in-up">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p>Please login to your RideConnect account.</p>
        </div>

        <!-- Role Select tabs -->
        <div class="role-tabs">
            <div class="role-tab <?php echo $role === 'user' ? 'active' : ''; ?>" onclick="window.location.href='login.php?role=user'">
                <i class="fas fa-user"></i> Passenger
            </div>
            <div class="role-tab <?php echo $role === 'driver' ? 'active' : ''; ?>" onclick="window.location.href='login.php?role=driver'">
                <i class="fas fa-car"></i> Driver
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

        <form action="login.php" method="POST" class="validated-form">
            <input type="hidden" name="role" value="<?php echo $role; ?>">

            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="Enter your registered email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-key"></i> Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <div class="auth-footer" style="display: flex; flex-direction: column; gap: 0.5rem;">
            <span>Don't have an account? <a href="register.php?role=<?php echo $role; ?>">Register here</a></span>
            <span style="font-size: 0.8rem; margin-top: 0.5rem;"><i class="fas fa-lock-open"></i> Admin login? <a href="admin/login.php">Access Portal</a></span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
