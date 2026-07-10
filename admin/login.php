<?php
// RideConnect Admin Login Portal
require_once __DIR__ . '/../config.php';

// Redirect if already logged in
redirect_if_logged_in('admin');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $errors[] = "Please fill in all credentials.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];

                set_flash_message('success', "Access granted! Welcome to the Admin Control Panel.");
                header("Location: dashboard.php");
                exit;
            } else {
                $errors[] = "Invalid username or password.";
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
            <h2 style="color: var(--primary-blue);"><i class="fas fa-lock"></i> Admin Control Portal</h2>
            <p>Enter your authorization credentials to access platform configurations.</p>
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
                <label for="username"><i class="fas fa-user-shield"></i> Username</label>
                <input type="text" name="username" id="username" class="form-control" placeholder="Enter admin username" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-key"></i> Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem; background: linear-gradient(135deg, var(--primary-blue), #1e3a8a);">
                <i class="fas fa-shield-alt"></i> Authenticate
            </button>
        </form>

        <div class="auth-footer">
            <span style="font-size: 0.8rem;"><i class="fas fa-home"></i> Return to <a href="../index.php">RideConnect Homepage</a></span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
