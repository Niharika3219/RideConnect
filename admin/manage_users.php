<?php
// RideConnect Admin: Manage Customers Panel
require_once __DIR__ . '/../config.php';
check_login('admin');

$errors = [];
$success = false;

// 1. ACTION: Delete User
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$del_id]);
        set_flash_message('success', "Customer account deleted successfully.");
    } catch (PDOException $e) {
        set_flash_message('danger', "Failed to delete customer: " . $e->getMessage());
    }
    header("Location: manage_users.php");
    exit;
}

// Search & List Logic
$search = "";
$users = [];

try {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search = clean_input($_GET['search']);
        $wildcard = "%" . $search . "%";
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? 
            ORDER BY id DESC
        ");
        $stmt->execute([$wildcard, $wildcard, $wildcard]);
        $users = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
        $users = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Manage Customers</h2>
            <p>View registered passenger credentials or delete accounts.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-chevron-left"></i> Dashboard</a>
        </div>
    </div>

    <!-- Search Box -->
    <div class="glass-card search-container animate-fade-in-up">
        <form action="manage_users.php" method="GET" style="display: flex; gap: 1rem; width: 100%;">
            <input type="text" name="search" class="form-control search-input" placeholder="Search customer by name, email, or phone number..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <?php if (!empty($search)): ?>
                <a href="manage_users.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Customers logs card -->
    <div class="glass-card dashboard-list-card animate-fade-in-up" style="margin-top: 1.5rem;">
        <?php if (count($users) === 0): ?>
            <div style="text-align: center; padding: 3rem 0; color: var(--text-muted);">
                <i class="fas fa-users-slash" style="font-size: 3rem; opacity: 0.5; margin-bottom: 1rem;"></i>
                <h4>No customer records found.</h4>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Passenger ID</th>
                            <th>Avatar</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Registration Date</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $row): ?>
                            <tr>
                                <td>#RC-U-<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <img src="../images/<?php echo htmlspecialchars($row['profile_picture'] ?: 'default_avatar.png'); ?>" alt="Avatar" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
                                </td>
                                <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td style="font-size: 0.85rem;"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                        <a href="manage_users.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" onclick="return confirm('WARNING: Are you sure you want to delete this customer account? This action is permanent and deletes all bookings associated with them.');">
                                            <i class="fas fa-trash-alt"></i> Delete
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
