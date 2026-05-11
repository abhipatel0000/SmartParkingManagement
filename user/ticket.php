<?php
/**
 * Booking Ticket & Bill Display
 */
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$bookingId = (int) ($_GET['id'] ?? 0);
if (!$bookingId)
    redirect('/Smart Parking Management System/user/my_bookings.php');

$db = getDB();
$userId = (int) $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT b.id, b.vehicle_number, b.status, b.booked_at, b.confirmed_at,
           u.name AS user_name, u.email, u.phone,
           ps.slot_number, ps.floor,
           vt.name AS vehicle_type,
           pr.rate_per_hour,
           vl.entry_time, vl.exit_time, vl.duration_minutes,
           p.amount, p.method AS pay_method, p.status AS pay_status, p.paid_at
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN parking_slots ps ON b.slot_id = ps.id
    JOIN vehicle_types vt ON b.vehicle_type_id = vt.id
    JOIN parking_rates pr ON pr.vehicle_type_id = b.vehicle_type_id
    LEFT JOIN vehicle_logs vl ON vl.booking_id = b.id
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE b.id = ? AND (b.user_id = ? OR ? = 'admin')
    LIMIT 1
");
$stmt->execute([$bookingId, $userId, $_SESSION['role']]);
$b = $stmt->fetch();

if (!$b)
    redirect('/Smart Parking Management System/user/my_bookings.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Ticket #
        <?= $b['id'] ?> — Smart Parking
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
                color: #000;
            }

            .ticket-card {
                border-color: #ccc;
            }
        }
    </style>
</head>

<body>
    <div class="layout">
        <?php include __DIR__ . '/../includes/user_sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar no-print">
                <div class="topbar-title">
                    <h2>Parking Ticket</h2>
                    <p>Booking #
                        <?= $b['id'] ?>
                    </p>
                </div>
                <div class="topbar-actions">
                    <button class="btn btn-secondary btn-sm" onclick="window.print()">🖨 Print Ticket</button>
                    <a href="/Smart Parking Management System/user/my_bookings.php" class="btn btn-secondary btn-sm">←
                        Back</a>
                </div>
            </div>
            <div class="page-content" style="display:flex;justify-content:center">
                <div class="ticket-card fade-in" style="width:100%;max-width:520px">
                    <!-- Header -->
                    <div class="ticket-header">
                        <div style="font-size:2.5rem;margin-bottom:8px">🅿️</div>
                        <h2 style="margin-bottom:4px">PARKING TICKET</h2>
                        <p style="color:var(--text-muted);font-size:0.85rem">Smart Parking Management System</p>
                        <div style="margin-top:12px">
                            <span class="badge <?= $b['pay_status'] === 'paid' ? 'badge-success' : 'badge-warning' ?>"
                                style="font-size:0.85rem">
                                <?= $b['pay_status'] === 'paid' ? '✓ PAID' : 'PAYMENT PENDING' ?>
                            </span>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="ticket-row"><span class="ticket-label">Booking ID</span><span class="ticket-value">#
                            <?= $b['id'] ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Slot Number</span><span class="ticket-value">
                            <?= sanitize($b['slot_number']) ?> (Floor
                            <?= sanitize($b['floor']) ?>)
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Vehicle Number</span><span class="ticket-value">
                            <?= sanitize($b['vehicle_number']) ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Vehicle Type</span><span class="ticket-value">
                            <?= sanitize($b['vehicle_type']) ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Owner Name</span><span class="ticket-value">
                            <?= sanitize($b['user_name']) ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Contact</span><span class="ticket-value">
                            <?= sanitize($b['email']) ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Booked At</span><span class="ticket-value">
                            <?= date('d M Y, H:i', strtotime($b['booked_at'])) ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Entry Time</span><span class="ticket-value">
                            <?= $b['entry_time'] ? date('d M Y, H:i', strtotime($b['entry_time'])) : '—' ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Exit Time</span><span class="ticket-value">
                            <?= $b['exit_time'] ? date('d M Y, H:i', strtotime($b['exit_time'])) : '—' ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Duration</span><span class="ticket-value">
                            <?= $b['duration_minutes'] ? $b['duration_minutes'] . ' minutes' : '—' ?>
                        </span></div>
                    <div class="ticket-row"><span class="ticket-label">Rate Per Hour</span><span class="ticket-value">₹
                            <?= number_format($b['rate_per_hour'], 2) ?>
                        </span></div>

                    <!-- Total -->
                    <div class="ticket-row" style="border-top:2px dashed var(--border);margin-top:8px;padding-top:16px">
                        <span class="ticket-label" style="font-size:1rem;font-weight:700">Total Amount</span>
                        <span class="ticket-total">₹
                            <?= $b['amount'] ? number_format($b['amount'], 2) : '0.00' ?>
                        </span>
                    </div>

                    <?php if ($b['pay_status'] === 'paid'): ?>
                        <div class="ticket-row"><span class="ticket-label">Payment Method</span><span class="ticket-value">
                                <?= ucfirst($b['pay_method']) ?>
                            </span></div>
                        <div class="ticket-row"><span class="ticket-label">Paid At</span><span class="ticket-value">
                                <?= date('d M Y, H:i', strtotime($b['paid_at'])) ?>
                            </span></div>
                    <?php endif; ?>

                    <?php if ($b['status'] === 'completed' && $b['pay_status'] !== 'paid'): ?>
                        <div style="margin-top:20px">
                            <a href="/Smart Parking Management System/user/payment.php?id=<?= $b['id'] ?>"
                                class="btn btn-primary btn-full">Proceed to Payment →</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="/Smart Parking Management System/assets/js/main.js"></script>
</body>

</html>