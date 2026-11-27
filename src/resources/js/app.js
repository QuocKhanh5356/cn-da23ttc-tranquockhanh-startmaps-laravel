// Entry point duy nhất của Vite. Khởi tạo mã dành cho đúng trang.
import 'bootstrap';
import { initExplorePage } from './map/explore.js';
import { initAuthPage } from './auth/auth.js';
import { initProposalPage } from './contributions/proposal-form.js';
import { initAdminPage } from './admin/admin.js';
import { initSavedPage } from './accounts/saved.js';
import { initContributionsPage } from './contributions/contribution-list.js';
import { initAccountPage } from './accounts/account.js';

if (document.getElementById('map')) {
    initExplorePage();
}
if (document.body.dataset.page === 'auth') {
    initAuthPage();
}
if (document.body.dataset.page === 'saved') {
    initSavedPage();
}
if (document.body.dataset.page === 'account') {
    initAccountPage();
}
if (document.body.dataset.page === 'contributions') {
    initContributionsPage();
}

if (document.body.dataset.page === 'proposal' || document.body.dataset.page.startsWith('admin')) {
    initAdminPage();
    initProposalPage();
}

