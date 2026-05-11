<?php
/**
 * Admin — Manage Parking Rates
 */
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Parking Rates — Admin</title>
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
                    <h2>Parking Rates</h2>
                    <p>Set hourly rates per vehicle type</p>
                </div>
            </div>
            <div class="page-content" style="max-width:640px">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Rate Configuration</h3>
                        <span style="font-size:0.8rem;color:var(--text-muted)">Changes apply to future billing</span>
                    </div>
                    <div id="ratesContainer">
                        <div style="padding:40px;text-align:center;color:var(--text-muted)">Loading…</div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script>
        const BASE = '/Smart Parking Management System';
        const typeIcons = { Car: '🚗', Bike: '🏍️', Truck: '🚛' };
        let rates = [];

        async function loadRates() {
            const res = await ajax(`${BASE}/api/admin_rates.php`);
            if (!res.success) { showToast('Failed to load rates', 'error'); return; }
            rates = res.rates;
            renderRates();
        }

        function renderRates() {
            document.getElementById('ratesContainer').innerHTML = rates.map(r => `
    <div style="display:flex;align-items:center;gap:16px;padding:20px;border-bottom:1px solid var(--border-light)">
      <div style="font-size:2.5rem">${typeIcons[r.vehicle_type] || '🅿️'}</div>
      <div style="flex:1">
        <div style="font-weight:700;font-size:1rem">${r.vehicle_type}</div>
        <div style="font-size:0.8rem;color:var(--text-muted)">Updated: ${new Date(r.updated_at).toLocaleDateString('en-IN')}</div>
      </div>
      <div style="display:flex;align-items:center;gap:8px">
        <span style="color:var(--text-muted);font-weight:600">₹</span>
        <input type="number" id="rate_${r.id}" value="${r.rate_per_hour}" min="0" step="5"
          style="width:90px;padding:8px 12px;background:var(--bg-surface);border:1px solid var(--border);border-radius:8px;color:var(--text-primary);font-family:inherit;font-weight:700;font-size:1rem"/>
        <span style="color:var(--text-muted);font-size:0.85rem">/hr</span>
        <button class="btn btn-primary btn-sm" onclick="saveRate(${r.id})">Save</button>
      </div>
    </div>
  `).join('');
        }

        async function saveRate(id) {
            const rate = parseFloat(document.getElementById(`rate_${id}`).value);
            if (isNaN(rate) || rate < 0) { showToast('Enter a valid rate', 'error'); return; }
            const res = await ajax(`${BASE}/api/admin_rates.php`, 'PUT', { id, rate_per_hour: rate });
            showToast(res.message, res.success ? 'success' : 'error');
            if (res.success) loadRates();
        }

        loadRates();
    </script>
</body>

</html>