<?php
/**
 * Admin — Reports & Analytics
 */
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();

$db = getDB();

// Daily revenue (last 14 days)
$dailyRev = $db->query("
    SELECT DATE(paid_at) AS day, SUM(amount) AS total
    FROM payments
    WHERE status='paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
    GROUP BY DATE(paid_at)
    ORDER BY day
")->fetchAll();

// Monthly revenue (last 6 months)
$monthlyRev = $db->query("
    SELECT DATE_FORMAT(paid_at,'%Y-%m') AS month, SUM(amount) AS total
    FROM payments
    WHERE status='paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(paid_at,'%Y-%m')
    ORDER BY month
")->fetchAll();

// Top 5 most booked slots
$topSlots = $db->query("
    SELECT ps.slot_number, COUNT(b.id) AS count
    FROM bookings b
    JOIN parking_slots ps ON b.slot_id = ps.id
    GROUP BY b.slot_id
    ORDER BY count DESC LIMIT 5
")->fetchAll();

// Booking status breakdown
$statusBreak = $db->query("
    SELECT status, COUNT(*) AS count FROM bookings GROUP BY status
")->fetchAll();

// Summary stats
$totalPaid = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
$totalBook = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$avgDuration = $db->query("SELECT COALESCE(AVG(duration_minutes),0) FROM vehicle_logs WHERE exit_time IS NOT NULL")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Reports — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>

<body>
    <div class="layout">
        <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <div class="topbar-title">
                    <h2>Reports & Analytics</h2>
                    <p>Revenue and usage statistics</p>
                </div>
            </div>
            <div class="page-content">
                <!-- Summary Stats -->
                <div class="stats-grid" style="margin-bottom:28px">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(16,185,129,0.15)"><svg viewBox="0 0 24 24"
                                fill="none" stroke="#10B981" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23" />
                                <path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
                            </svg></div>
                        <div>
                            <div class="stat-value" style="color:#10B981">₹
                                <?= number_format($totalPaid, 2) ?>
                            </div>
                            <div class="stat-label">Total Revenue</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(99,102,241,0.15)"><svg viewBox="0 0 24 24"
                                fill="none" stroke="#6366F1" stroke-width="2">
                                <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
                            </svg></div>
                        <div>
                            <div class="stat-value">
                                <?= $totalBook ?>
                            </div>
                            <div class="stat-label">Total Bookings</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(59,130,246,0.15)"><svg viewBox="0 0 24 24"
                                fill="none" stroke="#3B82F6" stroke-width="2">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M12 6v6l4 2" />
                            </svg></div>
                        <div>
                            <div class="stat-value">
                                <?= round($avgDuration) ?>m
                            </div>
                            <div class="stat-label">Avg. Duration</div>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px">
                    <div class="card">
                        <h3 class="card-title" style="margin-bottom:20px">Daily Revenue (Last 14 Days)</h3>
                        <canvas id="dailyChart" height="200"></canvas>
                    </div>
                    <div class="card">
                        <h3 class="card-title" style="margin-bottom:20px">Booking Status Breakdown</h3>
                        <canvas id="statusChart" height="200"></canvas>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
                    <div class="card">
                        <h3 class="card-title" style="margin-bottom:20px">Monthly Revenue (Last 6 Months)</h3>
                        <canvas id="monthlyChart" height="200"></canvas>
                    </div>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Top Booked Slots</h3>
                        </div>
                        <?php foreach ($topSlots as $i => $ts): ?>
                            <div
                                style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-light)">
                                <div
                                    style="width:24px;height:24px;background:linear-gradient(135deg,var(--primary),var(--secondary));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:700">
                                    <?= $i + 1 ?>
                                </div>
                                <div style="flex:1;font-weight:600">
                                    <?= sanitize($ts['slot_number']) ?>
                                </div>
                                <div class="badge badge-primary">
                                    <?= $ts['count'] ?> bookings
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$topSlots): ?>
                            <p style="color:var(--text-muted);text-align:center;padding:20px">No data yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script>
        Chart.defaults.color = '#94A3B8';
        Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';

        const chartOptions = (opts = {}) => ({
            responsive: true,
            plugins: { legend: { display: opts.legend ?? false } },
            scales: opts.scales !== false ? {
                x: { grid: { color: 'rgba(255,255,255,0.04)' } },
                y: { grid: { color: 'rgba(255,255,255,0.04)' }, beginAtZero: true }
            } : {}
        });

        // Daily Revenue
        new Chart(document.getElementById('dailyChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($dailyRev, 'day')) ?>,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: <?= json_encode(array_column($dailyRev, 'total')) ?>,
                    backgroundColor: 'rgba(99,102,241,0.5)',
                    borderColor: '#6366F1',
                    borderWidth: 2,
                    borderRadius: 6
                }]
            },
            options: chartOptions()
        });

        // Monthly Revenue
        new Chart(document.getElementById('monthlyChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($monthlyRev, 'month')) ?>,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: <?= json_encode(array_column($monthlyRev, 'total')) ?>,
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16,185,129,0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#10B981'
                }]
            },
            options: chartOptions()
        });

        // Status Breakdown Doughnut
        const statusData = <?= json_encode(array_column($statusBreak, 'count')) ?>;
        const statusLabels = <?= json_encode(array_column($statusBreak, 'status')) ?>;
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels.map(s => s.charAt(0).toUpperCase() + s.slice(1)),
                datasets: [{
                    data: statusData,
                    backgroundColor: ['#F59E0B', '#3B82F6', '#10B981', '#EF4444'],
                    borderWidth: 0
                }]
            },
            options: { ...chartOptions({ legend: true, scales: false }), cutout: '65%' }
        });
    </script>
</body>

</html>