/**
 * Smart Parking — Main JavaScript Utilities
 */

// ── Toast Notifications ──
function showToast(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = {
        success: '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>',
        error: '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>',
        warning: '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>',
        info: '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>'
    };

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `${icons[type] || icons.info}<span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => toast.remove(), 4000);
}

// ── Tab Session Management ────────────────────────────────────────────────────
// Priority 1: URL param  → survives hard-refresh AND keeps _tabId in sync with
//             the PHP session that was created for this URL's _tid.
// Priority 2: sessionStorage → for pages where the URL has no _tid yet.
const _tabId = (function () {
    const urlParam = new URLSearchParams(location.search).get('_tid');
    if (urlParam && /^[a-z0-9]+$/i.test(urlParam)) {
        sessionStorage.setItem('_sp_tid', urlParam); // keep sessionStorage in sync
        return urlParam;
    }
    let id = sessionStorage.getItem('_sp_tid');
    if (!id) {
        id = Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
        sessionStorage.setItem('_sp_tid', id);
    }
    return id;
})();

// Inject _tid into every same-origin link before navigation
document.addEventListener('click', function (e) {
    const a = e.target.closest('a[href]');
    if (!a) return;
    try {
        const url = new URL(a.href, location.origin);
        if (url.origin === location.origin) {
            url.searchParams.set('_tid', _tabId);
            a.href = url.toString();
        }
    } catch (_) { }
}, true);

// Inject _tid into every form submission
document.addEventListener('submit', function (e) {
    const form = e.target;
    let inp = form.querySelector('input[name="_tid"]');
    if (!inp) {
        inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = '_tid';
        form.appendChild(inp);
    }
    inp.value = _tabId;
}, true);

// ── AJAX Helper ──
async function ajax(url, method = 'GET', data = null) {
    // Always embed _tid in the URL so PHP reads it via $_GET — more reliable
    // than the X-Tab-Id header alone (some servers strip custom headers).
    const sep = url.includes('?') ? '&' : '?';
    const fullUrl = url + sep + '_tid=' + encodeURIComponent(_tabId);

    const opts = { method, headers: { 'X-Tab-Id': _tabId } };
    if (data) {
        if (data instanceof FormData) {
            opts.body = data;
        } else {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(data);
        }
    }
    const res = await fetch(fullUrl, opts);
    return res.json();
}


// ── Format currency (₹) ──
function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toFixed(2);
}

// ── Format datetime ──
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) +
        ' ' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
}

// ── Modal helpers ──
function openModal(id) {
    document.getElementById(id)?.classList.add('open');
}
function closeModal(id) {
    document.getElementById(id)?.classList.remove('open');
}

// ── Close modal on overlay click ──
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});

// ── Mobile sidebar toggle ──
const menuBtn = document.getElementById('menuToggle');
const sidebar = document.querySelector('.sidebar');
if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
}

// ── Confirm dialog helper ──
function confirmAction(message) {
    return window.confirm(message);
}

// ── Set active nav item ──
(function setActiveNav() {
    const path = window.location.pathname;
    document.querySelectorAll('.nav-item').forEach(a => {
        if (a.getAttribute('href') && path.includes(a.getAttribute('href').split('/').pop().split('.')[0])) {
            a.classList.add('active');
        }
    });
})();
