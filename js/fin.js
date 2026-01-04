// =============================================
// js/fin.js – UI Logic, Admin, AI Chat, Settings
// =============================================

const API_BASE = 'http://localhost/tuts-app/api';

document.addEventListener('DOMContentLoaded', () => {
    feather?.replace();
    applyPreferences();
    renderStatusBanner();

    // Page-specific inits
    document.getElementById('aiQuery') && initAIChat();
    document.getElementById('dataSaverToggle') && initSettingsPage();
    document.getElementById('revenueChart') && initAdminDashboard();
});

// ———————————————— PREFERENCES ————————————————
function applyPreferences() {
    const isPremium = localStorage.getItem('premium_mode') === 'true';
    const isDataSaver = localStorage.getItem('data_saver') === 'true';

    document.body.classList.toggle('premium-mode', isPremium);
    document.body.classList.toggle('data-saver', isDataSaver);
}

function togglePremium() {
    const enabled = !document.body.classList.contains('premium-mode');
    document.body.classList.toggle('premium-mode', enabled);
    localStorage.setItem('premium_mode', enabled);
    updateModeIcon(enabled);
    showToast(enabled ? 'Premium Mode Activated' : 'Standard Mode');
}

function updateModeIcon(premium) {
    const text = document.getElementById('modeText');
    const icon = document.getElementById('modeIcon');
    if (text) text.textContent = premium ? 'Premium' : 'Standard';
    if (icon) {
        icon.dataset.feather = premium ? 'moon' : 'sun';
        feather.replace();
    }
}

function toggleDataSaver() {
    const enabled = !document.body.classList.contains('data-saver');
    document.body.classList.toggle('data-saver', enabled);
    localStorage.setItem('data_saver', enabled);
    initSettingsPage();
    showToast(enabled ? 'Data Saver ON (Images hidden)' : 'Data Saver OFF');
}

// ———————————————— STATUS BANNER ————————————————
function renderStatusBanner() {
    const banner = document.getElementById('verificationBanner') || document.getElementById('studentStatus');
    if (!banner) return;

    const user = getCurrentUser();
    if (!user || user.status !== 'pending') return;

    banner.innerHTML = `
        <div class="glass" style="background:rgba(255,159,28,0.15); border:1px solid orange; padding:1rem; border-radius:12px; margin-bottom:1.5rem">
            <i data-feather="clock" style="width:20px; vertical-align:middle"></i>
            <strong style="margin-left:0.5rem">Verification Pending</strong>
            <p style="margin:0.4rem 0 0; font-size:0.9rem; opacity:0.9">
                Your tutor application is under review. You’ll get an email within 48 hours.
            </p>
        </div>`;
    feather.replace();
    document.querySelectorAll('.hidden-for-pending')?.forEach(el => el.style.display = 'none');
}

// ———————————————— ADMIN DASHBOARD ————————————————
async function initAdminDashboard() {
    const container = document.getElementById('userList');
    try {
        const res = await fetch(`${API_BASE}/get_admin_data.php`);
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch { throw new Error('Invalid JSON from server'); }

        if (!data.success) throw new Error(data.message || 'Failed');

        refreshAdminUI(data);
        initRevenueChart(data.chart_data || { labels: [], values: [] });

    } catch (err) {
        console.error(err);
        container.innerHTML = `<p style="color:var(--danger); text-align:center">Server Error</p>`;
    }
}

function refreshAdminUI(data) {
    // Update counters
    ['pendingCount', 'reportCount', 'totalRevenue', 'platformFee'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = id.includes('Revenue') || id.includes('Fee') 
            ? 'R' + (data.stats[id.replace(/Count|Revenue|Fee/g, '').toLowerCase()] || 0)
            : (data.stats[id.replace(/Count/g, '').toLowerCase()] || 0);
    });

    // Users table, transactions, reports (same as your original – kept clean)
    // ... (your existing refreshAdminUI code works perfectly here)
}

// ———————————————— TOAST ————————————————
function showToast(message, duration = 2800) {
    const old = document.getElementById('app-toast');
    old?.remove();

    const toast = document.createElement('div');
    toast.id = 'app-toast';
    toast.textContent = message;
    toast.style.cssText = `
        position:fixed; bottom:80px; left:50%; transform:translateX(-50%) scale(0.9);
        background:#000; color:#fff; padding:0.9rem 1.8rem; border-radius:50px;
        font-weight:600; z-index:9999; box-shadow:0 10px 30px rgba(0,0,0,0.4);
        opacity:0; transition:all 0.35s cubic-bezier(0.68, -0.55, 0.27, 1.55);
    `;
    document.body.appendChild(toast);

    requestAnimationFrame(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(-50%) scale(1)';
    });

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) scale(0.9)';
        setTimeout(() => toast.remove(), 400);
    }, duration);
}

// Call these on your pages
window.togglePremium = togglePremium;
window.toggleDataSaver = toggleDataSaver;
window.logout = logout;