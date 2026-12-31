import L from 'leaflet';
import {fetchPlaces} from '../api/places.js';
import {requestJson} from '../api/http.js';
import {createRouteNavigation} from './route-navigation.js';
import {createNavigationMarker} from './navigation-markers.js';

export function initDirections(map, openSidebar, searchDestination, getPadding, onViewMap) {
    const get = id => document.getElementById(id);
    const shell = document.querySelector('.cp-map-app');
    const toggle = get('open-results');
    const toggleHome = toggle.parentElement;
    const toggleIcon = toggle.querySelector('svg');
    const closeIcon = document.createElement('span');
    closeIcon.className = 'cp-direction-close-icon';
    closeIcon.innerHTML = '<svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    closeIcon.setAttribute('aria-hidden', 'true');
    closeIcon.hidden = true;
    toggle.append(closeIcon);
    const inputs = {origin: get('direction-origin'), destination: get('direction-destination')};
    const points = {origin: null, destination: null};
    const pins = L.layerGroup().addTo(map);
    const navigation = createRouteNavigation(map, getPadding, onViewMap);
    const pointVersions = {origin: 0, destination: 0};
    const addressControllers = {};
    let active = 'destination';
    let sequence = 0;
    let controller;
    let waitingForLocation = false;
    function update() {
        pins.clearLayers();
        for (const [key, point] of Object.entries(points)) {
            if (!point) continue;
            const label = document.createElement('span');
            label.textContent = `${key === 'origin' ? 'Điểm đi' : 'Điểm đến'}: ${inputs[key].value}`;
            createNavigationMarker(point, key, label.textContent).addTo(pins).bindTooltip(label);
        }
        if (shell.classList.contains('directions-open')) navigation.sync(points);
    }
    function choose(key, coordinates, name) {
        pointVersions[key]++;
        addressControllers[key]?.abort();
        points[key] = coordinates;
        if (key === 'origin') waitingForLocation = false;
        inputs[key].value = name;
        get('direction-results').replaceChildren();
        update();
        if (!points.origin || !points.destination) {
            map.setView(coordinates, 16, {animate: true});
        }
        get('direction-status').textContent = key === 'origin' ? 'Đã chọn điểm đi. Tiếp tục chọn điểm đến.' : 'Đã chọn điểm đến.';
        active = 'destination';
        if (key === 'destination' && !points.origin && inputs.origin.value.trim() === 'Vị trí của bạn' && !waitingForLocation) locateOrigin();
    }
    async function chooseMapPoint(key, coordinates, currentLocation = false) {
        if (shell.classList.contains('directions-map-only')) show({focus: false});
        choose(key, coordinates, currentLocation ? 'Vị trí của bạn · đang tìm tên đường…' : 'Đang tìm tên đường…');
        const version = pointVersions[key];
        const controller = new AbortController();
        addressControllers[key] = controller;
        try {
            const params = new URLSearchParams({lat: coordinates[0], lng: coordinates[1]});
            const result = await requestJson('/api/map/address?' + params, {signal: controller.signal, timeout: 28000});
            if (version !== pointVersions[key]) return;
            if (typeof result?.data?.label !== 'string' || !result.data.label.trim()) throw new Error('Địa chỉ chưa hợp lệ');
            inputs[key].value = (currentLocation ? 'Vị trí của bạn · ' : '') + result.data.label;
            update();
        } catch (error) {
            if (version !== pointVersions[key] || error.name === 'AbortError') return;
            inputs[key].value = currentLocation ? 'Vị trí của bạn' : 'Vị trí đã chọn (chưa có tên đường)';
            update();
        }
    }
    function hide() {
        sequence++;
        controller?.abort();
        waitingForLocation = false;
        shell.classList.remove('directions-open', 'directions-map-only');
        get('directions-panel').hidden = true;
        navigation.pause();
        if (!navigation.hasRoute()) pins.clearLayers();
        get('open-results').setAttribute('aria-pressed', 'false');
        toggle.setAttribute('aria-label', 'Chỉ đường');
        toggleIcon.removeAttribute('hidden');
        closeIcon.hidden = true;
        toggleHome.append(toggle);
    }
    function show({focus = true} = {}) {
        shell.classList.remove('directions-map-only');
        openSidebar();
        get('toggle-directions-panel').setAttribute('aria-label', 'Tạm thu bảng chỉ đường');
        get('toggle-directions-panel').setAttribute('aria-expanded', 'true');
        const personalPanel = get('personal-panel');
        if (personalPanel) personalPanel.hidden = true;
        shell.classList.add('directions-open');
        get('directions-panel').hidden = false;
        const label = document.createElement('span');
        label.className = 'visually-hidden';
        label.textContent = 'Chỉ đường';
        get('sidebar-title').replaceChildren(label);
        get('open-results').setAttribute('aria-pressed', 'true');
        toggle.setAttribute('aria-label', 'Xóa bộ lọc và đóng bảng chỉ đường');
        toggleIcon.setAttribute('hidden', '');
        closeIcon.hidden = false;
        const cardHeader = get('directions-card-header');
        if (cardHeader && matchMedia('(max-width: 760px)').matches) {
            cardHeader.append(toggle);
        } else {
            get('directions-form').append(toggle);
        }
        update();
        if (focus) inputs.destination.focus();
    }
    function viewMap() {
        if (!matchMedia('(max-width: 760px)').matches) return;
        active = 'destination';
        inputs.destination.blur();
        shell.classList.add('directions-map-only');
        toggleHome.append(toggle);
        toggleIcon.removeAttribute('hidden');
        closeIcon.hidden = true;
        toggle.setAttribute('aria-label', 'Mở bảng chỉ đường');
    }
    inputs.destination.addEventListener('dblclick', viewMap);
    let lastDestinationTap = 0;
    inputs.destination.addEventListener('pointerup', event => {
        if (event.pointerType !== 'touch') return;
        const now = performance.now();
        if (lastDestinationTap && now - lastDestinationTap < 350) {
            lastDestinationTap = 0;
            viewMap();
        } else lastDestinationTap = now;
    });
    for (const [key, input] of Object.entries(inputs)) {
        input.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.isComposing) return;
            event.preventDefault();
            get('directions-form').requestSubmit();
        });
        input.addEventListener('focus', () => { active = key; });
        input.addEventListener('input', () => {
            pointVersions[key]++;
            addressControllers[key]?.abort();
            if (key === 'origin') waitingForLocation = false;
            sequence++;
            controller?.abort();
            points[key] = null;
            get('direction-results').replaceChildren();
            update();
        });
    }
    get('direction-search').addEventListener('click', () => { active = 'destination'; });
    function reset() {
        sequence++;
        controller?.abort();
        waitingForLocation = false;
        for (const key of ['origin', 'destination']) {
            pointVersions[key]++;
            addressControllers[key]?.abort();
            points[key] = null;
        }
        inputs.origin.value = 'Vị trí của bạn';
        inputs.destination.value = '';
        active = 'destination';
        get('direction-results').replaceChildren();
        get('direction-status').textContent = 'Đã xóa điểm đi, điểm đến và tuyến đường.';
        update();
    }
    get('swap-directions').addEventListener('click', () => {
        for (const key of ['origin', 'destination']) {
            pointVersions[key]++;
            addressControllers[key]?.abort();
        }
        waitingForLocation = false;
        sequence++;
        controller?.abort();
        [inputs.origin.value, inputs.destination.value] = [inputs.destination.value, inputs.origin.value];
        [points.origin, points.destination] = [points.destination, points.origin];
        get('direction-results').replaceChildren();
        get('direction-status').textContent = 'Đã đổi điểm đi và điểm đến.';
        update();
    });
    function locateOrigin() {
        if (!window.isSecureContext || !navigator.geolocation) {
            get('direction-status').textContent = 'Thiết bị chưa hỗ trợ định vị tại trang này. Bạn có thể chọn điểm đi trên bản đồ.';
            return;
        }
        waitingForLocation = true;
        get('direction-status').textContent = 'Đang xác định vị trí của bạn…';
        get('locate-me').click();
    }
    map.on('locationfound', event => {
        if (!waitingForLocation) return;
        waitingForLocation = false;
        chooseMapPoint('origin', [event.latlng.lat, event.latlng.lng], true);
    });
    map.on('locationerror', () => {
        if (!waitingForLocation) return;
        waitingForLocation = false;
        get('direction-status').textContent = 'Chưa lấy được vị trí. Bạn có thể nhập tên hoặc chọn điểm đi trên bản đồ.';
    });
    map.on('click', event => {
        if (event.originalEvent?.startMapWorkArea || map.getContainer().classList.contains('is-selecting-work-area')) return;
        if (!shell.classList.contains('directions-open') || shell.classList.contains('panel-collapsed')) return;
        chooseMapPoint(active, [event.latlng.lat, event.latlng.lng]);
    });
    function setStatus(text) {
        const el = get('direction-status');
        if (!el) return;
        el.textContent = text || '';
        el.hidden = !text;
    }

    async function searchMapAddresses(query, signal) {
        const clean = query.trim();
        if (!clean) return [];
        try {
            const params = new URLSearchParams({q: clean});
            const payload = await requestJson('/api/map/search?' + params, {signal, timeout: 10000});
            return Array.isArray(payload?.data) ? payload.data : [];
        } catch (err) {
            if (err?.name === 'AbortError') throw err;
            return [];
        }
    }

    function appendResultButtons(items, key, renderedKeys) {
        const container = get('direction-results');
        for (const place of items) {
            const dedupe = `${Number(place.latitude).toFixed(4)},${Number(place.longitude).toFixed(4)}`;
            if (renderedKeys.has(dedupe)) continue;
            renderedKeys.add(dedupe);
            const button = document.createElement('button');
            button.type = 'button';
            const title = document.createElement('strong');
            title.textContent = place.name;
            const address = document.createElement('span');
            address.textContent = place.address;
            button.append(title, address);
            button.addEventListener('click', () => {
                setStatus('');
                choose(key, [place.latitude, place.longitude], place.name);
            });
            container.append(button);
        }
    }

    get('directions-form').addEventListener('submit', async event => {
        event.preventDefault();
        const key = active;
        const query = inputs[key].value.trim();
        if (points[key]) {
            if (!points.origin && inputs.origin.value.trim() === 'Vị trí của bạn') locateOrigin();
            else navigation.sync(points, true);
            return;
        }
        if (query === 'Vị trí của bạn' && key === 'origin') { locateOrigin(); return; }
        if (!query || query === 'Vị trí của bạn') { inputs[key].focus(); return; }
        controller?.abort();
        controller = new AbortController();
        const request = ++sequence;
        const renderedKeys = new Set();
        get('direction-results').replaceChildren();
        setStatus('Đang tìm địa điểm…');
        try {
            const [localRes, mapRes] = await Promise.allSettled([
                fetchPlaces({q: query}, {signal: controller.signal}),
                searchMapAddresses(query, controller.signal),
            ]);
            if (request !== sequence) return;
            const mapData = mapRes.status === 'fulfilled' ? (mapRes.value || []) : [];
            const localData = localRes.status === 'fulfilled' ? (localRes.value?.data || []) : [];

            // Ưu tiên hiển thị cả địa chỉ bản đồ (cầu, đường, địa danh) lẫn địa điểm tiện ích
            appendResultButtons(mapData, key, renderedKeys);
            appendResultButtons(localData, key, renderedKeys);

            if (renderedKeys.size > 0) {
                setStatus('');
            } else {
                setStatus('Không tìm thấy địa điểm phù hợp. Bạn có thể chạm trực tiếp lên bản đồ để chọn.');
            }
        } catch (error) {
            if (request === sequence && error.name !== 'AbortError') setStatus('Không tải được địa điểm. Vui lòng thử lại hoặc chọn trên bản đồ.');
        }
    });
    return {show, hide, reset, chooseDestination: place => choose('destination', [place.latitude, place.longitude], place.name)};
}
