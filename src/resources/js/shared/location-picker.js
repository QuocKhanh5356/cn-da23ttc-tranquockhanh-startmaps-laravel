import L from 'leaflet';
import {requestJson} from '../api/http.js';

function initMapAddressLookup() {
    const address = document.querySelector('[data-map-address-url]');
    if (!address) return;

    const feedback = document.getElementById('admin-address-status');
    let timer;
    let lookup;

    function cancelLookup() {
        clearTimeout(timer);
        lookup?.abort();
    }

    address.addEventListener('input', () => {
        cancelLookup();
        feedback.textContent = '';
    });

    return (latitude, longitude) => {
        cancelLookup();
        lookup = new AbortController();
        const {signal} = lookup;
        address.value = '';
        feedback.textContent = 'Đang tìm địa chỉ theo vị trí ghim…';

        timer = setTimeout(async () => {
            const params = new URLSearchParams({lat: latitude, lng: longitude});
            const missingAddress = 'Chưa tìm được tên đường ở vị trí này. Bạn có thể nhập địa chỉ.';
            try {
                const {data} = await requestJson(`${address.dataset.mapAddressUrl}?${params}`, {signal, timeout: 28000});
                if (signal.aborted) return;
                if (typeof data?.label === 'string' && data.label.trim()) {
                    address.value = data.label.trim();
                    feedback.textContent = '';
                } else {
                    feedback.textContent = missingAddress;
                }
            } catch (error) {
                if (signal.aborted) return;
                feedback.textContent = error.status === 404 ? missingAddress : 'Không tra được địa chỉ lúc này. Bạn có thể nhập địa chỉ.';
            }
        }, 350);
    };
}

export function initLocationPicker() {
    const mapElement = document.getElementById('admin-place-map');
    if (!mapElement) return;
    const latitude = document.getElementById('admin-latitude');
    const longitude = document.getElementById('admin-longitude');
    const status = document.getElementById('admin-location-status');
    const chooseCenter = document.getElementById('choose-map-center');
    const fillAddress = initMapAddressLookup();
    const lat = latitude.value.trim() === '' ? NaN : Number(latitude.value);
    const lng = longitude.value.trim() === '' ? NaN : Number(longitude.value);
    const hasPosition = Number.isFinite(lat) && Math.abs(lat) <= 90 && Number.isFinite(lng) && Math.abs(lng) <= 180;
    const map = L.map(mapElement, {zoomControl: !mapElement.hasAttribute('data-hide-zoom-control')})
        .setView(hasPosition ? [lat, lng] : [9.934, 106.345], hasPosition ? 15 : 13);
    const tiles = L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
        subdomains: 'abc',
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });
    let failures = 0;
    tiles.on('loading', () => { failures = 0; });
    tiles.on('tileerror', () => { failures++; document.getElementById('admin-map-warning').hidden = false; });
    tiles.on('load', () => { if (!failures) document.getElementById('admin-map-warning').hidden = true; });
    tiles.addTo(map);

    let marker;
    const icon = L.divIcon({
        className: 'cp-admin-map-pin',
        html: `<svg viewBox="0 0 32 40" aria-hidden="true" focusable="false">
            <path d="M16 38C13.7 34.8 3 23.7 3 15a13 13 0 1 1 26 0c0 8.7-10.7 19.8-13 23Z" fill="#ea4335" stroke="white" stroke-width="2" stroke-linejoin="round"/>
            <circle cx="16" cy="15" r="4.5" fill="#a82018"/>
        </svg>`,
        iconSize: [32, 40],
        iconAnchor: [16, 38],
    });
    function choose(position, {updateAddress = true} = {}) {
        const point = L.latLng(position.lat, position.lng).wrap();
        if (!Number.isFinite(point.lat) || Math.abs(point.lat) > 90) return;
        latitude.value = point.lat.toFixed(6);
        longitude.value = point.lng.toFixed(6);
        latitude.dispatchEvent(new Event('change', {bubbles: true}));
        longitude.dispatchEvent(new Event('change', {bubbles: true}));
        if (marker) marker.setLatLng(point);
        else {
            marker = L.marker(point, {icon, draggable: true, title: 'Vị trí địa điểm; có thể kéo để điều chỉnh'}).addTo(map);
            marker.on('dragend', () => choose(marker.getLatLng()));
        }
        status.textContent = '';
        status.classList.add('is-selected');
        if (updateAddress) fillAddress?.(latitude.value, longitude.value);
    }
    if (hasPosition) choose({lat, lng}, {updateAddress: false});
    else status.textContent = chooseCenter
        ? 'Chưa chọn vị trí. Nhấn lên bản đồ hoặc chọn tâm bản đồ để đặt ghim.'
        : 'Chưa chọn vị trí. Nhấn lên bản đồ để đặt ghim.';
    if (chooseCenter) {
        chooseCenter.hidden = false;
        chooseCenter.addEventListener('click', () => choose(map.getCenter()));
    } else {
        mapElement.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.target !== mapElement) return;
            event.preventDefault();
            choose(map.getCenter());
        });
    }
    const proposalLocate = document.getElementById('proposal-locate');
    let proposalLocateFallback = false;
    proposalLocate?.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) {
            status.textContent = 'Trình duyệt chặn định vị khi dùng HTTP. Hãy mở trang bằng HTTPS hoặc chạm bản đồ để đặt ghim.';
            return;
        }
        proposalLocateFallback = false;
        proposalLocate.disabled = true;
        status.textContent = 'Đang tìm vị trí…';
        map.locate({setView: false, enableHighAccuracy: true, timeout: 5000, maximumAge: 60000});
    });
    if (proposalLocate) {
        map.on('locationfound', event => {
            proposalLocateFallback = false;
            proposalLocate.disabled = false;
            choose(event.latlng);
            map.setView(event.latlng, 17);
        });
        map.on('locationerror', event => {
            if (event.code !== 1 && !proposalLocateFallback) {
                proposalLocateFallback = true;
                status.textContent = 'Đang định vị nhanh qua mạng…';
                map.locate({setView: false, enableHighAccuracy: false, timeout: 8000, maximumAge: 300000});
                return;
            }
            proposalLocateFallback = false;
            proposalLocate.disabled = false;
            status.textContent = 'Không lấy được vị trí. Bạn có thể chạm bản đồ để đặt ghim.';
        });
    }
    map.on('click', event => choose(event.latlng));
    requestAnimationFrame(() => map.invalidateSize());
}
