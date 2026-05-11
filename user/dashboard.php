<?php
/**
 * User Dashboard — Real-time Parking Slot Availability
 */
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$db = getDB();
$vehicleTypes = $db->query("SELECT * FROM vehicle_types ORDER BY id")->fetchAll();
$floors = $db->query("SELECT DISTINCT floor FROM parking_slots ORDER BY floor")->fetchAll(PDO::FETCH_COLUMN);
$userName = $_SESSION['name'];
$userInitial = strtoupper(substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard — Smart Parking</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
</head>

<body>
    <div id="toast-container"></div>

    <div class="layout">
        <!-- Sidebar -->
        <?php include __DIR__ . '/../includes/user_sidebar.php'; ?>

        <!-- Main -->
        <main class="main-content">
            <div class="topbar">
                <div class="topbar-title">
                    <h2>Parking Dashboard</h2>
                    <p>Find and book your parking slot in real-time</p>
                </div>
                <div class="topbar-actions">
                    <span class="live-badge"><span class="live-dot"></span>Live</span>
                    <button class="btn btn-secondary btn-sm" onclick="loadSlots()">
                        <svg viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px">
                            <path fill-rule="evenodd"
                                d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                                clip-rule="evenodd" />
                        </svg>
                        Refresh
                    </button>
                    <button class="btn btn-sm" id="menuToggle" style="display:none">☰</button>
                </div>
            </div>

            <div class="page-content">
                <!-- Stats Row -->
                <div class="stats-grid" id="statsGrid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#6366F1" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <path d="M9 9h6M9 12h6M9 15h4" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" id="statTotal">—</div>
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
                            <div class="stat-value" id="statAvailable" style="color:#10B981">—</div>
                            <div class="stat-label">Available</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background:rgba(245,158,11,0.15)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#F59E0B" stroke-width="2">
                                <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="stat-value" id="statBooked" style="color:#F59E0B">—</div>
                            <div class="stat-label">Booked</div>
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
                            <div class="stat-value" id="statOccupied" style="color:#EF4444">—</div>
                            <div class="stat-label">Occupied</div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card" style="margin-bottom:24px">
                    <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center">
                        <div style="flex:1;min-width:160px">
                            <label class="form-label">Vehicle Type</label>
                            <select id="filterType" class="form-select" onchange="loadSlots()">
                                <option value="">All Types</option>
                                <?php foreach ($vehicleTypes as $t): ?>
                                    <option value="<?= $t['id'] ?>">
                                        <?= sanitize($t['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="flex:1;min-width:160px">
                            <label class="form-label">Floor</label>
                            <select id="filterFloor" class="form-select" onchange="loadSlots()">
                                <option value="">All Floors</option>
                                <?php foreach ($floors as $f): ?>
                                    <option value="<?= $f ?>">
                                        <?= $f === 'G' ? 'Ground Floor' : 'Floor ' . $f ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Legend -->
                <div class="slot-legend">
                    <div class="legend-item">
                        <div class="legend-dot available"></div>Available — Click to book
                    </div>
                    <div class="legend-item">
                        <div class="legend-dot booked"></div>Booked
                    </div>
                    <div class="legend-item">
                        <div class="legend-dot occupied"></div>Occupied
                    </div>
                </div>

                <!-- Slot Grid -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Parking Slots</h3>
                        <span id="slotCountLabel" style="font-size:0.8rem;color:var(--text-muted)">Loading…</span>
                    </div>
                    <div id="slotGrid" class="slot-grid">
                        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted)">
                            Loading slots…
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Booking Modal -->
    <div class="modal-overlay" id="bookingModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Book Parking Slot</h3>
                <button class="modal-close" onclick="closeModal('bookingModal')">
                    <svg viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <div id="slotPreview"
                style="background:var(--bg-surface);border-radius:12px;padding:16px;margin-bottom:20px;display:flex;gap:16px;align-items:center">
                <div id="previewIcon" style="font-size:2rem"></div>
                <div>
                    <div id="previewSlot" style="font-size:1.2rem;font-weight:700"></div>
                    <div id="previewType" style="font-size:0.8rem;color:var(--text-muted)"></div>
                    <div id="previewRate" style="font-size:0.85rem;color:var(--primary-light);margin-top:4px"></div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Vehicle Number</label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" />
                        <path
                            d="M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7a1 1 0 011 1v6.05A2.5 2.5 0 0117.95 16H19a1 1 0 001-1v-6a1 1 0 00-.293-.707L16.5 5.086A1 1 0 0015.793 5H15a1 1 0 00-1 1v1z" />
                    </svg>
                    <input type="text" id="vehicleNumber" class="form-input" placeholder="e.g. GJ01AB1234"
                        maxlength="15" style="text-transform:uppercase" />
                </div>
                <span class="form-error" id="vehicleError"></span>
            </div>

            <button class="btn btn-primary btn-full" id="confirmBookBtn" onclick="submitBooking()">
                <span class="btn-text">Confirm Booking</span>
                <span class="btn-loader" style="display:none"></span>
            </button>
        </div>
    </div>

    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script src="/Smart Parking Management System/assets/js/slots.js"></script>
</body>

</html>