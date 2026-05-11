/**
 * Smart Parking — Real-time Slot Display via AJAX
 */

const BASE = '/Smart Parking Management System';
let selectedSlot = null;
let pollTimer = null;

const typeIcons = { Car: '🚗', Bike: '🏍️', Truck: '🚛' };

async function loadSlots() {
    const typeId = document.getElementById('filterType')?.value || '';
    const floor = document.getElementById('filterFloor')?.value || '';
    const grid = document.getElementById('slotGrid');

    try {
        const params = new URLSearchParams();
        if (typeId) params.set('type_id', typeId);
        if (floor) params.set('floor', floor);

        const res = await ajax(`${BASE}/api/get_slots.php?${params}`);
        if (!res.success) { showToast(res.message, 'error'); return; }

        renderSlots(res.slots);
        renderStats(res.summary);

        const label = document.getElementById('slotCountLabel');
        if (label) label.textContent = `${res.summary.available} of ${res.summary.total} available`;
    } catch (e) {
        if (grid) grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--danger)">Failed to load slots. Check server connection.</div>';
    }
}

function renderSlots(slots) {
    const grid = document.getElementById('slotGrid');
    if (!grid) return;

    if (!slots.length) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted)">No slots found for the selected filter.</div>';
        return;
    }

    grid.innerHTML = slots.map(s => {
        const icon = typeIcons[s.vehicle_type] || '🅿️';
        const cls = `slot-${s.status}`;
        const rate = `₹${parseFloat(s.rate_per_hour).toFixed(0)}/hr`;
        const click = s.status === 'available' ? `onclick="selectSlot(${JSON.stringify(s).replace(/"/g, '&quot;')})"` : '';
        return `
      <div class="slot-card ${cls}" ${click} title="${s.slot_number} — ${s.vehicle_type} — ${s.status}">
        <div class="slot-icon">${icon}</div>
        <div class="slot-number">${s.slot_number}</div>
        <div class="slot-type">${rate}</div>
      </div>
    `;
    }).join('');
}

function renderStats(summary) {
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('statTotal', summary.total);
    set('statAvailable', summary.available);
    set('statBooked', summary.booked);
    set('statOccupied', summary.occupied);
}

function selectSlot(slot) {
    selectedSlot = slot;
    document.getElementById('previewIcon').textContent = typeIcons[slot.vehicle_type] || '🅿️';
    document.getElementById('previewSlot').textContent = slot.slot_number;
    document.getElementById('previewType').textContent = `${slot.vehicle_type} • Floor ${slot.floor}`;
    document.getElementById('previewRate').textContent = `₹${parseFloat(slot.rate_per_hour).toFixed(2)} per hour`;
    document.getElementById('vehicleNumber').value = '';
    document.getElementById('vehicleError').textContent = '';
    openModal('bookingModal');
}

async function submitBooking() {
    if (!selectedSlot) return;
    const vnum = document.getElementById('vehicleNumber').value.toUpperCase().trim();
    const errEl = document.getElementById('vehicleError');
    errEl.textContent = '';

    if (!vnum || !/^[A-Z0-9\-]{3,15}$/.test(vnum)) {
        errEl.textContent = 'Enter a valid vehicle number (letters, digits, hyphens).';
        return;
    }

    const btn = document.getElementById('confirmBookBtn');
    btn.querySelector('.btn-text').style.display = 'none';
    btn.querySelector('.btn-loader').style.display = 'inline-block';
    btn.disabled = true;

    try {
        const res = await ajax(`${BASE}/api/book_slot.php`, 'POST', {
            slot_id: selectedSlot.id,
            vehicle_number: vnum,
            vehicle_type_id: selectedSlot.vehicle_type_id || null
        });

        if (res.success) {
            closeModal('bookingModal');
            showToast('🎉 Slot booked successfully! Check My Bookings.', 'success');
            loadSlots();
        } else {
            showToast(res.message, 'error');
        }
    } catch (e) {
        showToast('Booking failed. Try again.', 'error');
    } finally {
        btn.querySelector('.btn-text').style.display = 'inline';
        btn.querySelector('.btn-loader').style.display = 'none';
        btn.disabled = false;
    }
}

// Fetch vehicle_type_id from slot (already returned by API)
// Patch: ensure type id is included
const _origSelectSlot = selectSlot;

// Start polling every 10 seconds
function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(loadSlots, 10000);
}

// Init
document.addEventListener('DOMContentLoaded', () => {
    loadSlots();
    startPolling();
});
