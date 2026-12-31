import {Modal} from 'bootstrap';

export function initAccountPage() {
    const get = id => document.getElementById(id);
    const currentEmail = get('account-current-email');
    const newEmail = get('account-email');
    const saveEmail = get('account-email-save');
    if (currentEmail && newEmail && saveEmail) {
        const toggleEmail = () => {
            const val = newEmail.value.trim().toLowerCase();
            saveEmail.disabled = !val || val === currentEmail.value.trim().toLowerCase() || !newEmail.checkValidity();
        };
        newEmail.addEventListener('input', toggleEmail);
        toggleEmail();
    }

    const curPwd = get('account-current-password');
    const newPwd = get('account-new-password');
    const confPwd = get('account-password-confirmation');
    const savePwd = get('account-password-save');
    if (curPwd && newPwd && confPwd && savePwd) {
        const togglePwd = () => {
            savePwd.disabled = !curPwd.value || newPwd.value.length < 8 || confPwd.value !== newPwd.value;
        };
        [curPwd, newPwd, confPwd].forEach(el => el.addEventListener('input', togglePwd));
        togglePwd();
    }

    const input = get('account-avatar'), editor = get('avatar-editor');
    if (!input || !editor) return;
    document.querySelectorAll('[data-avatar-picker]').forEach(button => {
        button.addEventListener('click', () => input.click());
    });
    input.setAttribute('aria-describedby', 'avatar-feedback');
    const modal = Modal.getOrCreateInstance(editor);
    const canvas = get('avatar-canvas'), context = canvas.getContext('2d');
    const zoom = get('avatar-zoom');
    let picture, url, x = 0, y = 0, drag, saving = false, sequence = 0;
    function draw() {
        if (!picture) return;
        const scale = Math.max(512 / picture.naturalWidth, 512 / picture.naturalHeight) * Number(zoom.value);
        const maxX = Math.max(0, (picture.naturalWidth * scale - 512) / 2), maxY = Math.max(0, (picture.naturalHeight * scale - 512) / 2);
        x = Math.max(-maxX, Math.min(maxX, x)); y = Math.max(-maxY, Math.min(maxY, y));
        context.setTransform(1, 0, 0, 1, 0, 0); context.fillStyle = '#fff'; context.fillRect(0, 0, 512, 512);
        context.translate(256 + x, 256 + y); context.scale(scale, scale);
        context.drawImage(picture, -picture.naturalWidth / 2, -picture.naturalHeight / 2);
        get('avatar-zoom-value').textContent = `${Math.round(Number(zoom.value) * 100)}%`;
    }
    function move(dx, dy) { x += dx; y += dy; draw(); }
    function reset() { zoom.value = 1; x = y = 0; draw(); }
    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file || saving) return;
        const current = ++sequence, feedback = get('avatar-feedback'); feedback.hidden = false;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            feedback.textContent = 'Chọn ảnh JPG, PNG hoặc WebP không quá 2 MB.'; input.value = ''; return;
        }
        const nextUrl = URL.createObjectURL(file), image = new Image(); image.src = nextUrl;
        try {
            await image.decode();
            if (current !== sequence) { URL.revokeObjectURL(nextUrl); return; }
            if (image.naturalWidth < 64 || image.naturalHeight < 64 || image.naturalWidth > 4096 || image.naturalHeight > 4096) throw new Error('Ảnh cần từ 64 đến 4096 pixel mỗi chiều.');
            if (url) URL.revokeObjectURL(url);
            picture = image; url = nextUrl; reset(); feedback.hidden = true; get('avatar-editor-feedback').hidden = true; modal.show();
        } catch (error) {
            URL.revokeObjectURL(nextUrl); feedback.textContent = error.message.includes('pixel') ? error.message : 'Không đọc được ảnh. Vui lòng chọn ảnh khác.';
        }
        input.value = '';
    });
    zoom.addEventListener('input', draw);
    for (const [id, delta] of [['avatar-zoom-out', -0.15], ['avatar-zoom-in', 0.15]]) {
        get(id)?.addEventListener('click', () => {
            zoom.value = String(Math.max(1, Math.min(3, +(Number(zoom.value) + delta).toFixed(2))));
            draw();
        });
    }
    canvas.addEventListener('pointerdown', e => {
        if (saving || (e.pointerType === 'mouse' && e.button !== 0)) return;
        drag = {id: e.pointerId, x: e.clientX, y: e.clientY}; canvas.setPointerCapture(e.pointerId);
    });
    canvas.addEventListener('pointermove', e => {
        if (!drag || drag.id !== e.pointerId || saving) return;
        const ratio = 512 / canvas.getBoundingClientRect().width;
        move((e.clientX - drag.x) * ratio, (e.clientY - drag.y) * ratio); drag.x = e.clientX; drag.y = e.clientY;
    });
    for (const event of ['pointerup', 'pointercancel', 'lostpointercapture']) canvas.addEventListener(event, () => { drag = null; });
    canvas.addEventListener('keydown', e => {
        const steps = {ArrowLeft: [-10, 0], ArrowRight: [10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10]};
        if (steps[e.key] && !saving) { e.preventDefault(); move(...steps[e.key]); }
    });
    editor.addEventListener('hide.bs.modal', e => {
        if (saving) { e.preventDefault(); return; }
        sequence++;
        if (url) URL.revokeObjectURL(url);
        url = picture = drag = null;
    });
    editor.addEventListener('show.bs.modal', () => { get('avatar-save').disabled = true; });
    editor.addEventListener('shown.bs.modal', () => { get('avatar-save').disabled = saving; });
    get('avatar-save').addEventListener('click', async () => {
        if (saving || !picture) return;
        saving = true; get('avatar-controls').disabled = true; get('avatar-save').disabled = true; get('avatar-save').textContent = 'Đang lưu…';
        const feedback = get('avatar-editor-feedback'); feedback.hidden = true;
        try {
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
            if (!blob) throw new Error('Không xuất được ảnh. Vui lòng chọn lại.');
            const form = new FormData(); form.append('avatar', blob, 'avatar.png');
            const response = await fetch(editor.dataset.uploadUrl, {method: 'POST', credentials: 'same-origin', headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, body: form});
            const result = await response.json().catch(() => null);
            if (!response.ok) throw new Error(Object.values(result?.errors ?? {}).flat()[0] || ([401,419].includes(response.status) ? 'Phiên đăng nhập hết hạn. Hãy tải lại trang.' : 'Chưa lưu được ảnh. Vui lòng thử lại.'));
            if (typeof result?.url !== 'string' || !result.url.startsWith('/account/avatar?')) throw new Error('Hãy tải lại trang để kiểm tra kết quả lưu ảnh.');
            document.querySelectorAll('[data-account-avatar], .cp-profile-avatar').forEach(slot => {
                const image = new Image(); image.alt = slot.hasAttribute('data-account-avatar') ? 'Ảnh đại diện của bạn' : ''; image.src = result.url; slot.replaceChildren(image);
            });
            const feedbackEl = get('avatar-feedback');
            if (feedbackEl) { feedbackEl.textContent = ''; feedbackEl.hidden = true; }
            document.querySelectorAll('.cp-avatar-toast').forEach(node => node.remove());
            const toast = document.createElement('div');
            toast.className = 'cp-flash cp-avatar-toast';
            toast.setAttribute('role', 'status');
            toast.textContent = 'Đã lưu ảnh đại diện.';
            document.body.append(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity .3s ease';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 320);
            }, 5000);
            saving = false; modal.hide();
        } catch (error) {
            feedback.textContent = error instanceof TypeError ? 'Mất kết nối. Tải lại trang để kiểm tra ảnh trước khi thử lại.' : error.message; feedback.hidden = false;
        } finally { saving = false; get('avatar-controls').disabled = false; get('avatar-save').disabled = false; get('avatar-save').textContent = 'Lưu ảnh'; }
    });
    window.addEventListener('pagehide', () => { if (url) URL.revokeObjectURL(url); });
}
