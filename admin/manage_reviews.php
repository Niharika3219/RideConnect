<?php
// RideConnect Admin: Manage Customer Reviews Panel
require_once __DIR__ . '/../config.php';
check_login('admin');

// ACTION: Delete Review
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$del_id]);
        set_flash_message('success', "Review comment deleted successfully.");
    } catch (PDOException $e) {
        set_flash_message('danger', "Failed to delete review: " . $e->getMessage());
    }
    header("Location: manage_reviews.php");
    exit;
}

$reviews = [];
try {
    $reviews = $pdo->query("
        SELECT r.*, b.passenger_name, b.vehicle_type, d.name as driver_name 
        FROM reviews r 
        JOIN bookings b ON r.booking_id = b.id 
        LEFT JOIN drivers d ON b.driver_id = d.id 
        ORDER BY r.id DESC
    ")->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Manage Customer Reviews</h2>
            <p>Admin Control Panel: Monitor passenger ratings and feedback regarding driver partners.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-chevron-left"></i> Dashboard</a>
        </div>
    </div>

    <!-- Reviews list -->
    <div class="glass-card dashboard-list-card animate-fade-in-up">
        <h4 style="margin-bottom: 1.2rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-star"></i> Platform Feedback</h4>

        <?php if (count($reviews) === 0): ?>
            <p style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No reviews logged yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table" style="font-size: 0.85rem;">
                    <thead>
                        <tr>
                            <th>Review ID</th>
                            <th>Booking ID</th>
                            <th>Passenger Name</th>
                            <th>Driver Partner</th>
                            <th>Rating</th>
                            <th>Commentary</th>
                            <th>Date / Timestamp</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $row): ?>
                            <tr>
                                <td>#RC-REV-<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td>#RC-<?php echo str_pad($row['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['passenger_name']); ?></strong></td>
                                <td><span style="font-weight: 500;"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($row['driver_name'] ?: 'Unassigned'); ?></span></td>
                                <td>
                                    <div style="color: var(--warning); font-size: 0.82rem;">
                                        <?php for ($i = 0; $i < $row['rating']; $i++): ?>
                                            <i class="fas fa-star"></i>
                                        <?php endforeach; ?>
                                        (<?php echo $row['rating']; ?>.0)
                                    </div>
                                </td>
                                <td style="font-style: italic; max-width: 250px; color: var(--text-muted);">
                                    <?php echo htmlspecialchars('"' . $row['comment'] . '"'); ?>
                                </td>
                                <td style="font-size: 0.8rem;"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.3rem; justify-content: center;">
                                        <a href="manage_reviews.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" onclick="return confirm('Confirm removal of this customer review?');">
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

<?php require_once __DIR__ . '/../includes/header.php'; ?>
