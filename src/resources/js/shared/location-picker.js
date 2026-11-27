import L from 'leaflet';

export function initLocationPicker() {
    const mapElement = document.getElementById('admin-place-map');
    if (!mapElement) return;
    const latitude = document.getElementById('admin-latitude');
    const longitude = document.getElementById('admin-longitude');
    const status = document.getElementById('admin-location-status');
    const chooseCenter = document.getElementById('choose-map-center');
    const lat = latitude.value.trim() === '' ? NaN : Number(latitude.value);
    const lng = longitude.value.trim() === '' ? NaN : Number(longitude.value);
    const hasPosition = Number.isFinite(lat) && Math.abs(lat) <= 90 && Number.isFinite(lng) && Math.abs(lng) <= 180;
    const map = L.map(mapElement).setView(hasPosition ? [lat, lng] : [9.934, 106.345], hasPosition ? 15 : 13);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });
    let failures = 0;
    tiles.on('loading', () => { failures = 0; });
    tiles.on('tileerror', () => { failures++; document.getElementById('admin-map-warning').hidden = false; });
    tiles.on('load', () => { if (!failures) document.getElementById('admin-map-warning').hidden = true; });
    tiles.addTo(map);

    let marker;
    const icon = L.divIcon({className: 'cp-admin-map-pin', html: '<span aria-hidden="true">●</span>', iconSize: [32, 40], iconAnchor: [16, 38]});
    function choose(position) {
        const point = L.latLng(position.lat, position.lng).wrap();
        if (!Number.isFinite(point.lat) || Math.abs(point.lat) > 90) return;
        latitude.value = point.lat.toFixed(6);
        longitude.value = point.lng.toFixed(6);
        if (marker) marker.setLatLng(point);
        else {
            marker = L.marker(point, {icon, draggable: true, title: 'Vị trí địa điểm; có thể kéo để điều chỉnh'}).addTo(map);
            marker.on('dragend', () => choose(marker.getLatLng()));
        }
        status.textContent = 'Đã chọn vị trí. Bạn có thể kéo ghim hoặc nhấn vị trí khác để điều chỉnh.';
        status.classList.add('is-selected');
    }
    if (hasPosition) choose({lat, lng});
    else status.textContent = 'Chưa chọn vị trí. Nhấn lên bản đồ hoặc chọn tâm bản đồ để đặt ghim.';
    chooseCenter.hidden = false;
    chooseCenter.addEventListener('click', () => choose(map.getCenter()));
    const proposalLocate = document.getElementById('proposal-locate');
    proposalLocate?.addEventListener('click', () => {
        proposalLocate.disabled = true;
        status.textContent = 'Đang tìm vị trí…';
        map.locate({setView: false, enableHighAccuracy: true, timeout: 15000, maximumAge: 30000});
    });
    if (proposalLocate) {
        map.on('locationfound', event => {
            proposalLocate.disabled = false;
            choose(event.latlng);
            map.setView(event.latlng, 17);
        });
        map.on('locationerror', () => {
            proposalLocate.disabled = false;
            status.textContent = 'Không lấy được vị trí. Bạn có thể chạm bản đồ để đặt ghim.';
        });
    }
    map.on('click', event => choose(event.latlng));
    requestAnimationFrame(() => map.invalidateSize());
}
