<?php
/**
 * Payment Page
 */
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$bookingId = (int) ($_GET['id'] ?? 0);
if (!$bookingId)
    redirect('/Smart Parking Management System/user/my_bookings.php');

$db = getDB();
$userId = (int) $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT b.id, b.vehicle_number, b.status, b.user_id,
           ps.slot_number, vt.name AS vehicle_type,
           vl.entry_time, vl.exit_time, vl.duration_minutes,
           p.id AS pay_id, p.amount, p.status AS pay_status
    FROM bookings b
    JOIN parking_slots ps ON b.slot_id = ps.id
    JOIN vehicle_types vt ON b.vehicle_type_id = vt.id
    LEFT JOIN vehicle_logs vl ON vl.booking_id = b.id
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE b.id = ? AND b.user_id = ?
    LIMIT 1
");
$stmt->execute([$bookingId, $userId]);
$b = $stmt->fetch();

if (!$b || $b['pay_status'] === 'paid')
    redirect('/Smart Parking Management System/user/my_bookings.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Payment — Smart Parking</title>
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
                    <h2>Payment</h2>
                    <p>Complete your parking payment</p>
                </div>
            </div>
            <div class="page-content" style="display:flex;justify-content:center">
                <div class="card fade-in" style="width:100%;max-width:480px">
                    <div style="text-align:center;margin-bottom:28px">
                        <div style="font-size:3rem;margin-bottom:12px">💳</div>
                        <h2>Payment Due</h2>
                        <p style="color:var(--text-muted)">Booking #
                            <?= $b['id'] ?> —
                            <?= sanitize($b['slot_number']) ?>
                        </p>
                    </div>

                    <!-- Bill Summary -->
                    <div
                        style="background:var(--bg-surface);border-radius:var(--radius-md);padding:20px;margin-bottom:24px">
                        <div class="ticket-row"><span class="ticket-label">Vehicle</span><span class="ticket-value">
                                <?= sanitize($b['vehicle_number']) ?>
                            </span></div>
                        <div class="ticket-row"><span class="ticket-label">Vehicle Type</span><span
                                class="ticket-value">
                                <?= sanitize($b['vehicle_type']) ?>
                            </span></div>
                        <div class="ticket-row"><span class="ticket-label">Duration</span><span class="ticket-value">
                                <?= $b['duration_minutes'] ? $b['duration_minutes'] . ' min' : '—' ?>
                            </span></div>
                        <div class="ticket-row"
                            style="border-top:1px solid var(--border);padding-top:12px;margin-top:4px">
                            <span style="font-weight:700">Total Amount</span>
                            <span style="font-size:1.5rem;font-weight:800;color:var(--primary-light)">₹
                                <?= number_format($b['amount'], 2) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="form-group">
                        <label class="form-label">Select Payment Method</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                            <label class="pay-method-card" id="cash-card" onclick="selectMethod('cash')">
                                <input type="radio" name="pay_method" value="cash" style="display:none" checked />
                                <div style="font-size:2rem">💵</div>
                                <div style="font-weight:600;margin-top:6px">Cash</div>
                                <div style="font-size:0.75rem;color:var(--text-muted)">Pay at counter</div>
                            </label>
                            <label class="pay-method-card" id="online-card" onclick="selectMethod('online')">
                                <input type="radio" name="pay_method" value="online" style="display:none" />
                                <div style="font-size:2rem">📱</div>
                                <div style="font-weight:600;margin-top:6px">Online</div>
                                <div style="font-size:0.75rem;color:var(--text-muted)">UPI / Card</div>
                            </label>
                        </div>
                    </div>

                    <button class="btn btn-primary btn-full" id="payBtn" onclick="processPayment(<?= $b['id'] ?>)">
                        <span class="btn-text">Pay ₹
                            <?= number_format($b['amount'], 2) ?>
                        </span>
                        <span class="btn-loader" style="display:none"></span>
                    </button>
                    <a href="/Smart Parking Management System/user/my_bookings.php" class="btn btn-secondary btn-full"
                        style="margin-top:10px">Cancel</a>
                </div>
            </div>
        </main>
    </div>

    <style>
        .pay-method-card {
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition);
        }

        .pay-method-card.selected {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
        }
    </style>

    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script>
        let selectedPayMethod = 'cash';
        selectMethod('cash');

        function selectMethod(m) {
            selectedPayMethod = m;
            document.querySelectorAll('.pay-method-card').forEach(c => c.classList.remove('selected'));
            document.getElementById(m + '-card').classList.add('selected');
        }

        async function processPayment(bookingId) {
            const btn = document.getElementById('payBtn');
            btn.querySelector('.btn-text').style.display = 'none';
            btn.querySelector('.btn-loader').style.display = 'inline-block';
            btn.disabled = true;

            const res = await ajax('/Smart Parking Management System/api/process_payment.php', 'POST', {
                booking_id: bookingId,
                method: selectedPayMethod
            });

            if (res.success) {
                showToast('✅ Payment successful!', 'success');
                setTimeout(() => location.href = '/Smart Parking Management System/user/ticket.php?id=' + bookingId, 1200);
            } else {
                showToast(res.message, 'error');
                btn.querySelector('.btn-text').style.display = 'inline';
                btn.querySelector('.btn-loader').style.display = 'none';
                btn.disabled = false;
            }
        }
    </script>
</body>

</html>