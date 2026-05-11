<?php
/**
 * My Bookings — User booking history
 */
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$db = getDB();
$userId = (int) $_SESSION['user_id'];

$bookings = $db->prepare("
    SELECT b.id, b.vehicle_number, b.status, b.booked_at, b.confirmed_at,
           ps.slot_number, ps.floor,
           vt.name AS vehicle_type,
           vl.entry_time, vl.exit_time, vl.duration_minutes,
           p.amount, p.method AS pay_method, p.status AS pay_status
    FROM bookings b
    JOIN parking_slots ps ON b.slot_id = ps.id
    JOIN vehicle_types vt ON b.vehicle_type_id = vt.id
    LEFT JOIN vehicle_logs vl ON vl.booking_id = b.id
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE b.user_id = ?
    ORDER BY b.booked_at DESC
    LIMIT 50
");
$bookings->execute([$userId]);
$rows = $bookings->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>My Bookings — Smart Parking</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
</head>

<body>
    <div id="toast-container"></div>
    <div class="layout">
        <?php include __DIR__ . '/../includes/user_sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <div class="topbar-title">
                    <h2>My Bookings</h2>
                    <p>Your parking booking history</p>
                </div>
            </div>
            <div class="page-content">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">All Bookings</h3>
                        <a href="/Smart Parking Management System/user/dashboard.php" class="btn btn-primary btn-sm">+
                            Book New Slot</a>
                    </div>
                    <?php if (!$rows): ?>
                        <div style="text-align:center;padding:60px;color:var(--text-muted)">
                            <div style="font-size:3rem;margin-bottom:12px">🅿️</div>
                            <p>No bookings yet. <a href="/Smart Parking Management System/user/dashboard.php">Book your
                                    first slot!</a></p>
                        </div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>#ID</th>
                                        <th>Slot</th>
                                        <th>Vehicle</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Booked At</th>
                                        <th>Entry</th>
                                        <th>Exit</th>
                                        <th>Duration</th>
                                        <th>Bill</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $b):
                                        $statusBadge = [
                                            'pending' => 'badge-warning',
                                            'confirmed' => 'badge-info',
                                            'completed' => 'badge-success',
                                            'cancelled' => 'badge-danger'
                                        ][$b['status']] ?? 'badge-primary';
                                        $payBadge = [
                                            'pending' => 'badge-warning',
                                            'paid' => 'badge-success',
                                            'failed' => 'badge-danger'
                                        ][$b['pay_status'] ?? 'pending'] ?? 'badge-warning';
                                        ?>
                                        <tr>
                                            <td>#
                                                <?= $b['id'] ?>
                                            </td>
                                            <td><strong>
                                                    <?= sanitize($b['slot_number']) ?>
                                                </strong><br><small style="color:var(--text-muted)">Floor
                                                    <?= sanitize($b['floor']) ?>
                                                </small></td>
                                            <td>
                                                <?= sanitize($b['vehicle_number']) ?>
                                            </td>
                                            <td>
                                                <?= sanitize($b['vehicle_type']) ?>
                                            </td>
                                            <td><span class="badge <?= $statusBadge ?>">
                                                    <?= ucfirst($b['status']) ?>
                                                </span></td>
                                            <td>
                                                <?= date('d M Y H:i', strtotime($b['booked_at'])) ?>
                                            </td>
                                            <td>
                                                <?= $b['entry_time'] ? date('H:i', strtotime($b['entry_time'])) : '—' ?>
                                            </td>
                                            <td>
                                                <?= $b['exit_time'] ? date('H:i', strtotime($b['exit_time'])) : '—' ?>
                                            </td>
                                            <td>
                                                <?= $b['duration_minutes'] ? $b['duration_minutes'] . ' min' : '—' ?>
                                            </td>
                                            <td>
                                                <?= $b['amount'] ? '₹' . number_format($b['amount'], 2) : '—' ?>
                                            </td>
                                            <td>
                                                <?php if ($b['pay_status']): ?>
                                                    <span class="badge <?= $payBadge ?>">
                                                        <?= ucfirst($b['pay_status']) ?>
                                                    </span>
                                                <?php else: ?>—
                                                <?php endif; ?>
                                            </td>
                                            <td style="white-space:nowrap">
                                                <?php if ($b['status'] === 'completed' && $b['pay_status'] === 'pending'): ?>
                                                    <a href="/Smart Parking Management System/user/payment.php?id=<?= $b['id'] ?>"
                                                        class="btn btn-success btn-sm">Pay Now</a>
                                                <?php endif; ?>
                                                <?php if ($b['status'] === 'completed'): ?>
                                                    <a href="/Smart Parking Management System/user/ticket.php?id=<?= $b['id'] ?>"
                                                        class="btn btn-secondary btn-sm">Ticket</a>
                                                <?php endif; ?>
                                                <?php if (in_array($b['status'], ['pending'])): ?>
                                                    <button class="btn btn-danger btn-sm"
                                                        onclick="cancelBooking(<?= $b['id'] ?>)">Cancel</button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script>
        async function cancelBooking(id) {
            if (!confirm('Cancel this booking?')) return;
            const res = await ajax('/Smart Parking Management System/api/cancel_booking.php', 'POST', { booking_id: id });
            if (res.success) { showToast('Booking cancelled.', 'success'); setTimeout(() => location.reload(), 1200); }
            else showToast(res.message, 'error');
        }
    </script>
</body>

</html>