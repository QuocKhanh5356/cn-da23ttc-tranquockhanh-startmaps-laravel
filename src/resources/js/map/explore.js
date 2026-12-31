import L from 'leaflet';
import {fetchCategories} from '../api/categories.js';
import {fetchPlace, fetchPlaces} from '../api/places.js';
import {requestJson} from '../api/http.js';
import {createCategorySymbol, getCategoryTheme} from '../categories/category-icons.js';
import areaOutline from '../data/tra-vinh-area-outline.json';
import {initDirections} from './directions.js';
import {addMapRotationControl} from './map-rotation.js';
import {addWorkAreaControl} from './work-area.js';
import {createNavigationMarker} from './navigation-markers.js';
import {initServiceMenu} from '../categories/service-menu.js';
import {initCommunityPanels} from './community-panels.js';
import {initDetailProfile} from '../places/detail-profile.js';
import {renderCompactPlaceRating} from '../places/verified-details.js';

export function initExplorePage() {
    const get = id => document.getElementById(id);
    if (!get('map')) return;
    const form = get('place-search-form');
    const select = get('place-category');
    const list = get('place-list');
    const detailElement = get('place-modal');
    const detailProfile = initDetailProfile();
    const shell = document.querySelector('.cp-map-app');
    const sidebar = get('map-sidebar');
    const community = initCommunityPanels({onPlace: id => showDetails(id), onLocate: data => {
        focusPoint([Number(data.lat), Number(data.lng)]);
    }});
    const personalPanel = get('personal-panel');
    const personalTitle = get('sidebar-title').textContent.trim();
    const services = initServiceMenu();
    let returnToPersonal = Boolean(personalPanel);
    let directions;
    let detailFromServices = false;
    let detailFromCommunity = false;
    let requestedDetailId = null;
    function openSidebar() {
        shell.classList.remove('directions-tucked');
        shell.classList.remove('panel-collapsed');
        sidebar.inert = false;
        get('open-results').setAttribute('aria-expanded', 'true');
    }
    function closeSidebar(restoreFocus = true) {
        shell.classList.add('panel-collapsed');
        sidebar.inert = true;
        get('open-results').setAttribute('aria-expanded', 'false');
        if (restoreFocus && !matchMedia('(max-width: 760px)').matches) get('place-query').focus();
    }
    function showListPanel(openExplore = true) {
        directions?.hide();
        const activeSection = returnToPersonal ? document.body.dataset.page : 'home';
        if (!shell.classList.contains('services-open') && !shell.classList.contains('community-open')) {
            document.querySelectorAll('[data-map-nav]').forEach(link => {
                const active = link.dataset.mapNav === activeSection;
                link.classList.toggle('is-active', active);
                if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
            });
        }
        detailElement.hidden = true;
        if (personalPanel) personalPanel.hidden = !returnToPersonal;
        get('sidebar-title').textContent = returnToPersonal ? personalTitle : 'Khám phá Trà Vinh';
        if (!returnToPersonal && openExplore) directions?.show({focus: false});
    }
    const modal = {
        show() {
            if (!detailFromServices) services.close(false);
            if (!detailFromCommunity) community.close();
            directions?.hide();
            openSidebar();
            sidebar.style.top = '';
            sidebar.style.bottom = '';
            sidebar.style.height = '';
            sidebar.style.borderRadius = '';
            sidebar.classList.remove('is-top-cover');
            shell.classList.remove('detail-sheet-peek');
            get('collapse-detail-sheet')?.setAttribute('aria-expanded', 'true');
            const wasBesideList = shell.classList.contains('community-detail-open');
            const useModernDetailSheet = detailFromCommunity || detailFromServices || matchMedia('(max-width: 760px)').matches;
            shell.classList.toggle('community-detail-open', useModernDetailSheet);
            if (personalPanel) personalPanel.hidden = true;
            detailElement.hidden = false;
            get('sidebar-title').textContent = 'Thông tin địa điểm';
            sidebar.scrollTop = 0;
            if (useModernDetailSheet) {
                get('close-sidebar').innerHTML = '<svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
                get('close-sidebar').setAttribute('aria-label', 'Đóng chi tiết địa điểm');
                get('close-sidebar').focus();
                if (!wasBesideList && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    sidebar.animate([{transform: 'translateX(-40px)', opacity: 0}, {transform: 'translateX(0)', opacity: 1}],
                        {duration: 260, easing: 'cubic-bezier(.2,.8,.2,1)'});
                }
            } else detailElement.querySelector('[data-close-detail]').focus();
        },
        hide(openExplore = true) {
            requestedDetailId = null;
            sidebar.style.top = '';
            sidebar.style.bottom = '';
            sidebar.style.height = '';
            sidebar.style.borderRadius = '';
            sidebar.classList.remove('is-top-cover');
            shell.classList.remove('detail-sheet-peek');
            get('collapse-detail-sheet')?.setAttribute('aria-expanded', 'true');
            if (shell.classList.contains('community-pair-tucked')) shell.classList.remove('drawer-tucked');
            shell.classList.remove('community-pair-tucked');
            shell.classList.remove('community-detail-open');
            get('close-sidebar').innerHTML = '<svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>';
            get('close-sidebar').setAttribute('aria-label', 'Thu gọn bảng thông tin');
            detailSequence++;
            detailController?.abort();
            detailId = null;
            selectedId = null;
            list.querySelectorAll('.cp-place-card.is-selected').forEach(card => card.classList.remove('is-selected'));
            showListPanel(openExplore);
        },
    };
    function closeDetail() {
        if (detailFromCommunity) {
            modal.hide(false);
            closeSidebar(false);
            community.open(undefined, false);
        } else if (detailFromServices) {
            modal.hide(false);
            closeSidebar(false);
            services.open(false);
        } else if (matchMedia('(max-width: 760px)').matches && !personalPanel) {
            modal.hide(false);
            closeSidebar(false);
        } else modal.hide();
    }
    // Chừa chỗ cho bảng đang mở để ghim hoặc tuyến đường nằm trong phần bản đồ nhìn thấy.
    function mapPadding() {
        const onPhone = matchMedia('(max-width: 760px)').matches;
        const serviceVisible = !get('services-panel').hidden || community.visible();
        const opened = serviceVisible || !shell.classList.contains('panel-collapsed');
        const panel = shell.classList.contains('community-detail-open') ? sidebar : community.visible() ? get('community-panel') : serviceVisible ? get('services-panel') : sidebar;
        const topPadding = onPhone && shell.classList.contains('directions-open') && !shell.classList.contains('directions-map-only')
            ? sidebar.offsetTop + sidebar.offsetHeight + 16 : onPhone ? (!get('services-panel').hidden ? 30 : 135) : 100;
        const bottomPadding = onPhone && ((!get('services-panel').hidden && !shell.classList.contains('services-sheet-expanded')) || shell.classList.contains('community-detail-open'))
            ? Math.round(get('map').clientHeight * 0.58) + 16
            : onPhone && opened && !serviceVisible && !shell.classList.contains('directions-open') ? sidebar.offsetHeight + 25 : 85;
        return {paddingTopLeft: [!onPhone && opened ? Math.min(panel.offsetLeft + panel.offsetWidth + 29, get('map').clientWidth - 120) : 35, topPadding],
            paddingBottomRight: [65, bottomPadding]};
    }
    function focusPoint(latlng, zoom = 16) {
        map.fitBounds(L.latLngBounds(latlng, latlng), {...mapPadding(), maxZoom: zoom, animate: false});
    }
    const phoneMap = matchMedia('(max-width: 760px)').matches;
    const map = L.map(get('map'), {
        zoomControl: false,
        zoomSnap: phoneMap ? 0.5 : 0.25,
        zoomDelta: 1,
        wheelPxPerZoomLevel: 90,
        minZoom: 11,
        maxZoom: 19,
        rotate: true,
        bearing: 0,
        zoomAnimation: true,
        fadeAnimation: true,
        markerZoomAnimation: true,
        rotateControl: false,
        touchRotate: true,
        touchPitch: false,
        pitchDrag: false,
    }).setView([9.934, 106.345], 14);
    directions = initDirections(map, openSidebar, query => {
        get('place-query').value = query;
        select.value = '';
        search();
    }, mapPadding, () => { directions.hide(); closeSidebar(); });
    addMapRotationControl(map);
    const workArea = document.body.dataset.canManage === 'true' ? addWorkAreaControl(map) : null;
    // Keep all buttons in Leaflet's layout so attribution and zoom cannot overlap them.
    const actions = new L.Control({position: 'bottomright'});
    actions.onAdd = () => {
        const container = L.DomUtil.create('div', 'leaflet-bar cp-map-actions');
        container.append(get('locate-me'));
        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);
        return container;
    };
    actions.addTo(map);
    const locationLayer = L.layerGroup().addTo(map);
    const locateButton = get('locate-me');
    const locationStatus = get('location-status');
    let locationStatusTimer;
    function locationMessage(message, autoHideMs = 6000) {
        clearTimeout(locationStatusTimer);
        locationStatus.textContent = message;
        locationStatus.hidden = false;
        locateButton.disabled = false;
        locateButton.removeAttribute('aria-busy');
        if (autoHideMs > 0) {
            locationStatusTimer = setTimeout(() => { locationStatus.hidden = true; }, autoHideMs);
        }
    }
    locationStatus.addEventListener('click', () => {
        clearTimeout(locationStatusTimer);
        locationStatus.hidden = true;
    });
    let activeWatchIds = [];
    let activeWatchTimer = null;
    let isTrackingLocation = false;
    let followUserLocation = false;
    let lastUserPosition = null;
    let userLocationMarker = null;
    let userLocationCircle = null;

    function syncLocateButtonUI() {
        locateButton.classList.toggle('is-tracking', isTrackingLocation && followUserLocation);
        locateButton.classList.toggle('is-tracking-free', isTrackingLocation && !followUserLocation);
        locateButton.setAttribute('aria-pressed', String(isTrackingLocation));
        locateButton.title = isTrackingLocation
            ? (followUserLocation ? 'Đang theo dõi thời gian thực (bấm để tắt)' : 'Quay về vị trí của bạn')
            : 'Vị trí của tôi (bật theo dõi thời gian thực)';
    }

    function stopLocationWatch(resetState = true) {
        if (navigator.geolocation) {
            activeWatchIds.forEach(id => navigator.geolocation.clearWatch(id));
        }
        activeWatchIds = [];
        clearTimeout(activeWatchTimer);
        activeWatchTimer = null;
        if (resetState) {
            isTrackingLocation = false;
            followUserLocation = false;
            locateButton.disabled = false;
            locateButton.removeAttribute('aria-busy');
            syncLocateButtonUI();
        }
    }

    map.on('dragstart', () => {
        if (isTrackingLocation && followUserLocation) {
            followUserLocation = false;
            syncLocateButtonUI();
        }
    });

    window.addEventListener('pagehide', () => stopLocationWatch(true));

    map.on('locationfound', event => {
        const accuracy = Math.max(0, event.accuracy || 30);
        const firstFix = !userLocationMarker;
        lastUserPosition = {latlng: event.latlng, accuracy};
        const message = 'Vị trí của bạn';

        if (!userLocationCircle) {
            userLocationCircle = L.circle(event.latlng, {
                radius: Math.max(accuracy, 10),
                color: '#2879df',
                weight: 1,
                fillColor: '#4285f4',
                fillOpacity: 0.12,
                interactive: false,
            }).addTo(locationLayer);
        } else {
            userLocationCircle.setLatLng(event.latlng);
            userLocationCircle.setRadius(Math.max(accuracy, 10));
        }

        if (!userLocationMarker) {
            const label = document.createElement('span');
            label.textContent = message;
            userLocationMarker = createNavigationMarker(event.latlng, 'origin', message, true)
                .addTo(locationLayer)
                .bindPopup(label);
        } else {
            userLocationMarker.setLatLng(event.latlng);
        }

        if (followUserLocation) {
            if (firstFix) {
                map.fitBounds(userLocationCircle.getBounds(), {...mapPadding(), maxZoom: 16, animate: false});
            } else {
                map.panTo(event.latlng, {animate: true, duration: 0.45});
            }
        }

        locateButton.disabled = false;
        locateButton.removeAttribute('aria-busy');
        locationStatus.hidden = true;
        syncLocateButtonUI();
    });

    map.on('locationerror', event => {
        stopLocationWatch(true);
        const detail = event.message ? ` (${event.code}: ${event.message})` : '';
        locationMessage(event.code === 1
            ? 'Trình duyệt đang chặn quyền Vị trí cho startmaps.free.je. Hãy bấm biểu tượng ổ khóa trên thanh địa chỉ → Cho phép Vị trí.'
            : event.code === 3 ? `Chưa bắt được tín hiệu GPS trong nhà. Hãy bật Wi-Fi (không cần kết nối mạng) hoặc ra chỗ thoáng rồi thử lại.${detail}`
                : `Chưa xác định được vị trí. Hãy bật Dịch vụ vị trí trên điện thoại rồi thử lại.${detail}`, 9000);
    });

    locateButton.addEventListener('click', event => {
        if (!window.isSecureContext || !navigator.geolocation) {
            locationMessage('Trình duyệt không hỗ trợ định vị trên kết nối này. Hãy mở https://startmaps.free.je bằng Chrome hoặc Safari.', 9000);
            return;
        }

        // Nếu đang theo dõi thời gian thực:
        if (isTrackingLocation) {
            if (!followUserLocation || !event.isTrusted) {
                // Đã kéo bản đồ đi chỗ khác -> đưa bản đồ quay lại theo dõi người dùng
                followUserLocation = true;
                syncLocateButtonUI();
                if (lastUserPosition) {
                    map.fire('locationfound', lastUserPosition);
                }
                return;
            }
            // Người dùng bấm lại khi đang ở tâm -> tắt theo dõi để tiết kiệm pin
            stopLocationWatch(true);
            locationMessage('Đã tắt theo dõi vị trí thời gian thực.', 2500);
            return;
        }

        stopLocationWatch(false);
        isTrackingLocation = true;
        followUserLocation = true;
        userLocationMarker = null;
        userLocationCircle = null;
        locationLayer.clearLayers();
        syncLocateButtonUI();
        locateButton.setAttribute('aria-busy', 'true');
        clearTimeout(locationStatusTimer);
        locationStatus.textContent = 'Đang bật theo dõi vị trí thời gian thực…';
        locationStatus.hidden = false;

        let gotAnyFix = false;
        const emitLocation = pos => {
            const acc = pos.coords.accuracy || 30;
            gotAnyFix = true;
            clearTimeout(activeWatchTimer);
            activeWatchTimer = null;
            map.fire('locationfound', {
                latlng: L.latLng(pos.coords.latitude, pos.coords.longitude),
                accuracy: acc,
            });
        };

        const handleWatchError = err => {
            if (err.code === 1) {
                map.fire('locationerror', {code: err.code, message: err.message});
            }
        };

        // 1) Lấy nhanh vị trí ban đầu qua trạm phát sóng / Wi-Fi
        navigator.geolocation.getCurrentPosition(
            pos => { if (!gotAnyFix) emitLocation(pos); },
            () => {},
            {enableHighAccuracy: false, timeout: 10000, maximumAge: 60000}
        );

        // 2) Theo dõi liên tục theo thời gian thực bằng GPS chính xác cao
        activeWatchIds.push(navigator.geolocation.watchPosition(
            emitLocation,
            handleWatchError,
            {enableHighAccuracy: true, timeout: 30000, maximumAge: 5000}
        ));

        activeWatchTimer = setTimeout(() => {
            if (!gotAnyFix) {
                map.fire('locationerror', {code: 3, message: 'Timeout expired'});
            }
        }, 35000);
    });
    const sharedTileOptions = {
        maxZoom: 19,
        maxNativeZoom: 19,
        updateWhenZooming: false,
        updateWhenIdle: false,
        keepBuffer: 6,
    };
    const tileProviders = [
        {
            url: 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
            options: {
                ...sharedTileOptions,
                subdomains: 'abc',
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            },
        },
        {
            url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            options: {
                ...sharedTileOptions,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            },
        },
        {
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
            options: {
                ...sharedTileOptions,
                attribution: 'Tiles &copy; Esri',
            },
        },
    ];
    let tileProviderIndex = 0;
    let tileFailures = 0;
    let tileSuccesses = 0;
    let tileRetryCount = 0;
    let tileRetryTimer;
    let tileStallTimer;
    let tiles;

    function attachTileProvider(index) {
        clearTimeout(tileRetryTimer);
        clearTimeout(tileStallTimer);
        if (tiles) map.removeLayer(tiles);
        tileProviderIndex = index;
        tileFailures = 0;
        tileSuccesses = 0;
        const provider = tileProviders[index];
        tiles = L.tileLayer(provider.url, provider.options);
        tiles.on('loading', () => { tileFailures = 0; });
        tiles.on('tileload', () => {
            tileSuccesses++;
            clearTimeout(tileStallTimer);
            get('map-warning').hidden = true;
        });
        tiles.on('tileerror', () => {
            tileFailures++;
            if (tileSuccesses === 0 && tileFailures >= 3 && tileProviderIndex + 1 < tileProviders.length) {
                attachTileProvider(tileProviderIndex + 1);
                return;
            }
            if (tileSuccesses === 0) get('map-warning').hidden = false;
        });
        tiles.on('load', () => {
            get('retry-map').disabled = false;
            clearTimeout(tileRetryTimer);
            if (!tileFailures) {
                tileRetryCount = 0;
                get('map-warning').hidden = true;
            } else if (tileSuccesses === 0 && tileProviderIndex + 1 < tileProviders.length) {
                attachTileProvider(tileProviderIndex + 1);
            } else if (tileRetryCount < 2) {
                tileRetryCount++;
                tileRetryTimer = setTimeout(() => {
                    if (document.visibilityState === 'visible' && navigator.onLine) tiles.redraw();
                }, tileRetryCount * 1500);
            }
        });
        tiles.addTo(map);
        tileStallTimer = setTimeout(() => {
            if (tileSuccesses === 0 && navigator.onLine && tileProviderIndex + 1 < tileProviders.length) {
                attachTileProvider(tileProviderIndex + 1);
            }
        }, 3500);
    }
    attachTileProvider(0);
    const RED_PIN_HTML = '<svg class="cp-red-pin-svg" viewBox="0 0 36 44" aria-hidden="true"><path d="M18 1.5C9.44 1.5 2.5 8.44 2.5 17c0 10.6 15.5 25.5 15.5 25.5S33.5 27.6 33.5 17C33.5 8.44 26.56 1.5 18 1.5Z" fill="#ea4335" stroke="#ffffff" stroke-width="3" stroke-linejoin="round"/><circle cx="18" cy="17" r="5.8" fill="#ffffff"/></svg>';
    function createRedPinIcon(withPopupAnchor = false) {
        return L.divIcon({
            className: 'cp-map-pin cp-map-pin-teardrop',
            html: RED_PIN_HTML,
            iconSize: [28, 34],
            iconAnchor: [14, 33],
            ...(withPopupAnchor ? {popupAnchor: [0, -34]} : {}),
        });
    }
    const cityBounds = L.geoJSON(areaOutline).getBounds();
    function fitCity() {
        focusPoint([9.934, 106.340], 16);
    }
    fitCity();
    const layer = L.layerGroup().addTo(map);
    const markers = new Map();
    let previewedId = null;
    function previewPlace(id) {
        if (previewedId !== null && previewedId !== id) {
            const previous = markers.get(previewedId);
            previous?.closeTooltip();
            previous?.setZIndexOffset(0);
            previous?.getElement()?.classList.remove('is-previewed');
        }
        previewedId = id;
        const marker = markers.get(id);
        if (!marker) return;
        marker.setZIndexOffset(1000);
        const ll = marker.getLatLng();
        map.fitBounds(L.latLngBounds(ll, ll), {...mapPadding(), maxZoom: Math.max(map.getZoom(), 15), animate: true, duration: 0.3});
        marker.getElement()?.classList.add('is-previewed');
        marker.openTooltip();
        if (!matchMedia('(max-width: 760px)').matches) map.panInside(marker.getLatLng(), {...mapPadding(), animate: true});
    }
    function clearPreview(id) {
        if (previewedId !== id) return;
        const marker = markers.get(id);
        marker?.closeTooltip();
        marker?.setZIndexOffset(0);
        marker?.getElement()?.classList.remove('is-previewed');
        previewedId = null;
    }
    let categories = [];
    let places = [];
    let applied = {q: '', category: '', region: 'all'};
    let meta = {current_page: 1, last_page: 1, total: 0};
    let busy = false;
    let listSequence = 0;
    let listController;
    let detailSequence = 0;
    let detailController;
    let detailId = null;
    let detailPlace = null;
    let selectedId = null;

    const mobile = matchMedia('(max-width: 760px)');
    if (shell.classList.contains('panel-collapsed')) sidebar.inert = true;
    get('open-results').setAttribute('aria-expanded', String(!shell.classList.contains('panel-collapsed')));
    get('open-results').addEventListener('click', () => {
        if (shell.classList.contains('directions-map-only')) {
            directions.show({focus: false});
            return;
        }
        sidebar.getAnimations().forEach(animation => animation.cancel());
        const wasOpen = shell.classList.contains('directions-open');
        if (wasOpen) directions.reset();
        if (wasOpen) returnToPersonal = Boolean(personalPanel);
        modal.hide(false);
        if (!wasOpen) {
            directions.show();
            if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                sidebar.animate([
                    {transform: 'translateX(-100%)', opacity: 0},
                    {transform: 'translateX(0)', opacity: 1},
                ], {duration: 280, easing: 'cubic-bezier(.2,.8,.2,1)'});
            }
        }
        else if (!personalPanel) closeSidebar();
    });
    get('close-sidebar').addEventListener('click', () => {
        if (shell.classList.contains('community-detail-open')) closeDetail(); else closeSidebar();
    });
    get('close-community').addEventListener('click', () => {
        if (!shell.classList.contains('community-detail-open')) return;
        modal.hide(false);
        closeSidebar(false);
    });
    function closeServiceDetail() {
        if (!shell.classList.contains('community-detail-open') || !detailFromServices || !get('services-panel').hidden) return;
        modal.hide(false);
        closeSidebar(false);
    }
    get('close-services')?.addEventListener('click', () => {
        closeServiceDetail();
        services.close(false);
    });
    get('open-services')?.addEventListener('click', closeServiceDetail);
    const edgeToggle = get('toggle-directions-panel');
    const exploreLink = document.querySelector('[data-map-nav="home"]');
    let tuckedPanel = null;
    edgeToggle.hidden = false;
    shell.addEventListener('map-drawer-open', event => {
        shell.classList.remove('directions-tucked', 'drawer-tucked');
        tuckedPanel = null;
        modal.hide(false);
        closeSidebar(false);
        if (event.detail === 'services') {
            const sp = get('services-panel');
            if (sp) {
                sp.style.top = '';
                sp.style.borderRadius = '';
            }
            shell.classList.remove('services-sheet-expanded');
            get('services-sheet-handle')?.setAttribute('aria-expanded', 'false');
            community.close();
            exploreLink?.classList.remove('is-active');
            exploreLink?.removeAttribute('aria-current');
        }
        if (event.detail === 'community') services.close(false);
        edgeToggle.setAttribute('aria-expanded', 'true');
        edgeToggle.setAttribute('aria-label', 'Tạm thu bảng');
    });
    exploreLink?.addEventListener('click', event => {
        event.preventDefault();
        services.close(false); community.close();
        shell.classList.remove('drawer-tucked', 'directions-tucked');
        tuckedPanel = null;
        modal.hide(false); closeSidebar(false);
        exploreLink.classList.add('is-active');
        exploreLink.setAttribute('aria-current', 'page');
    });
    edgeToggle.addEventListener('click', () => {
        if (shell.classList.contains('community-pair-tucked')) {
            shell.classList.remove('community-pair-tucked', 'drawer-tucked');
            if (detailFromServices) services.resume(); else community.resume();
            openSidebar();
            edgeToggle.setAttribute('aria-label', 'Tạm thu danh sách và chi tiết');
            edgeToggle.setAttribute('aria-expanded', 'true');
            return;
        }
        if (shell.classList.contains('community-detail-open')) {
            if (detailFromServices) services.close(false); else community.close();
            closeSidebar(false);
            shell.classList.add('community-pair-tucked', 'drawer-tucked');
            edgeToggle.setAttribute('aria-label', 'Mở lại danh sách và chi tiết');
            edgeToggle.setAttribute('aria-expanded', 'false');
            return;
        }
        if (tuckedPanel === 'services' || tuckedPanel === 'community') {
            const target = tuckedPanel;
            shell.classList.remove('drawer-tucked');
            if (target === 'services') services.open(false); else community.open(undefined, false);
            return;
        }
        if (!get('services-panel').hidden || community.visible()) {
            tuckedPanel = community.visible() ? 'community' : 'services';
            if (tuckedPanel === 'community') community.close(); else services.close(false);
            directions.hide();
            closeSidebar(false);
            shell.classList.add('drawer-tucked');
            edgeToggle.setAttribute('aria-label', 'Mở lại bảng');
            edgeToggle.setAttribute('aria-expanded', 'false');
            return;
        }
        if (shell.classList.contains('directions-tucked')) {
            directions.show({focus: false});
            edgeToggle.setAttribute('aria-label', 'Tạm thu bảng chỉ đường');
            edgeToggle.setAttribute('aria-expanded', 'true');
        } else {
            directions.hide();
            closeSidebar(false);
            shell.classList.add('directions-tucked');
            edgeToggle.setAttribute('aria-label', 'Mở lại bảng chỉ đường');
            edgeToggle.setAttribute('aria-expanded', 'false');
        }
    });
    detailElement.querySelectorAll('[data-close-detail]').forEach(button => button.addEventListener('click', () => {
        closeDetail();
        if (!detailFromCommunity) get(detailFromServices ? 'open-services' : 'open-results').focus();
    }));
    get('collapse-detail-sheet')?.addEventListener('click', () => {
        const peek = shell.classList.toggle('detail-sheet-peek');
        get('collapse-detail-sheet').setAttribute('aria-expanded', String(!peek));
        get('collapse-detail-sheet').setAttribute('aria-label', peek ? 'Mở rộng thông tin địa điểm' : 'Thu gọn xuống để xem bản đồ');
        if (peek) sidebar.scrollTop = 0;
    });
    const detailTitleGroup = document.querySelector('.cp-detail-title-group');
    let detailSwipeY = null;
    detailTitleGroup?.addEventListener('touchstart', event => { detailSwipeY = event.touches[0].clientY; }, {passive: true});
    detailTitleGroup?.addEventListener('touchend', event => {
        if (detailSwipeY === null) return;
        const delta = event.changedTouches[0].clientY - detailSwipeY;
        detailSwipeY = null;
        if (Math.abs(delta) < 30) return;
        const peek = delta > 0;
        shell.classList.toggle('detail-sheet-peek', peek);
        get('collapse-detail-sheet')?.setAttribute('aria-expanded', String(!peek));
        if (peek) sidebar.scrollTop = 0;
    }, {passive: true});
    function attachFreeDragSheet(panel, dragTargets, {minTop = 60, minVisibleHeight = 84, defaultRatio = 0.42, onToggleTap} = {}) {
        if (!panel) return;
        let dragState = null;
        let moved = false;

        const onPointerDown = event => {
            if (!matchMedia('(max-width: 760px)').matches) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            if (event.target.closest('button:not(.cp-sheet-handle), a, input')) return;
            const hostRect = shell.getBoundingClientRect();
            const panelRect = panel.getBoundingClientRect();
            const bottomNavHeight = document.querySelector('.cp-nav-links') ? 58 : 0;
            const resolvedMinHeight = typeof minVisibleHeight === 'function' ? minVisibleHeight() : minVisibleHeight;
            dragState = {
                id: event.pointerId,
                startY: event.clientY,
                startTop: panelRect.top - hostRect.top,
                maxTop: Math.max(minTop, hostRect.height - bottomNavHeight - resolvedMinHeight),
                target: event.currentTarget,
            };
            moved = false;
            panel.classList.add('is-dragging');
            event.currentTarget.setPointerCapture?.(event.pointerId);
        };

        const onPointerMove = event => {
            if (!dragState || event.pointerId !== dragState.id) return;
            const dy = event.clientY - dragState.startY;
            if (Math.abs(dy) > 4) moved = true;
            if (!moved) return;
            const nextTop = Math.max(minTop, Math.min(dragState.maxTop, Math.round(dragState.startTop + dy)));
            panel.style.top = `${nextTop}px`;
            panel.style.height = 'auto';
            panel.style.borderRadius = '20px 20px 0 0';
            panel.classList.remove('is-top-cover');
        };

        const endDrag = event => {
            if (!dragState || event.pointerId !== dragState.id) return;
            const wasMoved = moved;
            const maxTop = dragState.maxTop;
            dragState = null;
            panel.classList.remove('is-dragging');
            if (!wasMoved && onToggleTap) {
                onToggleTap(maxTop, defaultRatio);
            }
        };

        dragTargets.filter(Boolean).forEach(el => {
            el.addEventListener('pointerdown', onPointerDown);
            el.addEventListener('pointermove', onPointerMove);
            el.addEventListener('pointerup', endDrag);
            el.addEventListener('pointercancel', endDrag);
        });
    }

    const servicesPanelEl = get('services-panel');
    const servicesHandle = get('services-sheet-handle');
    const servicesHeader = servicesPanelEl?.querySelector('.cp-services-header');
    attachFreeDragSheet(servicesPanelEl, [servicesHandle, servicesHeader], {
        minTop: 60,
        minVisibleHeight: () => (servicesHandle?.offsetHeight || 16) + (servicesHeader?.offsetHeight || 32),
        defaultRatio: 0.42,
        onToggleTap: (_maxTop, defaultRatio) => {
            const curTop = servicesPanelEl.getBoundingClientRect().top - shell.getBoundingClientRect().top;
            const nextTop = curTop <= 80 ? Math.round(shell.getBoundingClientRect().height * defaultRatio) : 60;
            servicesPanelEl.style.top = `${nextTop}px`;
            servicesPanelEl.style.borderRadius = '20px 20px 0 0';
            servicesHandle?.setAttribute('aria-expanded', String(nextTop <= 60));
        },
    });

    const communityPanelEl = get('community-panel');
    const communityHandle = get('community-sheet-handle');
    const communityHeader = communityPanelEl?.querySelector('.cp-service-menu-heading');
    attachFreeDragSheet(communityPanelEl, [communityHandle, communityHeader], {
        minTop: 60,
        minVisibleHeight: () => (communityHandle?.offsetHeight || 16) + (communityHeader?.offsetHeight || 32),
        defaultRatio: 0.42,
        onToggleTap: (_maxTop, defaultRatio) => {
            const curTop = communityPanelEl.getBoundingClientRect().top - shell.getBoundingClientRect().top;
            const nextTop = curTop <= 80 ? Math.round(shell.getBoundingClientRect().height * defaultRatio) : 60;
            communityPanelEl.style.top = `${nextTop}px`;
            communityPanelEl.style.borderRadius = '20px 20px 0 0';
            communityHandle?.setAttribute('aria-expanded', String(nextTop <= 60));
        },
    });

    attachFreeDragSheet(sidebar, [get('sheet-size'), document.querySelector('.cp-detail-title-group')], {
        minTop: 60,
        minVisibleHeight: () => {
            const handleH = get('sheet-size')?.offsetHeight || 18;
            const titleH = document.querySelector('.cp-detail-title-group')?.offsetHeight || 56;
            return handleH + titleH;
        },
        defaultRatio: 0.42,
        onToggleTap: () => {
            if (!shell.classList.contains('community-detail-open')) return;
            const hostH = shell.getBoundingClientRect().height;
            const curTop = sidebar.getBoundingClientRect().top - shell.getBoundingClientRect().top;
            const nextTop = curTop <= 80 ? Math.round(hostH * 0.45) : 60;
            sidebar.style.top = `${nextTop}px`;
            sidebar.style.height = 'auto';
            sidebar.style.borderRadius = '20px 20px 0 0';
            sidebar.classList.remove('is-top-cover');
            get('sheet-size')?.setAttribute('aria-expanded', String(nextTop <= 60));
        },
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || document.querySelector('.offcanvas.show, .modal.show')) return;
        if (shell.classList.contains('directions-open')) {
            returnToPersonal = Boolean(personalPanel);
            modal.hide(false);
            if (!personalPanel) closeSidebar();
            return;
        }
        if (!detailElement.hidden) closeDetail(); else if (!shell.classList.contains('panel-collapsed')) closeSidebar();
    });
    const refreshMapSize = () => requestAnimationFrame(() => {
        if (document.visibilityState !== 'visible') return;
        map.invalidateSize({pan: false, debounceMoveend: true});
    });
    new ResizeObserver(refreshMapSize).observe(get('map'));
    window.visualViewport?.addEventListener('resize', refreshMapSize);
    window.addEventListener('pageshow', refreshMapSize);
    document.addEventListener('visibilitychange', refreshMapSize);
    setTimeout(refreshMapSize, 250);
    setTimeout(refreshMapSize, 900);
    window.addEventListener('online', () => {
        refreshMapSize();
        if (tileFailures || tileSuccesses === 0) attachTileProvider(0);
    });


    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function setMapVisible(visible) {
        if (!visible) openSidebar();
        map.invalidateSize();
    }


    function selectPlace(id, focusMap = true) {
        const place = places.find(item => item.id === id);
        if (!place) return;
        if (shell.classList.contains('directions-open')) directions.chooseDestination(place);
        selectedId = id;
        list.querySelectorAll('.cp-place-card').forEach(card => card.classList.toggle('is-selected', Number(card.dataset.id) === id));
        if (focusMap) {
            setMapVisible(true);
            requestAnimationFrame(() => {
                map.invalidateSize();
                focusPoint([place.latitude, place.longitude]);

                get('map-panel').scrollIntoView({behavior: 'smooth', block: 'nearest'});
            });
        }
    }

    function clearPlaces() {
        previewedId = null;
        places = [];
        selectedId = null;
        list.replaceChildren();
        layer.clearLayers();
        markers.clear();
        fitCity();
    }

    let minRating = 0;
    let routePlaceId = null;
    function renderPlaces() {
        previewedId = null;
        list.replaceChildren();
        layer.clearLayers();
        markers.clear();
        for (const place of places) {
            if (minRating > 0 && Number(place.rating_average ?? place.rating ?? 0) < minRating) continue;
            const card = element('article', 'cp-place-card');
            card.dataset.id = String(place.id);
            if (selectedId === place.id || routePlaceId === place.id) card.classList.add('is-selected');
            if (routePlaceId === place.id) card.classList.add('has-active-route');
            card.addEventListener('mouseenter', () => previewPlace(place.id));
            card.addEventListener('mouseleave', () => { if (!card.contains(document.activeElement)) clearPreview(place.id); });
            card.addEventListener('focusin', () => previewPlace(place.id));
            card.addEventListener('focusout', event => { if (!card.contains(event.relatedTarget) && !card.matches(':hover')) clearPreview(place.id); });
            const summary = element('div', 'cp-place-summary');
            const title = element('span', 'cp-place-name', place.name);
            const meta = element('div', 'cp-result-meta');
            const rating = element('span', 'cp-result-rating');
            renderCompactPlaceRating(rating, place);
            const sep = element('span', 'cp-result-sep', '-');
            sep.setAttribute('aria-hidden', 'true');
            meta.append(rating, sep, element('span', 'cp-result-category', place.category.name));
            summary.append(title, meta);
            const open = element('button', 'cp-result-open');
            open.type = 'button';
            open.setAttribute('aria-label', `Xem ${place.name}`);
            const thumbnail = element('span', 'cp-result-thumbnail');
            const fallback = element('span', 'cp-result-photo-empty', 'Chưa có ảnh');
            fallback.setAttribute('aria-hidden', 'true');
            thumbnail.append(fallback);
            if (typeof place.thumbnail === 'string' && /^\/place-images\/\d+$/.test(place.thumbnail)) {
                const photo = document.createElement('img');
                photo.src = place.thumbnail; photo.alt = place.name; photo.loading = 'lazy';
                photo.addEventListener('error', () => photo.remove(), {once: true});
                thumbnail.append(photo);
            }
            const arrow = element('span', 'cp-result-arrow', '›');
            arrow.setAttribute('aria-hidden', 'true');
            const routeClear = element('button', 'cp-result-route-clear');
            routeClear.innerHTML = '<svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
            routeClear.type = 'button';
            routeClear.setAttribute('aria-label', 'Tắt chỉ đường');
            routeClear.addEventListener('click', event => {
                event.stopPropagation();
                routePlaceId = null;
                selectedId = null;
                directions.reset();
                list.querySelectorAll('.cp-place-card').forEach(item => item.classList.remove('is-selected', 'has-active-route'));
            });
            open.append(thumbnail, summary, arrow, routeClear);
            open.addEventListener('click', () => showDetails(place.id));
            card.addEventListener('click', event => { if (event.target === card) showDetails(place.id); });
            card.addEventListener('dblclick', event => event.stopPropagation());
            card.append(open);
            list.append(card);

            const icon = createRedPinIcon(true);
            const marker = L.marker([place.latitude, place.longitude], {
                icon, title: `${place.category.name}: ${place.name}`, alt: `${place.category.name}: ${place.name}`,
            }).addTo(layer);
            const markerLabel = element('span', '', place.name);
            marker.bindTooltip(markerLabel, {direction: 'top', offset: [0, -35], className: 'cp-place-tooltip', opacity: 1});
            marker.getElement().dataset.placeId = String(place.id);
            marker.on('mouseover', () => previewPlace(place.id));
            marker.on('mouseout', () => clearPreview(place.id));

            marker.on('click', () => {
                selectPlace(place.id, false);
                showDetails(place.id);
                list.querySelector('[data-id="' + place.id + '"]')?.scrollIntoView({behavior: 'smooth', block: 'nearest'});
            });
            markers.set(place.id, marker);
        }
    }

    function updatePagination() {
        get('places-pagination').hidden = meta.total === 0;
        get('page-label').textContent = 'Trang ' + meta.current_page + ' / ' + meta.last_page;
        get('previous-page').disabled = busy || meta.current_page <= 1;
        get('next-page').disabled = busy || meta.current_page >= meta.last_page;
    }

    function describeFilters() {
        const hasCategory = Boolean(applied.category);
        get('category-chips').querySelectorAll('button.cp-category-chip').forEach(button => {
            const selected = button.dataset.category === applied.category;
            button.setAttribute('aria-pressed', String(selected));
            button.classList.toggle('is-active', selected);
            button.hidden = hasCategory && !selected;
            const clear = button.querySelector('.cp-category-clear');
            if (clear) clear.hidden = !selected;
            button.title = selected ? 'Bỏ lọc để xem tất cả dịch vụ' : 'Chọn dịch vụ';
        });
        get('category-chips').querySelectorAll('.cp-service-group').forEach(group => {
            const hasVisible = Boolean(group.querySelector('button.cp-category-chip:not([hidden])'));
            group.hidden = hasCategory && !hasVisible;
        });
        const description = [];
        if (applied.q) description.push('Từ khóa: ' + applied.q);
        if (applied.category) description.push('Loại: ' + (categories.find(item => item.slug === applied.category)?.name ?? applied.category));
        get('active-filters').textContent = description.length ? description.join(' · ') : 'Hãy chọn loại tiện ích để xem địa điểm.';
    }

    async function searchMapAddresses(query, signal) {
        const clean = query.trim();
        if (!clean) return [];
        const params = new URLSearchParams({q: clean});
        const res = await fetch(`/api/map/search?${params}`, {signal, headers: {Accept: 'application/json'}});
        if (!res.ok) return [];
        const payload = await res.json();
        return (payload?.data || []).map(item => ({
            name: item.name,
            display_name: item.address,
            lat: item.latitude,
            lon: item.longitude,
        }));
    }

    function renderExternalAddresses(items) {
        for (const item of items) {
            const lat = Number(item.lat);
            const lng = Number(item.lon);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) continue;
            const titleText = item.name || item.display_name.split(',')[0].trim();
            const addressText = item.display_name || '';

            const card = element('article', 'cp-place-card cp-external-address-card');
            const open = element('button', 'cp-result-open');
            open.type = 'button';
            open.setAttribute('aria-label', `Xem vị trí ${titleText}`);

            const thumbnail = element('span', 'cp-result-thumbnail');
            const pinBox = element('span', 'cp-external-pin-icon');
            pinBox.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.3 7-11.8a7 7 0 1 0-14 0C5 14.7 12 21 12 21Z"/><circle cx="12" cy="9.2" r="2.5"/></svg>';
            thumbnail.append(pinBox);

            const summary = element('div', 'cp-place-summary');
            summary.append(element('span', 'cp-place-name', titleText));
            const meta = element('div', 'cp-result-meta');
            meta.append(element('span', 'cp-result-category', addressText));
            summary.append(meta);

            const arrow = element('span', 'cp-result-arrow', '›');
            arrow.setAttribute('aria-hidden', 'true');
            open.append(thumbnail, summary, arrow);

            const marker = L.marker([lat, lng], {
                icon: createRedPinIcon(true),
                title: titleText,
                alt: titleText,
            }).addTo(layer);
            const popupWrap = document.createElement('div');
            popupWrap.append(element('strong', '', titleText));
            if (addressText) popupWrap.append(document.createElement('br'), element('span', '', addressText));
            marker.bindPopup(popupWrap);

            const focusExternal = () => {
                if (matchMedia('(max-width: 760px)').matches) services.close(false);
                focusPoint([lat, lng], 17);
                marker.openPopup();
            };
            open.addEventListener('click', focusExternal);
            card.append(open);
            list.append(card);
        }
    }

    // Nạp kết quả phân trang để cập nhật đồng thời danh sách và ghim bản đồ.
    async function loadPlaces(page = 1, filters = applied) {
        const sequence = ++listSequence;
        listController?.abort();
        listController = new AbortController();
        applied = {...filters};
        busy = true;
        clearPlaces();
        get('place-results-body').setAttribute('aria-busy', 'true');
        get('places-loading').hidden = false;
        get('places-error').hidden = true;
        get('empty-state').hidden = true;
        get('places-pagination').hidden = true;
        get('place-results-body').closest('.cp-results').hidden = !applied.category && !applied.q;
        get('result-count').textContent = 'Đang tải địa điểm…';
        get('list-note').textContent = 'Đang tải';
        describeFilters();
        if (!applied.category && !applied.q) {
            meta = {current_page: 1, last_page: 1, total: 0};
            busy = false;
            get('place-results-body').setAttribute('aria-busy', 'false');
            get('places-loading').hidden = true;
            get('result-count').textContent = '0';
            get('list-note').textContent = 'Chưa có địa điểm hiển thị';
            updatePagination();
            return;
        }
        try {
            const result = await fetchPlaces({...applied, page}, {signal: listController.signal});
            if (sequence !== listSequence) return;
            places = result.data;
            meta = result.meta;
            renderPlaces();

            let externalCount = 0;
            if (applied.q && !applied.category && page === 1 && places.length < 3) {
                try {
                    const extItems = await searchMapAddresses(applied.q, listController.signal);
                    if (sequence !== listSequence) return;
                    if (extItems.length) {
                        renderExternalAddresses(extItems);
                        externalCount = extItems.length;
                        if (places.length === 0) {
                            const first = extItems[0];
                            focusPoint([Number(first.lat), Number(first.lon)], 16);
                        }
                    }
                } catch (extErr) {
                    if (extErr?.name === 'AbortError') return;
                }
            }

            const totalShown = places.length + externalCount;
            get('empty-state').hidden = totalShown > 0;
            get('result-count').textContent = totalShown ? String(meta.total + externalCount) : '0';
            get('list-note').textContent = externalCount && !places.length ? 'Địa chỉ trên bản đồ' : 'Dữ liệu từ hệ thống';
        } catch (error) {
            if (sequence !== listSequence || error.name === 'AbortError') return;
            meta = {current_page: page, last_page: page, total: 0};
            get('places-error-message').textContent = error.message || 'Không tải được địa điểm. Vui lòng thử lại.';
            get('places-error').hidden = false;
            get('result-count').textContent = 'Chưa tải được địa điểm.';
            get('list-note').textContent = 'Kết nối bị gián đoạn';
        } finally {
            if (sequence === listSequence) {
                busy = false;
                get('place-results-body').setAttribute('aria-busy', 'false');
                get('places-loading').hidden = true;
                updatePagination();
            }
        }
    }

    async function showDetails(id) {
        if (!detailElement.hidden && requestedDetailId === id && get('detail-error').hidden) return;
        requestedDetailId = id;
        selectedId = id;
        list.querySelectorAll('.cp-place-card').forEach(card => card.classList.toggle('is-selected', Number(card.dataset.id) === id));
        if (detailElement.hidden) {
            detailFromServices = !get('services-panel').hidden;
            detailFromCommunity = community.visible();
        }
        const sequence = ++detailSequence;
        detailController?.abort();
        detailController = new AbortController();
        detailId = null;
        detailPlace = null;
        detailProfile.reset();
        if (get('detail-save-form')) get('detail-save-form').hidden = true;
        get('detail-name').textContent = 'Đang tải thông tin…';
        get('detail-address').textContent = '';
        get('detail-images').replaceChildren();
        get('detail-error').hidden = true;
        get('detail-loading').hidden = false;
        get('detail-retry').onclick = () => showDetails(id);
        modal.show();
        try {
            const place = await fetchPlace(id, {signal: detailController.signal});
            if (sequence !== detailSequence) return;
            detailId = id;
            detailPlace = place;
            if (get('detail-save-form')) {
                const saveForm = get('detail-save-form');
                saveForm.action = saveForm.dataset.url.replace('__PLACE__', String(id));
                saveForm.hidden = false;
                const saveBtn = saveForm.querySelector('.cp-detail-action');
                const saved = Boolean(place.is_saved);
                saveBtn?.classList.toggle('is-saved', saved);
                const saveLabel = saveBtn?.querySelector('.cp-save-label');
                if (saveLabel) saveLabel.textContent = saved ? 'Bỏ lưu' : 'Lưu địa điểm';
            }
            get('detail-name').textContent = place.name;
            get('detail-address').textContent = place.address;
            detailProfile.render(place);
            place.images.forEach((image, index) => {
                const link = document.createElement('a'); link.href = image.url; link.target = '_blank'; link.rel = 'noopener';
                const photo = document.createElement('img'); photo.src = image.url; photo.alt = `Ảnh địa điểm ${place.name} — ${index + 1}`; photo.loading = 'lazy';
                link.append(photo); get('detail-images').append(link);
            });
            focusPoint([place.latitude, place.longitude]);
        } catch (error) {
            if (sequence !== detailSequence || error.name === 'AbortError') return;
            get('detail-name').textContent = 'Chưa tải được thông tin';
            get('detail-error-message').textContent = error.message || 'Kết nối bị gián đoạn. Vui lòng thử lại.';
            get('detail-error').hidden = false;
        } finally {
            if (sequence === detailSequence) get('detail-loading').hidden = true;
        }
    }

    async function loadCategories() {
        select.disabled = true;
        get('retry-categories').hidden = true;
        get('category-source').hidden = false;
        get('category-source').textContent = 'Đang tải danh mục…';
        try {
            categories = await fetchCategories();
            const preferredOrder = [
                'khach-san', 'atm', 'dich-vu-cong-cong', 'rua-xe-o-to',
                'tram-sac', 'tram-xang', 'benh-vien', 'diem-uong-nuoc', 'nha-thuoc',
            ];
            const priority = slug => {
                const index = preferredOrder.indexOf(slug);
                return index < 0 ? preferredOrder.length : index;
            };
            categories.sort((left, right) => priority(left.slug) - priority(right.slug));
            const selected = select.value;
            select.replaceChildren(new Option('Trống', ''));
            const chipsContainer = get('category-chips');
            chipsContainer.replaceChildren();
            const groupMeta = [
                {key: 'health', label: 'Y tế & Sức khỏe'},
                {key: 'mobility', label: 'Di chuyển & Nhiên liệu'},
                {key: 'finance', label: 'Lưu trú & Tài chính'},
                {key: 'other', label: 'Dịch vụ khác'},
            ];
            const grouped = new Map(groupMeta.map(g => [g.key, []]));
            categories.forEach(category => {
                select.add(new Option(category.name, category.slug));
                const theme = getCategoryTheme(category.slug);
                const listForGroup = grouped.get(theme.group) ?? grouped.get('other');
                listForGroup.push({category, theme});
            });
            groupMeta.forEach(({key, label}) => {
                const items = grouped.get(key);
                if (!items || items.length === 0) return;
                const section = element('div', 'cp-service-group');
                section.append(element('h3', 'cp-service-group-title', label));
                const grid = element('div', 'cp-service-group-grid');
                items.forEach(({category, theme}) => {
                    const button = element('button', 'cp-category-chip cp-service-card');
                    button.type = 'button';
                    button.dataset.category = category.slug;
                    button.setAttribute('aria-pressed', 'false');
                    button.style.setProperty('--category-color', theme.color);
                    button.style.setProperty('--category-bg', theme.bg);
                    button.style.setProperty('--category-border', theme.border);
                    const iconWrap = element('span', 'cp-service-card-icon');
                    iconWrap.append(createCategorySymbol(category));
                    const textWrap = element('span', 'cp-service-card-text');
                    textWrap.append(element('span', 'cp-service-card-name', category.name));
                    if (typeof category.places_count === 'number') {
                        textWrap.append(element('span', 'cp-service-card-count', `${category.places_count} điểm`));
                    }
                    const clear = element('span', 'cp-category-clear');
                    clear.innerHTML = '<svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
                    clear.hidden = true;
                    clear.setAttribute('aria-hidden', 'true');
                    button.append(iconWrap, textWrap, clear);
                    button.addEventListener('click', () => {
                        select.value = select.value === category.slug ? '' : category.slug;
                        search();
                    });
                    grid.append(button);
                });
                section.append(grid);
                chipsContainer.append(section);
            });
            if (categories.some(category => category.slug === selected)) select.value = selected;
            select.disabled = false;
            get('category-source').textContent = 'Danh mục đã tải từ hệ thống.';
            get('category-source').hidden = true;
            describeFilters();
        } catch (error) {
            get('category-source').textContent = error.message || 'Không tải được danh mục. Vui lòng thử tải lại để chọn loại tiện ích.';
            get('retry-categories').hidden = false;
        }
    }

    function search() {
        personalLayer.clearLayers();
        returnToPersonal = false;
        modal.hide(false);
        closeSidebar(false);
        services.open(false);
        loadPlaces(1, {q: get('place-query').value.trim(), category: select.value, region: 'all'});
    }
    function resetFilters() {
        form.reset();
        select.value = '';
        search();
    }

    form.addEventListener('submit', event => { event.preventDefault(); search(); });
    const placeQueryInput = get('place-query');
    const clearPlaceQueryBtn = get('clear-place-query');
    if (placeQueryInput) {
        placeQueryInput.addEventListener('click', () => {
            if (!matchMedia('(max-width: 760px)').matches) return;
            if (shell.classList.contains('directions-open') && !shell.classList.contains('directions-map-only')) return;
            services.close(false);
            community.close();
            directions.show({focus: true});
        });
    }
    if (placeQueryInput && clearPlaceQueryBtn) {
        const syncClearBtn = () => { clearPlaceQueryBtn.hidden = !placeQueryInput.value.length; };
        placeQueryInput.addEventListener('input', syncClearBtn);
        clearPlaceQueryBtn.addEventListener('click', () => {
            placeQueryInput.value = '';
            syncClearBtn();
            placeQueryInput.focus();
            if (applied.q) {
                loadPlaces(1, {q: '', category: select.value, region: 'all'});
            }
        });
        syncClearBtn();
    }
    select.addEventListener('change', search);
    get('empty-reset').addEventListener('click', resetFilters);
    get('retry-places').addEventListener('click', () => loadPlaces(meta.current_page));
    get('retry-categories').addEventListener('click', loadCategories);
    get('previous-page').addEventListener('click', () => { if (!busy && meta.current_page > 1) loadPlaces(meta.current_page - 1); });
    get('next-page').addEventListener('click', () => { if (!busy && meta.current_page < meta.last_page) loadPlaces(meta.current_page + 1); });
    get('show-map').addEventListener('click', () => setMapVisible(true));
    get('show-list').addEventListener('click', () => setMapVisible(false));
    get('retry-map').addEventListener('click', () => {
        get('retry-map').disabled = true;
        attachTileProvider((tileProviderIndex + 1) % tileProviders.length);
    });
    get('detail-save-form')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const btn = form.querySelector('.cp-detail-action');
        if (!btn || btn.disabled) return;
        const wasSaved = btn.classList.contains('is-saved');
        btn.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: wasSaved ? 'DELETE' : 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            if (response.ok) {
                const nextSaved = !wasSaved;
                btn.classList.toggle('is-saved', nextSaved);
                const saveLabel = btn.querySelector('.cp-save-label');
                if (saveLabel) saveLabel.textContent = nextSaved ? 'Bỏ lưu' : 'Lưu địa điểm';
                if (detailPlace) detailPlace.is_saved = nextSaved;
                const status = get('detail-action-status');
                if (status) {
                    status.textContent = nextSaved ? 'Đã lưu địa điểm.' : 'Đã bỏ lưu địa điểm.';
                    status.hidden = false;
                    setTimeout(() => { status.hidden = true; }, 3000);
                }
            }
        } finally {
            btn.disabled = false;
        }
    });
    get('detail-directions').addEventListener('click', () => {
        const place = detailPlace;
        if (!place) return;
        routePlaceId = place.id;
        modal.hide(false);
        selectedId = place.id;
        list.querySelectorAll('.cp-place-card').forEach(card => {
            const match = Number(card.dataset.id) === place.id;
            card.classList.toggle('is-selected', match);
            card.classList.toggle('has-active-route', match);
        });
        if (!get('services-panel').hidden) {
            tuckedPanel = 'services';
            shell.classList.add('drawer-tucked');
        }
        community.close();
        directions.show({focus: false});
        directions.chooseDestination(place);
        focusPoint([place.latitude, place.longitude]);
    });
    const servicesSearchForm = get('services-search-form');
    const servicesSearchInput = get('services-search-input');
    if (servicesSearchForm && servicesSearchInput) {
        servicesSearchForm.addEventListener('submit', event => {
            event.preventDefault();
            get('place-query').value = servicesSearchInput.value.trim();
            search();
        });
    }
    const radiusLayer = L.layerGroup().addTo(map);
    let activeRadius = 0;
    let userLatLng = [9.934, 106.345];
    function updateRadiusCircle() {
        radiusLayer.clearLayers();
        if (get('services-panel')?.hidden || !activeRadius) return;
        L.circle(userLatLng, {
            radius: activeRadius,
            color: '#0e7490',
            weight: 1.8,
            dashArray: '8 6',
            fillColor: '#0e7490',
            fillOpacity: 0.05,
            interactive: false,
        }).addTo(radiusLayer);
    }
    map.on('locationfound', event => {
        userLatLng = [event.latlng.lat, event.latlng.lng];
        updateRadiusCircle();
    });
    const filterToggleBtn = get('toggle-results-filters');
    const filtersPanel = get('results-filters-panel');
    function syncFilterToggleState() {
        if (!filterToggleBtn) return;
        filterToggleBtn.classList.toggle('has-active-filters', activeRadius > 0 || minRating > 0);
    }
    if (filterToggleBtn && filtersPanel) {
        filterToggleBtn.addEventListener('click', () => {
            const nextOpen = filtersPanel.hidden;
            filtersPanel.hidden = !nextOpen;
            filterToggleBtn.setAttribute('aria-expanded', String(nextOpen));
            filterToggleBtn.classList.toggle('is-open', nextOpen);
        });
    }
    document.querySelectorAll('.cp-services-filters [data-radius]').forEach(btn => {
        btn.addEventListener('click', () => {
            const clickedRadius = Number(btn.dataset.radius) || 3000;
            activeRadius = activeRadius === clickedRadius ? 0 : clickedRadius;
            document.querySelectorAll('.cp-services-filters [data-radius]').forEach(other => {
                const isActive = Number(other.dataset.radius) === activeRadius;
                other.classList.toggle('is-active', isActive);
                other.setAttribute('aria-pressed', String(isActive));
            });
            updateRadiusCircle();
            syncFilterToggleState();
        });
    });
    const starDropdown = get('star-dropdown');
    const starBtn = get('filter-min-rating-btn');
    const starMenu = get('filter-min-rating-menu');
    const starLabel = get('filter-min-rating-label');
    if (starDropdown && starBtn && starMenu && starLabel) {
        const closeStarMenu = () => {
            starMenu.hidden = true;
            starBtn.setAttribute('aria-expanded', 'false');
        };
        starBtn.addEventListener('click', event => {
            event.stopPropagation();
            const open = starMenu.hidden;
            starMenu.hidden = !open;
            starBtn.setAttribute('aria-expanded', String(open));
        });
        starMenu.querySelectorAll('.cp-star-option').forEach(option => {
            option.addEventListener('click', () => {
                minRating = Number(option.dataset.rating) || 0;
                starLabel.textContent = minRating > 0 ? `${option.dataset.rating}+ sao` : 'Tất cả';
                starBtn.classList.toggle('is-active', minRating > 0);
                starMenu.querySelectorAll('.cp-star-option').forEach(other => {
                    const selected = other === option;
                    other.classList.toggle('is-selected', selected);
                    other.setAttribute('aria-selected', String(selected));
                });
                closeStarMenu();
                syncFilterToggleState();
                renderPlaces();
            });
        });
        document.addEventListener('click', event => {
            if (!starDropdown.contains(event.target)) closeStarMenu();
        });
    }
    get('results-sort')?.addEventListener('change', event => {
        if (event.target.value === 'rating') {
            places.sort((a, b) => Number(b.rating_average ?? b.rating ?? 0) - Number(a.rating_average ?? a.rating ?? 0));
        } else {
            const dist = p => Math.hypot(Number(p.latitude) - userLatLng[0], Number(p.longitude) - userLatLng[1]);
            places.sort((a, b) => dist(a) - dist(b));
        }
        renderPlaces();
    });
    get('open-services')?.addEventListener('click', () => requestAnimationFrame(updateRadiusCircle));
    get('close-services')?.addEventListener('click', () => radiusLayer.clearLayers());
    loadCategories();
    loadPlaces();
    const personalLayer = L.featureGroup().addTo(map);
    document.querySelectorAll('[data-map-place]').forEach(card => {
        const coords = [Number(card.dataset.lat), Number(card.dataset.lng)];
        if (!coords.every(Number.isFinite)) return;
        const slot = card.querySelector('[data-saved-category]');
        const category = {slug: slot?.dataset.savedCategory ?? 'other', name: slot?.dataset.categoryName ?? 'Địa điểm'};
        const icon = createRedPinIcon();
        L.marker(coords, {icon, title: card.dataset.name, alt: card.dataset.name}).addTo(personalLayer).on('click', () => showDetails(Number(card.dataset.mapPlace)));
    });
    if (personalLayer.getLayers().length) map.fitBounds(personalLayer.getBounds(), {...mapPadding(), maxZoom: 15});
    const linkedPlace = new URLSearchParams(window.location.search).get('place');
    if (/^[1-9]\d*$/.test(linkedPlace ?? '') && Number.isSafeInteger(Number(linkedPlace))) {
        showDetails(Number(linkedPlace));
    }
}
