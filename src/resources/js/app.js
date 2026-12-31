// Entry point Vite. Mỗi trang chỉ tải các mô-đun phục vụ chức năng của trang đó.
import 'bootstrap';

const page = document.body.dataset.page || '';
const pageLoaders = {
    auth: () => import('./auth/auth.js').then(module => module.initAuthPage()),
    saved: () => import('./accounts/saved.js').then(module => module.initSavedPage()),
    account: () => import('./accounts/account.js').then(module => module.initAccountPage()),
    contributions: () => import('./contributions/contribution-list.js').then(module => module.initContributionsPage()),
    proposal: () => import('./contributions/proposal-form.js').then(module => module.initProposalPage()),
};

async function initializePage() {
    document.querySelectorAll('.cp-flash').forEach(flash => {
        setTimeout(() => {
            flash.style.transition = 'opacity .3s ease';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 320);
        }, 5000);
    });

    if (document.getElementById('map')) {
        const {initExplorePage} = await import('./map/explore.js');
        initExplorePage();
    }

    if (Object.hasOwn(pageLoaders, page)) {
        await pageLoaders[page]();
    }
    if (page.startsWith('admin')) {
        const {initAdminPage} = await import('./admin/admin.js');
        initAdminPage();
    }
    // Biểu mẫu đóng góp và quản trị dùng chung cách chọn tọa độ.
    if (page === 'proposal' || page.startsWith('admin')) {
        const {initLocationPicker} = await import('./shared/location-picker.js');
        initLocationPicker();
    }
}

initializePage();
