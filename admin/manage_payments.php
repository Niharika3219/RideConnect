<?php
// RideConnect Admin: Manage Payments Ledger
require_once __DIR__ . '/../config.php';
check_login('admin');

$payments = [];
$search = "";

try {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search = clean_input($_GET['search']);
        $wildcard = "%" . $search . "%";
        $stmt = $pdo->prepare("
            SELECT p.*, b.passenger_name, b.vehicle_type 
            FROM payments p 
            JOIN bookings b ON p.booking_id = b.id 
            WHERE p.transaction_id LIKE ? OR p.payment_method LIKE ? OR p.payment_status LIKE ? OR b.passenger_name LIKE ? 
            ORDER BY p.id DESC
        ");
        $stmt->execute([$wildcard, $wildcard, $wildcard, $wildcard]);
        $payments = $stmt->fetchAll();
    } else {
        $payments = $pdo->query("
            SELECT p.*, b.passenger_name, b.vehicle_type 
            FROM payments p 
            JOIN bookings b ON p.booking_id = b.id 
            ORDER BY p.id DESC
        ")->fetchAll();
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    
    <div class="dashboard-header animate-fade-in">
        <div class="user-welcome">
            <h2>Billing & Payments Ledger</h2>
            <p>Admin Control Panel: Monitor system transaction IDs, invoice status, and mock processing records.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-chevron-left"></i> Dashboard</a>
        </div>
    </div>

    <!-- Search Box -->
    <div class="glass-card search-container animate-fade-in-up">
        <form action="manage_payments.php" method="GET" style="display: flex; gap: 1rem; width: 100%;">
            <input type="text" name="search" class="form-control search-input" placeholder="Search by Transaction ID, Method, Status, or Passenger name..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <?php if (!empty($search)): ?>
                <a href="manage_payments.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Transactions list -->
    <div class="glass-card dashboard-list-card animate-fade-in-up" style="margin-top: 1.5rem;">
        <h4 style="margin-bottom: 1.2rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-wallet"></i> Platform Transactions</h4>

        <?php if (count($payments) === 0): ?>
            <p style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No transaction records logged.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table" style="font-size: 0.85rem;">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Booking ID</th>
                            <th>Passenger Name</th>
                            <th>Vehicle Class</th>
                            <th>Gross Amount</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $row): ?>
                            <tr>
                                <td>
                                    <?php if ($row['transaction_id']): ?>
                                        <span style="font-family: monospace; font-weight: bold;"><?php echo htmlspecialchars($row['transaction_id']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.78rem; font-style: italic;">CASH_PAYOUT</span>
                                    <?php endif; ?>
                                </td>
                                <td>#RC-<?php echo str_pad($row['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['passenger_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['vehicle_type']); ?></td>
                                <td style="font-weight: 700; color: var(--primary-blue);">₹<?php echo number_format($row['amount'], 2); ?></td>
                                <td>
                                    <span style="font-weight: 500;">
                                        <?php if ($row['payment_method'] === 'Cash'): ?>
                                            <i class="fas fa-money-bill-wave" style="color: var(--success);"></i> Cash
                                        <?php elseif ($row['payment_method'] === 'UPI'): ?>
                                            <i class="fas fa-qrcode" style="color: var(--info);"></i> UPI
                                        <?php elseif ($row['payment_method'] === 'Wallet'): ?>
                                            <i class="fas fa-wallet" style="color: var(--warning);"></i> Wallet
                                        <?php else: ?>
                                            <i class="fas fa-credit-card"></i> Card
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $row['payment_status'] === 'Paid' ? 'badge-completed' : ($row['payment_status'] === 'Refunded' ? 'badge-cancelled' : 'badge-pending'); ?>" style="font-size: 0.7rem; padding: 0.2rem 0.4rem;">
                                        <?php echo $row['payment_status']; ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.8rem;"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
