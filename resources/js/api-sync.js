const api = (path, options = {}) => fetch(`/api/${path}`, { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' }, ...options }).then(async response => { const body = await response.json().catch(() => ({})); if (!response.ok) throw new Error(body.message || 'Request failed'); return body; });

const syncDashboard = async () => {
    try {
        const stats = await api('dashboard');
        const values = [stats.events, stats.guests, stats.attending, stats.checked_in];
        document.querySelectorAll('.stat strong').forEach((node, index) => { if (values[index] !== undefined) node.textContent = Number(values[index]).toLocaleString(); });
        document.body.dataset.apiConnected = 'true';
    } catch (error) { console.warn('EventPass API unavailable:', error.message); }
};

window.EventPassApi = { api, syncDashboard };
const enhanceIcons = () => {
    const icons = { Overview: 'fa-chart-pie', Events: 'fa-calendar-days', Guests: 'fa-users', 'QR codes': 'fa-qrcode', Reports: 'fa-chart-line', Subscription: 'fa-credit-card', Account: 'fa-user-circle' };
    document.querySelectorAll('nav button').forEach(button => { const label = button.querySelector('span')?.textContent?.trim(); if (label && icons[label] && !button.querySelector('.fa-solid')) button.innerHTML = `<i class="fa-solid ${icons[label]}" aria-hidden="true"></i><span>${label}</span>`; });
    document.querySelectorAll('.head-search').forEach(search => { if (!search.querySelector('.fa-solid')) search.firstChild.textContent = ''; search.insertAdjacentHTML('afterbegin', '<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>'); });
};
window.addEventListener('load', () => { syncDashboard(); enhanceIcons(); });
new MutationObserver(enhanceIcons).observe(document.body, { childList: true, subtree: true });
