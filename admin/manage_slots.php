<?php
/**
 * Admin — Manage Parking Slots
 */
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();

$db = getDB();
$vehicleTypes = $db->query("SELECT * FROM vehicle_types ORDER BY id")->fetchAll();
$floors = $db->query("SELECT DISTINCT floor FROM parking_slots ORDER BY floor")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Manage Slots — Admin</title>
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
                    <h2>Manage Parking Slots</h2>
                    <p>Add, edit or remove parking slots</p>
                </div>
                <div class="topbar-actions">
                    <button class="btn btn-primary btn-sm" onclick="openModal('addSlotModal')">+ Add Slot</button>
                </div>
            </div>
            <div class="page-content">
                <div class="card">
                    <div id="slotsTableWrap" class="table-wrapper">
                        <div style="padding:40px;text-align:center;color:var(--text-muted)">Loading…</div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Slot Modal -->
    <div class="modal-overlay" id="addSlotModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Parking Slot</h3>
                <button class="modal-close" onclick="closeModal('addSlotModal')"><svg viewBox="0 0 20 20"
                        fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd" />
                    </svg></button>
            </div>
            <div class="form-group">
                <label class="form-label">Slot Number</label>
                <input type="text" id="newSlotNum" class="form-input" placeholder="e.g. G-C11"
                    style="padding-left:16px" />
            </div>
            <div class="form-group">
                <label class="form-label">Floor</label>
                <input type="text" id="newFloor" class="form-input" placeholder="G or 1" style="padding-left:16px"
                    value="G" />
            </div>
            <div class="form-group">
                <label class="form-label">Vehicle Type</label>
                <select id="newTypeId" class="form-select">
                    <?php foreach ($vehicleTypes as $t): ?>
                        <option value="<?= $t['id'] ?>">
                            <?= sanitize($t['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary btn-full" onclick="addSlot()">Add Slot</button>
        </div>
    </div>

    <!-- Edit Slot Modal -->
    <div class="modal-overlay" id="editSlotModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Slot</h3>
                <button class="modal-close" onclick="closeModal('editSlotModal')"><svg viewBox="0 0 20 20"
                        fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd" />
                    </svg></button>
            </div>
            <input type="hidden" id="editSlotId" />
            <div class="form-group">
                <label class="form-label">Floor</label>
                <input type="text" id="editFloor" class="form-input" style="padding-left:16px" />
            </div>
            <div class="form-group">
                <label class="form-label">Vehicle Type</label>
                <select id="editTypeId" class="form-select">
                    <?php foreach ($vehicleTypes as $t): ?>
                        <option value="<?= $t['id'] ?>">
                            <?= sanitize($t['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Status Override</label>
                <select id="editStatus" class="form-select">
                    <option value="">— No change —</option>
                    <option value="available">Available</option>
                    <option value="booked">Booked</option>
                    <option value="occupied">Occupied</option>
                </select>
            </div>
            <button class="btn btn-primary btn-full" onclick="updateSlot()">Save Changes</button>
        </div>
    </div>

    <script src="/Smart Parking Management System/assets/js/main.js"></script>
    <script src="/Smart Parking Management System/assets/js/admin.js"></script>
    <script>



        async function loadSlotsTable() {
            const wrap = document.getElementById('slotsTableWrap');
            try {
                const res = await ajax(`${BASE}/api/admin_slots.php`);
                if (!res.success) {
                    wrap.innerHTML = `<div style="padding:40px;text-align:center;color:var(--danger,#ef4444)">⚠️ ${res.message || 'Failed to load slots'}</div>`;
                    return;
                }

                const statBadge = { available: 'badge-success', booked: 'badge-warning', occupied: 'badge-danger' };

                wrap.innerHTML = `<table class="data-table">
    <thead><tr><th>#</th><th>Slot No.</th><th>Floor</th><th>Vehicle Type</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>${res.slots.map(s => `
      <tr>
        <td>${s.id}</td>
        <td><strong>${s.slot_number}</strong></td>
        <td>Floor ${s.floor}</td>
        <td>${s.vehicle_type}</td>
        <td><span class="badge ${statBadge[s.status] || 'badge-primary'}">${s.status}</span></td>
        <td style="white-space:nowrap">
          <button class="btn btn-secondary btn-sm" onclick='openEdit(${JSON.stringify(s)})'>Edit</button>
          <button class="btn btn-danger btn-sm" onclick="deleteSlot(${s.id})">Delete</button>
        </td>
      </tr>`).join('')}
    </tbody>
  </table>`;
            } catch (err) {
                wrap.innerHTML = `<div style="padding:40px;text-align:center;color:var(--danger,#ef4444)">⚠️ Network error: ${err.message}</div>`;
            }
        }

        async function addSlot() {
            const res = await ajax(`${BASE}/api/admin_slots.php`, 'POST', {
                slot_number: document.getElementById('newSlotNum').value,
                floor: document.getElementById('newFloor').value,
                vehicle_type_id: document.getElementById('newTypeId').value
            });
            showToast(res.message, res.success ? 'success' : 'error');
            if (res.success) { closeModal('addSlotModal'); loadSlotsTable(); }
        }

        function openEdit(slot) {
            document.getElementById('editSlotId').value = slot.id;
            document.getElementById('editFloor').value = slot.floor;
            document.getElementById('editTypeId').value = slot.vehicle_type_id;
            document.getElementById('editStatus').value = '';
            openModal('editSlotModal');
        }

        async function updateSlot() {
            const res = await ajax(`${BASE}/api/admin_slots.php`, 'PUT', {
                id: document.getElementById('editSlotId').value,
                floor: document.getElementById('editFloor').value,
                vehicle_type_id: document.getElementById('editTypeId').value,
                status: document.getElementById('editStatus').value || undefined
            });
            showToast(res.message, res.success ? 'success' : 'error');
            if (res.success) { closeModal('editSlotModal'); loadSlotsTable(); }
        }

        async function deleteSlot(id) {
            if (!confirm('Delete this slot?')) return;
            const res = await ajax(`${BASE}/api/admin_slots.php`, 'DELETE', { id });
            showToast(res.message, res.success ? 'success' : 'error');
            if (res.success) loadSlotsTable();
        }

        loadSlotsTable();
    </script>
</body>

</html>