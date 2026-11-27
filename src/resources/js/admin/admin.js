import {initLocationPicker} from '../shared/location-picker.js';
import {createCategorySymbol} from '../categories/category-icons.js';
import {initPlaceEditor} from './place-editor.js';
import {initReviewWorkspace} from './contribution-review.js';

export function initAdminPage() {
    initPlaceEditor();
    initReviewWorkspace();
    document.querySelectorAll('[data-service-slug]').forEach(slot => {
        slot.replaceChildren(createCategorySymbol({slug: slot.dataset.serviceSlug, name: slot.dataset.serviceName || slot.dataset.serviceSlug, icon_url: slot.dataset.serviceImage}));
    });
    const adminFrame = document.querySelector('.cp-admin-frame');
    const adminToggle = document.querySelector('.cp-admin-edge-toggle');
    const adminNavigation = document.getElementById('admin-navigation');
    if (adminFrame && adminToggle && adminNavigation) {
        const narrowScreen = window.matchMedia('(max-width: 800px)');
        const setCollapsed = collapsed => {
            adminFrame.classList.toggle('is-menu-collapsed', collapsed);
            adminNavigation.inert = collapsed;
            adminToggle.setAttribute('aria-expanded', String(!collapsed));
            const label = collapsed ? 'Mở menu quản trị' : 'Thu gọn menu quản trị';
            adminToggle.setAttribute('aria-label', label);
            adminToggle.title = label;
            window.dispatchEvent(new Event('resize'));
        };
        adminToggle.addEventListener('click', () => setCollapsed(!adminFrame.classList.contains('is-menu-collapsed')));
        narrowScreen.addEventListener('change', () => { if (narrowScreen.matches) setCollapsed(false); });
        adminFrame.addEventListener('transitionend', event => {
            if (event.propertyName === 'grid-template-columns') window.dispatchEvent(new Event('resize'));
        });
    }

    const placesList = document.getElementById('managed-places');
    document.querySelectorAll('[data-toggle-places]').forEach(button => {
        button.addEventListener('click', () => {
            if (!placesList) return;
            placesList.hidden = !placesList.hidden;
            const serviceDetails = placesList.closest('[data-service-details]');
            if (serviceDetails) serviceDetails.hidden = placesList.hidden;
            const expanded = !placesList.hidden;
            const label = expanded ? 'Thu gọn danh sách địa điểm' : 'Mở danh sách địa điểm';
            document.querySelectorAll('[data-toggle-places]').forEach(toggle => {
                toggle.setAttribute('aria-expanded', String(expanded));
                toggle.setAttribute('aria-label', label);
                toggle.title = label;
            });
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-service-status], [data-place-status]').forEach(form => {
        const isPlace = form.hasAttribute('data-place-status');
        const stateField = isPlace ? 'is_public' : 'is_active';
        const button = form.querySelector('button');
        const feedback = form.querySelector('[data-service-status-feedback]');
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled) return;
            button.disabled = true; button.setAttribute('aria-busy', 'true'); feedback.textContent = '';
            try {
                const response = await fetch(form.action, {method: 'POST', credentials: 'same-origin', headers: {Accept: 'application/json'}, body: new FormData(form)});
                const result = await response.json();
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || 'Không đổi được trạng thái. Vui lòng tải lại trang.');
                const active = result[stateField];
                button.classList.toggle('is-paused', !active);
                button.setAttribute('aria-pressed', String(active));
                button.setAttribute('aria-label', `${active ? 'Tạm dừng' : 'Kích hoạt'} ${isPlace ? `địa điểm ${form.dataset.placeName}` : `dịch vụ ${form.dataset.serviceName}`}`);
                button.querySelector('[data-status-label]').textContent = active ? 'Hoạt động' : 'Tạm dừng';
                form.querySelector(`[name="${stateField}"]`).value = active ? '0' : '1';
                form.closest('tr').querySelectorAll('[name="revision"]').forEach(input => { input.value = result.revision; });
            } catch (error) {
                feedback.textContent = error instanceof SyntaxError ? 'Phiên làm việc đã thay đổi. Vui lòng tải lại trang.' : error.message;
            } finally { button.disabled = false; button.removeAttribute('aria-busy'); }
        });
    });

    initLocationPicker();
}
