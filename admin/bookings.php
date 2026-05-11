<?php
/**
 * Admin — All Bookings
 */
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();

$db = getDB();
$filter = $_GET['status'] ?? '';
$where = $filter ? "WHERE b.status = '$filter'" : '';

$bookings = $db->query("
    SELECT b.id, b.vehicle_number, b.status, b.booked_at, b.confirmed_at,
           u.name AS user_name, u.phone,
           ps.slot_number, ps.floor,
           vt.name AS vehicle_type,
           vl.entry_time, vl.exit_time, vl.duration_minutes,
           p.amount, p.status AS pay_status
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN parking_slots ps ON b.slot_id = ps.id
    JOIN vehicle_types vt ON b.vehicle_type_id = vt.id
    LEFT JOIN vehicle_logs vl ON vl.booking_id = b.id
    LEFT JOIN payments p ON p.booking_id = b.id
    $where
    ORDER BY b.booked_at DESC
    LIMIT 200
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>All Bookings — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
</head>

<body>
    <div id="toast-container"></div>
    <div class="layout">
        <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <div class="topbar-title">
                    <h2>All Bookings</h2>
                    <p>Manage vehicle entry, exit, and bookings</p>
                </div>
            </div>
            <div class="page-content">
                <!-- Filter tabs -->
                <div class="floor-tabs" style="margin-bottom:20px">
                    <a href="?status=" class="floor-tab <?= !$filter ? 'active' : '' ?>">All</a>
                    <a href="?status=pending" class="floor-tab <?= $filter === 'pending' ? 'active' : '' ?>">Pending</a>
                    <a href="?status=confirmed"
                        class="floor-tab <?= $filter === 'confirmed' ? 'active' : '' ?>">Confirmed
                        (Inside)</a>
                    <a href="?status=completed"
                        class="floor-tab <?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
                    <a href="?status=cancelled"
                        class="floor-tab <?= $filter === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Bookings (
                            <?= count($bookings) ?>)
                        </h3>
                    </div>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Slot</th>
                                    <th>Vehicle</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Booked</th>
                                    <th>Entry</th>
                                    <th>Exit</th>
                                    <th>Duration</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $b):
                                    $sc = ['pending' => 'badge-warning', 'confirmed' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'][$b['status']] ?? 'badge-primary';
                                    $pc = ['pending' => 'badge-warning', 'paid' => 'badge-success', 'failed' => 'badge-danger'][$b['pay_status'] ?? 'pending'] ?? 'badge-warning';
                                    ?>
                                    <tr>
                                        <td>#
                                            <?= $b['id'] ?>
                                        </td>
                                        <td>
                                            <?= sanitize($b['user_name']) ?><br><small style="color:var(--text-muted)">
                                                <?= sanitize($b['phone'] ?? '') ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?= sanitize($b['slot_number']) ?><br><small
                                                style="color:var(--text-muted)">Floor
                                                <?= sanitize($b['floor']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?= sanitize($b['vehicle_number']) ?>
                                        </td>
                                        <td>
                                            <?= sanitize($b['vehicle_type']) ?>
                                        </td>
                                        <td><span class="badge <?= $sc ?>">
                                                <?= ucfirst($b['status']) ?>
                                            </span></td>
                                        <td>
                                            <?= date('d M, H:i', strtotime($b['booked_at'])) ?>
                                        </td>
                                        <td>
                                            <?= $b['entry_time'] ? date('H:i', strtotime($b['entry_time'])) : '—' ?>
                                        </td>
                                        <td>
                                            <?= $b['exit_time'] ? date('H:i', strtotime($b['exit_time'])) : '—' ?>
                                        </td>
                                        <td>
                                            <?= $b['duration_minutes'] ? $b['duration_minutes'] . 'm' : '—' ?>
                                        </td>
                                        <td>
                                            <?= $b['amount'] ? '₹' . number_format($b['amount'], 2) : '—' ?>
                                        </td>
                                        <td>
                                            <?= $b['pay_status'] ? '<span class="badge ' . $pc . '">' . ucfirst($b['pay_status']) . '</span>' : '—' ?>
                                        </td>
                                        <td style="white-space:nowrap">
                                            <?php if (in_array($b['status'], ['pending', 'confirmed'])): ?>
                                                <button class="btn btn-success btn-sm"
                                                    onclick="adminEntry(<?= $b['id'] ?>)">Entry</button>
                                            <?php endif; ?>
                                            <?php if ($b['status'] === 'confirmed'): ?>
                                                <button class="btn btn-warning btn-sm"
                                                    onclick="adminExit(<?= $b['id'] ?>)">Exit</button>
                                            <?php endif; ?>
                                            <?php if ($b['status'] === 'completed'): ?>
                                                <a href="/Smart Parking Management System/user/ticket.php?id=<?= $b['id'] ?>"
                                                    class="btn btn-secondary btn-sm">Ticket</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script src="/Smart Parking Management System/assets/js/admin.js"></script>
</body>

</html>