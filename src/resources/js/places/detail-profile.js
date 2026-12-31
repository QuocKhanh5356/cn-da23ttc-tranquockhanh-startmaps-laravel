import {createCategorySymbol} from '../categories/category-icons.js';
import {renderDetailRating} from './verified-details.js';
import {initUserReviews} from './place-reviews.js';

export function initDetailProfile() {
    const userReviews = initUserReviews();
    const get = id => document.getElementById(id);
    let current = null;
    const paths = {
        'detail-directions': '<path d="M12 2.5 21.5 12 12 21.5 2.5 12 12 2.5Z"/><path d="M9 15.5v-3.5a2 2 0 0 1 2-2h4.5m-2.5-2.5 2.5 2.5-2.5 2.5"/>',
        'save': '<path d="M12 20.5s-7.5-4.7-7.5-10.2A4.5 4.5 0 0 1 12 7.2a4.5 4.5 0 0 1 7.5 3.1c0 5.5-7.5 10.2-7.5 10.2Z"/>',
        'detail-share': '<path d="M4 13v6a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6"/><path d="m16 6-4-4-4 4"/><path d="M12 2v13"/>',
    };
    document.querySelectorAll('.cp-detail-action').forEach(button => {
        const slot = button.querySelector('span');
        slot.innerHTML = '<svg viewBox="0 0 24 24">'+paths[button.id || 'save']+'</svg>';
    });
    const tabs = [...document.querySelectorAll('[data-detail-section]')];
    function selectTab(tab) {
        tabs.forEach(other => {
            const selected = other === tab;
            other.setAttribute('aria-pressed', String(selected));
            other.setAttribute('aria-selected', String(selected));
            other.tabIndex = selected ? 0 : -1;
            get(other.dataset.detailSection).hidden = !selected;
        });
    }
    tabs.forEach((tab,index) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            selectTab(tabs[next]); tabs[next].focus();
        });
    });
    get('detail-share').addEventListener('click', async () => {
        if (!current) return;
        const url = new URL('/', location.origin); url.searchParams.set('place', current.id);
        const status = get('detail-action-status');
        if (navigator.share) {
            try {
                await navigator.share({title: current.name, text: current.address || current.name, url: url.href});
                return;
            } catch (error) {
                if (error?.name === 'AbortError') return;
            }
        }
        try {
            await navigator.clipboard.writeText(url.href);
            status.textContent = 'Đã sao chép liên kết địa điểm.';
        } catch { status.textContent = 'Liên kết địa điểm: '+url.href; }
        status.hidden = false;
        setTimeout(() => { status.hidden = true; }, 4000);
    });
    let copyStatusTimer = null;
    function showActionStatus(message) {
        const status = get('detail-action-status');
        if (!status) return;
        status.textContent = message;
        status.hidden = false;
        clearTimeout(copyStatusTimer);
        copyStatusTimer = setTimeout(() => { status.hidden = true; }, 3500);
    }
    async function copyInfo(button, value, label) {
        if (!value) return;
        try {
            await navigator.clipboard.writeText(value);
            button.classList.add('is-copied');
            showActionStatus('Đã sao chép '+label+'.');
            setTimeout(() => button.classList.remove('is-copied'), 1600);
        } catch {
            showActionStatus('Không thể sao chép tự động: '+value);
        }
    }
    get('detail-copy-address')?.addEventListener('click', event => {
        copyInfo(event.currentTarget, get('detail-address')?.textContent?.trim(), 'địa chỉ');
    });
    get('detail-copy-phone')?.addEventListener('click', event => {
        copyInfo(event.currentTarget, get('detail-phone')?.textContent?.trim(), 'số điện thoại');
    });
    function reset() {
        userReviews.reset();
        current = null;
        get('detail-cover').replaceChildren();
        get('detail-cover').append(Object.assign(document.createElement('span'), {className: 'cp-detail-cover-empty', textContent: 'Đang tải ảnh địa điểm…'}));
        get('detail-phone').hidden = true; get('detail-phone').removeAttribute('href'); get('detail-phone').textContent = '';
        get('detail-phone-empty').hidden = false;
        const copyPhone = get('detail-copy-phone');
        if (copyPhone) { copyPhone.hidden = true; copyPhone.classList.remove('is-copied'); }
        get('detail-copy-address')?.classList.remove('is-copied');
        get('detail-directions').disabled = true; get('detail-share').disabled = true;
        get('detail-photo-count').textContent = '0 ảnh'; get('detail-photos-empty').hidden = false;
        get('detail-action-status').hidden = true;
        selectTab(tabs[0]);
        renderDetailRating({name:'',address:''});
    }
    function render(place) {
        current = place;
        renderDetailRating(place);
        userReviews.show(place);
        get('detail-directions').disabled = false; get('detail-share').disabled = false;
        const cover = get('detail-cover'); cover.replaceChildren();
        const fallback = document.createElement('span'); fallback.className = 'cp-detail-cover-empty';
        fallback.append(createCategorySymbol(place.category), Object.assign(document.createElement('span'), {textContent:'Chưa có ảnh địa điểm'}));
        cover.append(fallback);
        if (place.images.length) {
            const link = document.createElement('a'); link.href = place.images[0].url; link.target = '_blank'; link.rel = 'noopener';
            const image = document.createElement('img'); image.src = link.href; image.alt = place.name;
            image.addEventListener('error', () => link.remove(), {once:true});
            link.append(image); cover.append(link);
        }
        get('detail-photo-count').textContent = place.images.length+' ảnh';
        get('detail-photos-empty').hidden = place.images.length > 0;
        const phone = place.verified_details?.phone ?? place.description?.match(/(?:Điện thoại theo danh bạ|Điện thoại|Số điện thoại)\s*:\s*(\+?[\d ()-]{8,24})/i)?.[1]?.trim();
        const copyPhone = get('detail-copy-phone');
        if (phone && phone.replace(/\D/g,'').length >= 8) {
            get('detail-phone').textContent = phone; get('detail-phone').href = 'tel:'+phone.replace(/[^\d+]/g,'');
            get('detail-phone').hidden = false; get('detail-phone-empty').hidden = true;
            if (copyPhone) copyPhone.hidden = false;
        }
    }
    return {reset, render};
}
