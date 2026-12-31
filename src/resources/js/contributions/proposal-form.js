export function initProposalPage() {
    const form = document.getElementById('proposal-form');
    if (!form) return;

    const input = document.getElementById('images');
    const dropzone = document.getElementById('proposal-dropzone');
    const previews = document.getElementById('image-previews');
    const status = document.getElementById('images-status');
    const fillAddressBtn = document.getElementById('proposal-fill-address');
    const addressInput = document.getElementById('address');
    const latInput = document.getElementById('admin-latitude');
    const lngInput = document.getElementById('admin-longitude');

    let selectedFiles = [];
    let urls = [];

    function syncInputFiles() {
        const dt = new DataTransfer();
        selectedFiles.forEach(file => dt.items.add(file));
        input.files = dt.files;
    }

    function clearUrls() {
        urls.forEach(url => URL.revokeObjectURL(url));
        urls = [];
    }

    function renderPreviews() {
        clearUrls();
        previews.replaceChildren();
        selectedFiles.forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'cp-preview-item';

            const image = document.createElement('img');
            const url = URL.createObjectURL(file);
            urls.push(url);
            image.src = url;
            image.alt = `Ảnh xem trước ${index + 1}`;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'cp-preview-remove';
            removeBtn.setAttribute('aria-label', `Xóa ảnh ${index + 1}`);
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                syncInputFiles();
                renderPreviews();
            });

            item.append(image, removeBtn);
            previews.append(item);
        });

        if (selectedFiles.length > 0 && selectedFiles.length < 3) {
            const addBtn = document.createElement('button');
            addBtn.type = 'button';
            addBtn.className = 'cp-preview-add';
            addBtn.innerHTML = '<span>+</span><span>Thêm ảnh</span>';
            addBtn.addEventListener('click', () => input.click());
            previews.append(addBtn);
        }
    }

    function addFiles(incoming) {
        const merged = [...selectedFiles, ...Array.from(incoming)];
        const validType = file => ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 2 * 1024 * 1024;
        const invalid = merged.length > 3 || merged.some(file => !validType(file));
        status.hidden = !invalid;
        if (invalid) {
            const message = merged.length > 3
                ? 'Chỉ được chọn tối đa 3 ảnh.'
                : 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP dung lượng không quá 2 MB.';
            input.setCustomValidity(message);
            status.textContent = message;
            return;
        }
        input.setCustomValidity('');
        selectedFiles = merged;
        syncInputFiles();
        renderPreviews();
    }

    input.addEventListener('change', () => {
        if (input.files.length) addFiles(input.files);
    });

    dropzone?.addEventListener('dragover', event => {
        event.preventDefault();
        dropzone.classList.add('is-dragover');
    });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
    dropzone?.addEventListener('drop', event => {
        event.preventDefault();
        dropzone.classList.remove('is-dragover');
        if (event.dataTransfer?.files?.length) addFiles(event.dataTransfer.files);
    });

    fillAddressBtn?.addEventListener('click', async () => {
        const lat = latInput?.value;
        const lng = lngInput?.value;
        if (!lat || !lng) {
            document.getElementById('admin-location-status').textContent = 'Hãy chọn vị trí trên bản đồ trước để lấy địa chỉ.';
            document.getElementById('admin-place-map')?.focus();
            return;
        }
        fillAddressBtn.disabled = true;
        const orig = fillAddressBtn.textContent;
        fillAddressBtn.textContent = 'Đang lấy...';
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=vi`);
            if (res.ok) {
                const data = await res.json();
                if (data.display_name && addressInput) {
                    addressInput.value = data.display_name;
                }
            }
        } finally {
            fillAddressBtn.disabled = false;
            fillAddressBtn.textContent = orig;
        }
    });

    window.addEventListener('pagehide', clearUrls);
    form.addEventListener('submit', event => {
        if (!latInput.value || !lngInput.value) {
            event.preventDefault();
            document.getElementById('admin-location-status').textContent = 'Hãy chọn vị trí trên bản đồ trước khi gửi.';
            document.getElementById('admin-place-map').focus();
        }
    });
}
