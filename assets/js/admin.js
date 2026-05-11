/**
 * Smart Parking — Admin Panel JavaScript
 */
const BASE = '/Smart Parking Management System';

// Record vehicle entry (Admin action)
async function recordEntry(bookingId) {
    if (!confirm('Record vehicle entry for booking #' + bookingId + '?')) return;
    const res = await ajax(`${BASE}/api/vehicle_entry.php`, 'POST', { booking_id: bookingId });
    showToast(res.message, res.success ? 'success' : 'error');
    if (res.success) setTimeout(() => location.reload(), 1200);
}

// Record vehicle exit (Admin action)
async function recordExit(bookingId) {
    if (!confirm('Record vehicle exit for booking #' + bookingId + '? This will calculate the bill.')) return;
    const res = await ajax(`${BASE}/api/vehicle_exit.php`, 'POST', { booking_id: bookingId });
    if (res.success) {
        const { duration_min, amount } = res;
        showToast(`Exit recorded! Duration: ${duration_min} min | Bill: ₹${parseFloat(amount).toFixed(2)}`, 'success');
        setTimeout(() => location.reload(), 2500);
    } else {
        showToast(res.message, 'error');
    }
}

// Also expose as adminEntry / adminExit (used in bookings.php)
const adminEntry = recordEntry;
const adminExit = recordExit;

// Cancel booking (Admin)
async function adminCancel(bookingId) {
    if (!confirm('Cancel booking #' + bookingId + '?')) return;
    const res = await ajax(`${BASE}/api/cancel_booking.php`, 'POST', { booking_id: bookingId });
    showToast(res.message, res.success ? 'success' : 'error');
    if (res.success) setTimeout(() => location.reload(), 1200);
}
