<?php
/**
 * Admin Dashboard
 */
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();

$db = getDB();

// Stats
$totalSlots = $db->query("SELECT COUNT(*) FROM parking_slots")->fetchColumn();
$available = $db->query("SELECT COUNT(*) FROM parking_slots WHERE status='available'")->fetchColumn();
$occupied = $db->query("SELECT COUNT(*) FROM parking_slots WHERE status='occupied'")->fetchColumn();
$booked = $db->query("SELECT COUNT(*) FROM parking_slots WHERE status='booked'")->fetchColumn();
$todayRev = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND DATE(paid_at)=CURDATE()")->fetchColumn();
$totalRev = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
$activeBook = $db->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','confirmed')")->fetchColumn();
$totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();

// Recent bookings
$recent = $db->query("
    SELECT b.id, b.vehicle_number, b.status, b.booked_at,
           u.name AS user_name, ps.slot_number, vt.name AS vehicle_type
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN parking_slots ps ON b.slot_id = ps.id
    JOIN vehicle_types vt ON b.vehicle_type_id = vt.id
    ORDER BY b.booked_at DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Admin Dashboard — Smart Parking</title>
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
                    <h2>Admin Dashboard</h2>
                    <p>System overview and quick actions</p>
                </div>
                <div class="topbar-actions">
                    <span class="live-badge"><span class="live-dot"></span>Live</span>
                </div>
            </div>
            <div class="page-content">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#6366F1" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <path d="M9 9h6M9 12h6M9 15h4" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value">
                                <?= $totalSlots ?>
                            </div>
                            <div class="stat-label">Total Slots</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(16,185,129,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#10B981" stroke-width="2">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#10B981">
                                <?= $available ?>
                            </div>
                            <div class="stat-label">Available</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(239,68,68,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#EF4444" stroke-width="2">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="15" y1="9" x2="9" y2="15" />
                                <line x1="9" y1="9" x2="15" y2="15" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#EF4444">
                                <?= $occupied ?>
                            </div>
                            <div class="stat-label">Occupied</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(245,158,11,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#F59E0B" stroke-width="2">
                                <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#F59E0B">
                                <?= $booked ?>
                            </div>
                            <div class="stat-label">Booked</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(16,185,129,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#10B981" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23" />
                                <path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#10B981">₹
                                <?= number_format($todayRev, 0) ?>
                            </div>
                            <div class="stat-label">Today's Revenue</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#6366F1" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23" />
                                <path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#A5B4FC">₹
                                <?= number_format($totalRev, 0) ?>
                            </div>
                            <div class="stat-label">Total Revenue</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(59,130,246,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#3B82F6" stroke-width="2">
                                <path
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#93C5FD">
                                <?= $activeBook ?>
                            </div>
                            <div class="stat-label">Active Bookings</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(139,92,246,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#8B5CF6" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" style="color:#C4B5FD">
                                <?= $totalUsers ?>
                            </div>
                            <div class="stat-label">Registered Users</div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div
                    style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:28px">
                    <a href="/Smart Parking Management System/admin/bookings.php" class="btn btn-primary">📋 View All
                        Bookings</a>
                    <a href="/Smart Parking Management System/admin/manage_slots.php" class="btn btn-secondary">🅿️
                        Manage Slots</a>
                    <a href="/Smart Parking Management System/admin/manage_rates.php" class="btn btn-secondary">💰 Set
                        Rates</a>
                    <a href="/Smart Parking Management System/admin/reports.php" class="btn btn-secondary">📊
                        Reports</a>
                </div>

                <!-- Recent Bookings -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Bookings</h3>
                        <a href="/Smart Parking Management System/admin/bookings.php"
                            class="btn btn-secondary btn-sm">View All</a>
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
                                    <th>Booked At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent as $r):
                                    $sc = ['pending' => 'badge-warning', 'confirmed' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'][$r['status']] ?? 'badge-primary';
                                    ?>
                                    <tr>
                                        <td>#
                                            <?= $r['id'] ?>
                                        </td>
                                        <td>
                                            <?= sanitize($r['user_name']) ?>
                                        </td>
                                        <td>
                                            <?= sanitize($r['slot_number']) ?>
                                        </td>
                                        <td>
                                            <?= sanitize($r['vehicle_number']) ?>
                                        </td>
                                        <td>
                                            <?= sanitize($r['vehicle_type']) ?>
                                        </td>
                                        <td><span class="badge <?= $sc ?>">
                                                <?= ucfirst($r['status']) ?>
                                            </span></td>
                                        <td>
                                            <?= date('d M, H:i', strtotime($r['booked_at'])) ?>
                                        </td>
                                        <td style="white-space:nowrap">
                                            <?php if ($r['status'] === 'pending' || $r['status'] === 'confirmed'): ?>
                                                <button class="btn btn-success btn-sm"
                                                    onclick="recordEntry(<?= $r['id'] ?>)">Entry</button>
                                                <button class="btn btn-warning btn-sm"
                                                    onclick="recordExit(<?= $r['id'] ?>)">Exit</button>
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