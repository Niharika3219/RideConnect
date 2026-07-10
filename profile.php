<?php
// RideConnect Profile Controller
require_once __DIR__ . '/config.php';
check_login('user');

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validations
    if (empty($name) || empty($email) || empty($phone)) {
        $errors[] = "Name, Email, and Phone fields are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (!preg_match("/^[6-9]\d{9}$/", $phone)) {
        $errors[] = "Phone must be a valid 10-digit number.";
    }
    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters.";
        }
        if ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }
    }

    // Check email availability (excluding self)
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $chk->execute([$email, $user_id]);
        if ($chk->rowCount() > 0) {
            $errors[] = "An account with this email address already exists.";
        }
    }

    // Handle profile avatar upload
    $avatar_filename = $user['profile_picture'];
    if (empty($errors) && isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['avatar_file']['tmp_name'];
        $file_name = $_FILES['avatar_file']['name'];
        $file_size = $_FILES['avatar_file']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_ext, $allowed_exts)) {
            $errors[] = "Only JPG, PNG, and GIF image file extensions are allowed.";
        } elseif ($file_size > 2 * 1024 * 1024) { // 2MB limit
            $errors[] = "Profile picture size must not exceed 2MB.";
        } else {
            // Create images directory if not existing
            $target_dir = __DIR__ . '/images/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }

            // Create unique filename
            $avatar_filename = "avatar_" . $user_id . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $avatar_filename;

            if (move_uploaded_file($file_tmp, $target_file)) {
                // Delete old profile picture if not the default
                if ($user['profile_picture'] !== 'default_avatar.png' && file_exists($target_dir . $user['profile_picture'])) {
                    @unlink($target_dir . $user['profile_picture']);
                }
            } else {
                $errors[] = "Failed to upload avatar image file.";
            }
        }
    }

    // Update DB
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                $up_stmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, password = ?, profile_picture = ? 
                    WHERE id = ?
                ");
                $up_stmt->execute([$name, $email, $phone, $hashed_password, $avatar_filename, $user_id]);
            } else {
                $up_stmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, profile_picture = ? 
                    WHERE id = ?
                ");
                $up_stmt->execute([$name, $email, $phone, $avatar_filename, $user_id]);
            }

            $pdo->commit();

            // Refresh sessions
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $_SESSION['user_avatar'] = $avatar_filename;

            set_flash_message('success', "Your profile details have been updated successfully.");
            header("Location: profile.php");
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Update failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Account Profile</h2>
            <p>Manage your personal contact details, credentials, and profile avatar.</p>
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
        
        <!-- Left Avatar Panel -->
        <div class="glass-card profile-avatar-card">
            <h4 style="font-weight: 700; color: var(--primary-blue);"><i class="fas fa-camera"></i> Profile Picture</h4>
            
            <img src="images/<?php echo htmlspecialchars($user['profile_picture'] ?: 'default_avatar.png'); ?>" alt="Avatar" class="profile-avatar-display" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
            
            <form action="profile.php" method="POST" enctype="multipart/form-data" class="validated-form" style="width: 100%;">
                
                <div class="upload-btn-wrapper" style="width: 100%;">
                    <button class="btn btn-secondary" type="button" style="width: 100%;"><i class="fas fa-upload"></i> Upload Image</button>
                    <input type="file" name="avatar_file" id="avatar_file" accept="image/*" onchange="previewImage(event)">
                </div>
                
                <p style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.5rem;">Accepted: JPG, PNG, GIF. Max Size: 2MB.</p>
        </div>

        <!-- Right Account Details Form -->
        <div class="glass-card" style="padding: 2.5rem;">
            <h4 style="font-weight: 800; color: var(--primary-blue); margin-bottom: 1.5rem;"><i class="fas fa-user-cog"></i> Edit Credentials</h4>
            
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="text" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                </div>

                <h5 style="font-weight: 700; margin-top: 1.5rem; margin-bottom: 0.8rem; border-top: 1px solid var(--card-border); padding-top: 1.5rem;"><i class="fas fa-shield-alt"></i> Change Password</h5>
                <p style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 1rem;">Leave these blank if you do not wish to modify your current password.</p>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" id="password" class="form-control" placeholder="Min. 6 characters">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat new password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem; padding: 0.85rem;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>

    </div>

</div>

<script>
    // Preview avatar changes client-side instantly
    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function() {
            const output = document.querySelector('.profile-avatar-display');
            output.src = reader.result;
        }
        reader.readAsDataURL(event.target.files[0]);
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
