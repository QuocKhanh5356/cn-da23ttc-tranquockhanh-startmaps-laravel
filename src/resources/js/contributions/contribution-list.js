import {createCategorySymbol} from '../categories/category-icons.js';

function showContribToast(message, isError = false) {
    let container = document.getElementById('cp-corner-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'cp-corner-toast-container';
        container.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:2000;display:grid;gap:8px;pointer-events:none;';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.textContent = message;
    toast.style.cssText = `padding:10px 16px;border-radius:10px;font-size:13.5px;font-weight:600;box-shadow:0 8px 24px rgba(15,23,42,.14);color:#fff;background:${isError ? '#e11d48' : '#0f172a'};`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

export function initContributionsPage() {
    document.querySelectorAll('[data-contribution-category]').forEach(slot => {
        slot.replaceChildren(createCategorySymbol({slug: slot.dataset.contributionCategory, name: slot.dataset.categoryName, icon_url: slot.dataset.categoryImage}));
    });
    const sort = document.getElementById('contribution-sort');
    sort?.addEventListener('change', () => sort.form.requestSubmit());

    const list = document.querySelector('[data-contrib-list]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    list?.addEventListener('click', async event => {
        const button = event.target.closest('[data-delete-proposal]');
        if (!button || button.disabled) return;
        const row = button.closest('.cp-contrib-row');
        button.disabled = true;

        try {
            const response = await fetch(button.dataset.deleteProposal, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) throw new Error('Delete failed');
            const payload = await response.json();

            row?.classList.add('is-removing');
            setTimeout(() => {
                row?.remove();
                if (!list.querySelector('.cp-contrib-row')) {
                    list.innerHTML = '<div class="cp-contrib-empty"><svg aria-hidden="true"><use href="#contrib-pin"/></svg><h3>Chưa có đóng góp</h3><p>Địa điểm bạn gửi sẽ xuất hiện tại đây.</p></div>';
                }
            }, 180);

            if (payload.counts) {
                const map = {all: payload.counts.total, pending: payload.counts.pending, approved: payload.counts.approved, rejected: payload.counts.rejected};
                Object.entries(map).forEach(([key, count]) => {
                    const badge = document.querySelector(`[data-contrib-tab="${key}"] span`);
                    if (badge && count !== undefined) badge.textContent = String(count);
                });
            }
            showContribToast('Đã xóa đóng góp khỏi danh sách.');
        } catch {
            button.disabled = false;
            showContribToast('Không thể xóa đóng góp. Vui lòng thử lại.', true);
        }
    });
}
