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
    const adminToggles = document.querySelectorAll('[data-admin-menu-toggle]');
    const adminNavigation = document.getElementById('admin-navigation');
    if (adminFrame && adminToggles.length && adminNavigation) {
        const narrowScreen = window.matchMedia('(max-width: 800px)');
        const setCollapsed = collapsed => {
            adminFrame.classList.toggle('is-menu-collapsed', collapsed);
            adminNavigation.inert = collapsed;
            const label = collapsed ? 'Mở menu quản trị' : 'Thu gọn menu quản trị';
            adminToggles.forEach(toggle => {
                toggle.setAttribute('aria-expanded', String(!collapsed));
                if (toggle.classList.contains('cp-admin-edge-toggle')) {
                    toggle.setAttribute('aria-label', label);
                    toggle.title = label;
                }
            });
            window.dispatchEvent(new Event('resize'));
        };
        adminToggles.forEach(toggle => {
            toggle.addEventListener('click', () => setCollapsed(!adminFrame.classList.contains('is-menu-collapsed')));
        });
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

    const showConfirmDialog = message => new Promise(resolve => {
        const isRestore = /khôi phục/i.test(message);
        const titleText = isRestore ? 'Xác nhận khôi phục' : 'Xác nhận xóa';
        const okText = isRestore ? 'Khôi phục' : 'Xác nhận xóa';

        const dialog = document.createElement('dialog');
        dialog.className = `cp-confirm-dialog${isRestore ? ' is-restore' : ''}`;
        dialog.innerHTML = `
            <div class="cp-confirm-body">
                <div>
                    <h3 class="cp-confirm-title"></h3>
                    <p class="cp-confirm-msg"></p>
                </div>
            </div>
            <footer class="cp-confirm-foot">
                <button type="button" class="cp-confirm-btn is-cancel" data-confirm-cancel>Hủy</button>
                <button type="button" class="cp-confirm-btn is-ok" data-confirm-ok></button>
            </footer>
        `;
        dialog.querySelector('.cp-confirm-title').textContent = titleText;
        dialog.querySelector('.cp-confirm-msg').textContent = message;
        dialog.querySelector('[data-confirm-ok]').textContent = okText;

        const finish = result => {
            dialog.close();
            dialog.remove();
            resolve(result);
        };
        dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => finish(false));
        dialog.querySelector('[data-confirm-ok]').addEventListener('click', () => finish(true));
        dialog.addEventListener('cancel', event => { event.preventDefault(); finish(false); });
        dialog.addEventListener('click', event => { if (event.target === dialog) finish(false); });

        document.body.append(dialog);
        dialog.showModal();
        dialog.querySelector('[data-confirm-ok]').focus();
    });

    const deletePlaceAjax = async form => {
        const btn = form.querySelector('button[type="submit"]');
        const row = form.closest('[data-svc-place-row]');
        const pane = form.closest('[data-svc-pane]');
        if (!btn || btn.disabled) return;
        btn.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {Accept: 'application/json'},
                body: new FormData(form),
            });
            const result = await response.json().catch(() => null);
            if (!response.ok) {
                throw new Error(Object.values(result?.errors ?? {}).flat()[0] || result?.message || 'Chưa xóa được địa điểm. Vui lòng thử lại.');
            }
            row?.remove();
            pane?.dispatchEvent(new CustomEvent('svc-refresh-counts'));
            document.querySelectorAll('.cp-avatar-toast').forEach(node => node.remove());
            const toast = document.createElement('div');
            toast.className = 'cp-flash cp-avatar-toast';
            toast.setAttribute('role', 'status');
            toast.textContent = result?.message || 'Đã chuyển địa điểm vào thùng rác.';
            document.body.append(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity .3s ease';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 320);
            }, 4000);
        } catch (error) {
            btn.disabled = false;
            window.alert(error.message || 'Chưa xóa được địa điểm. Vui lòng thử lại.');
        }
    };

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', async event => {
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }
            event.preventDefault();
            const ok = await showConfirmDialog(form.dataset.confirm);
            if (!ok) return;
            if (form.closest('[data-svc-place-row]')) {
                await deletePlaceAjax(form);
            } else {
                form.dataset.confirmed = 'true';
                form.requestSubmit();
            }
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
                if (isPlace) button.setAttribute('aria-pressed', String(active));
                button.setAttribute('aria-label', `${active ? 'Tạm dừng' : 'Kích hoạt'} ${isPlace ? `địa điểm ${form.dataset.placeName}` : `dịch vụ ${form.dataset.serviceName}`}`);
                button.querySelector('[data-status-label]').textContent = active ? 'Hoạt động' : 'Tạm dừng';
                form.querySelector(`[name="${stateField}"]`).value = active ? '0' : '1';
                const row = form.closest('tr');
                if (row) {
                    row.querySelectorAll('[name="revision"]').forEach(input => { input.value = result.revision; });
                    if (isPlace) row.dataset.placeState = active ? 'active' : 'paused';
                } else {
                    form.querySelector('[name="revision"]').value = result.revision;
                }
                if (!isPlace && form.dataset.svcCatStatus) {
                    const id = form.dataset.svcCatStatus;
                    document.querySelector(`[data-svc-cat-dot="${id}"]`)?.classList.toggle('is-off', !active);
                    const sub = document.querySelector(`[data-svc-cat-sub="${id}"]`);
                    if (sub) sub.textContent = active ? 'Đang hoạt động' : 'Tạm dừng';
                }
                const pane = form.closest('[data-svc-pane]');
                if (pane) pane.dispatchEvent(new CustomEvent('svc-refresh-counts'));
            } catch (error) {
                feedback.textContent = error instanceof SyntaxError ? 'Phiên làm việc đã thay đổi. Vui lòng tải lại trang.' : error.message;
            } finally { button.disabled = false; button.removeAttribute('aria-busy'); }
        });
    });

    const svcWorkspace = document.querySelector('[data-svc-workspace]');
    if (svcWorkspace) {
        const catButtons = [...svcWorkspace.querySelectorAll('[data-svc-select]')];
        const panes = [...svcWorkspace.querySelectorAll('[data-svc-pane]')];
        const catSearch = svcWorkspace.querySelector('[data-svc-cat-search]');
        const catEmpty = svcWorkspace.querySelector('[data-svc-cat-empty]');

        const selectCategory = id => {
            catButtons.forEach(btn => {
                const active = btn.dataset.svcSelect === String(id);
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', String(active));
            });
            panes.forEach(pane => {
                pane.hidden = pane.dataset.svcPane !== String(id);
            });
            const url = new URL(location.href);
            url.searchParams.set('category_id', String(id));
            history.replaceState(null, '', url);
        };

        catButtons.forEach(btn => {
            btn.addEventListener('click', () => selectCategory(btn.dataset.svcSelect));
        });

        catSearch?.addEventListener('input', () => {
            const q = catSearch.value.trim().toLowerCase();
            let visible = 0;
            catButtons.forEach(btn => {
                const show = !q || (btn.dataset.svcCatName || '').includes(q);
                btn.hidden = !show;
                if (show) visible++;
            });
            if (catEmpty) catEmpty.hidden = visible > 0;
        });

        let sharedOrigin = null;
        let originPromise = null;
        const getSharedOrigin = () => {
            if (sharedOrigin) return Promise.resolve(sharedOrigin);
            if (originPromise) return originPromise;
            const fallbackOrigin = {lat: 9.934, lng: 106.345};
            originPromise = new Promise(resolve => {
                if (navigator.geolocation && window.isSecureContext) {
                    navigator.geolocation.getCurrentPosition(
                        pos => {
                            sharedOrigin = {lat: pos.coords.latitude, lng: pos.coords.longitude};
                            resolve(sharedOrigin);
                        },
                        () => {
                            sharedOrigin = fallbackOrigin;
                            resolve(sharedOrigin);
                        },
                        {enableHighAccuracy: true, timeout: 7000, maximumAge: 60000}
                    );
                } else {
                    sharedOrigin = fallbackOrigin;
                    resolve(sharedOrigin);
                }
            });
            return originPromise;
        };

        panes.forEach(pane => {
            const tbody = pane.querySelector('tbody');
            const rows = [...pane.querySelectorAll('[data-svc-place-row]')];
            const emptyRow = pane.querySelector('[data-svc-empty]');
            const searchInput = pane.querySelector('[data-svc-place-search]');
            const sortSelect = pane.querySelector('[data-svc-sort]');
            const tabs = [...pane.querySelectorAll('[data-svc-status-tab]')];
            let stateFilter = 'all';

            const haversineMeters = (lat1, lon1, lat2, lon2) => {
                const R = 6371000;
                const toRad = d => (d * Math.PI) / 180;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            };

            const formatDist = meters => meters < 1000 ? `${Math.round(meters)} m` : `${(meters / 1000).toFixed(1)} km`;

            const sortRows = (mode, origin) => {
                if (!tbody) return;
                const sorted = [...rows];
                if ((mode === 'nearest' || mode === 'farthest') && origin) {
                    sorted.sort((a, b) => {
                        const da = haversineMeters(origin.lat, origin.lng, Number(a.dataset.lat), Number(a.dataset.lng));
                        const db = haversineMeters(origin.lat, origin.lng, Number(b.dataset.lat), Number(b.dataset.lng));
                        return mode === 'nearest' ? da - db : db - da;
                    });
                    sorted.forEach(row => {
                        const badge = row.querySelector('[data-place-dist]');
                        if (badge) {
                            const d = haversineMeters(origin.lat, origin.lng, Number(row.dataset.lat), Number(row.dataset.lng));
                            badge.textContent = Number.isFinite(d) ? formatDist(d) : '';
                            badge.hidden = !Number.isFinite(d);
                        }
                    });
                } else {
                    sorted.sort((a, b) => (a.dataset.placeName || '').localeCompare(b.dataset.placeName || '', 'vi'));
                    sorted.forEach(row => {
                        const badge = row.querySelector('[data-place-dist]');
                        if (badge) badge.hidden = true;
                    });
                }
                sorted.forEach(row => tbody.insertBefore(row, emptyRow || null));
            };

            const ensureLocationAndSort = mode => {
                if (mode === 'name') {
                    sortRows('name', null);
                    return;
                }
                getSharedOrigin().then(origin => sortRows(mode, origin));
            };

            const updateCountsAndFilter = () => {
                const liveRows = rows.filter(r => r.isConnected);
                const activeCount = liveRows.filter(r => r.dataset.placeState === 'active').length;
                const pausedCount = liveRows.length - activeCount;
                const cntAll = pane.querySelector('[data-cnt-all]');
                const cntActive = pane.querySelector('[data-cnt-active]');
                const cntPaused = pane.querySelector('[data-cnt-paused]');
                if (cntAll) cntAll.textContent = String(liveRows.length);
                if (cntActive) cntActive.textContent = String(activeCount);
                if (cntPaused) cntPaused.textContent = String(pausedCount);

                const paneId = pane.dataset.svcPane;
                const sideBadge = svcWorkspace.querySelector(`[data-svc-select="${paneId}"] .cp-svc-cat-badge`);
                if (sideBadge) sideBadge.textContent = String(liveRows.length);
                const meta = pane.querySelector('.cp-svc-sel-meta');
                if (meta) meta.textContent = `${liveRows.length} địa điểm trực thuộc danh mục này`;

                const q = (searchInput?.value || '').trim().toLowerCase();
                let visible = 0;
                liveRows.forEach(row => {
                    const matchState = stateFilter === 'all' || row.dataset.placeState === stateFilter;
                    const matchQ = !q || (row.dataset.placeSearch || '').includes(q);
                    const show = matchState && matchQ;
                    row.hidden = !show;
                    if (show) visible++;
                });
                if (emptyRow) emptyRow.hidden = liveRows.length === 0 ? false : visible > 0;
                tabs.forEach(tab => tab.classList.toggle('is-active', tab.dataset.svcStatusTab === stateFilter));
            };

            const savedSort = localStorage.getItem('startmaps_svc_sort') || 'nearest';
            if (sortSelect) sortSelect.value = savedSort;

            sortSelect?.addEventListener('change', () => {
                localStorage.setItem('startmaps_svc_sort', sortSelect.value);
                ensureLocationAndSort(sortSelect.value);
            });
            ensureLocationAndSort(savedSort);
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    stateFilter = tab.dataset.svcStatusTab || 'all';
                    updateCountsAndFilter();
                });
            });
            searchInput?.addEventListener('input', updateCountsAndFilter);
            pane.addEventListener('svc-refresh-counts', updateCountsAndFilter);
        });
    }

    const trashWorkspace = document.querySelector('[data-trash-workspace]');
    if (trashWorkspace) {
        const searchInput = trashWorkspace.querySelector('[data-trash-search]');
        const rows = [...trashWorkspace.querySelectorAll('[data-trash-row]')];
        const emptyRow = trashWorkspace.querySelector('[data-trash-empty]');
        searchInput?.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach(row => {
                const show = !q || (row.dataset.trashSearchText || '').includes(q);
                row.hidden = !show;
                if (show) visible++;
            });
            if (emptyRow) emptyRow.hidden = rows.length === 0 ? false : visible > 0;
        });
    }

    const pfForm = document.querySelector('[data-pf-form]');
    if (pfForm) {
        const publicInput = pfForm.querySelector('[data-pf-public-input]');
        const publicToggle = pfForm.querySelector('[data-pf-public-toggle]');
        const publicLabel = pfForm.querySelector('[data-pf-public-label]');
        publicToggle?.addEventListener('click', () => {
            if (publicToggle.disabled) return;
            const next = publicInput.value !== '1';
            publicInput.value = next ? '1' : '0';
            publicToggle.classList.toggle('is-paused', !next);
            publicToggle.setAttribute('aria-checked', String(next));
            if (publicLabel) publicLabel.textContent = next ? 'Hoạt động' : 'Tạm dừng';
        });

        const latInput = document.getElementById('admin-latitude');
        const lngInput = document.getElementById('admin-longitude');
        const coordsEl = pfForm.querySelector('[data-pf-coords]');
        const syncCoords = () => {
            if (!coordsEl || !latInput || !lngInput) return;
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            coordsEl.textContent = Number.isFinite(lat) && Number.isFinite(lng)
                ? `${lat.toFixed(5)}, ${lng.toFixed(5)}`
                : 'Chưa chọn tọa độ';
        };
        if (latInput && lngInput && coordsEl) {
            latInput.addEventListener('change', syncCoords);
            lngInput.addEventListener('change', syncCoords);
            latInput.addEventListener('input', syncCoords);
            lngInput.addEventListener('input', syncCoords);
        }

        const galleryCountEl = pfForm.querySelector('[data-pf-gallery-count]');
        const updateGalleryCount = () => {
            if (!galleryCountEl) return;
            const kept = pfForm.querySelectorAll('[data-existing-photo] input:not(:checked)').length;
            const added = pfForm.querySelectorAll('[data-new-photos] .cp-place-gallery-item').length;
            galleryCountEl.textContent = `${kept + added} / 3 ảnh`;
        };
        pfForm.querySelectorAll('[data-pf-toggle-remove]').forEach(btn => {
            btn.addEventListener('click', () => {
                const tile = btn.closest('[data-existing-photo]');
                const checkbox = tile?.querySelector('input[type="checkbox"]');
                if (!checkbox) return;
                checkbox.checked = !checkbox.checked;
                tile.classList.toggle('is-removed', checkbox.checked);
                updateGalleryCount();
            });
        });
        const newPhotosHost = pfForm.querySelector('[data-new-photos]');
        if (newPhotosHost) {
            new MutationObserver(updateGalleryCount).observe(newPhotosHost, {childList: true});
        }
    }

    const catEditor = document.querySelector('[data-cat-editor]');
    if (catEditor) {
        const nameInput = catEditor.querySelector('[data-cat-name-input]');
        const slugInput = catEditor.querySelector('[data-cat-slug-input]');
        const previewName = catEditor.querySelector('[data-cat-preview-name]');
        const previewIco = catEditor.querySelector('[data-cat-preview-ico]');
        const avatarPreview = catEditor.querySelector('[data-avatar-preview]');
        const activeInput = catEditor.querySelector('[data-cat-active-input]');
        const activeToggle = catEditor.querySelector('[data-cat-active-toggle]');

        const toSlug = value => value
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/gi, 'd')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');

        slugInput?.addEventListener('input', () => {
            slugInput.dataset.slugEdited = slugInput.value.trim() ? 'true' : 'false';
        });

        nameInput?.addEventListener('input', () => {
            const val = nameInput.value.trim();
            if (previewName) previewName.textContent = val || 'Dịch vụ mới';
            if (slugInput && slugInput.dataset.slugEdited !== 'true') {
                slugInput.value = toSlug(val);
            }
        });

        activeToggle?.addEventListener('click', () => {
            const next = activeInput.value !== '1';
            activeInput.value = next ? '1' : '0';
            activeToggle.classList.toggle('is-off', !next);
            activeToggle.setAttribute('aria-checked', String(next));
        });

        if (avatarPreview && previewIco) {
            const syncPreviewAvatar = () => {
                const img = avatarPreview.querySelector('img');
                if (img) {
                    const clone = new Image();
                    clone.src = img.src;
                    clone.alt = '';
                    previewIco.replaceChildren(clone);
                }
            };
            new MutationObserver(syncPreviewAvatar).observe(avatarPreview, {childList: true, subtree: true, attributes: true});
        }
    }

    const accountsCard = document.querySelector('.cp-accounts-card');
    if (accountsCard && accountsCard.dataset.accountsHasPages !== 'true') {
        const tabs = [...accountsCard.querySelectorAll('[data-role-filter]')];
        const rows = [...accountsCard.querySelectorAll('tr[data-account-role]')];
        const emptyRow = accountsCard.querySelector('[data-accounts-empty]');
        const searchForm = accountsCard.querySelector('.cp-accounts-search');
        const searchInput = searchForm?.querySelector('input[name="q"]');
        let currentRole = tabs.find(tab => tab.classList.contains('is-active'))?.dataset.roleFilter || 'all';

        const applyFilter = () => {
            const query = (searchInput?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach(row => {
                const matchRole = currentRole === 'all' || row.dataset.accountRole === currentRole;
                const matchQuery = !query || (row.dataset.accountSearch || '').includes(query);
                const show = matchRole && matchQuery;
                row.hidden = !show;
                if (show) visible++;
            });
            if (emptyRow) emptyRow.hidden = visible > 0;
            tabs.forEach(tab => tab.classList.toggle('is-active', tab.dataset.roleFilter === currentRole));
            const url = new URL(location.href);
            if (currentRole === 'all') url.searchParams.delete('role'); else url.searchParams.set('role', currentRole);
            if (!query) url.searchParams.delete('q'); else url.searchParams.set('q', query);
            history.replaceState(null, '', url);
        };

        tabs.forEach(tab => {
            tab.addEventListener('click', event => {
                event.preventDefault();
                currentRole = tab.dataset.roleFilter || 'all';
                applyFilter();
            });
        });
        searchForm?.addEventListener('submit', event => {
            event.preventDefault();
            applyFilter();
        });
        searchInput?.addEventListener('input', applyFilter);
    }

    document.querySelectorAll('[data-copy-text]').forEach(button => {
        button.addEventListener('click', async () => {
            const text = button.dataset.copyText || '';
            try {
                await navigator.clipboard.writeText(text);
                button.classList.add('is-copied');
                button.title = 'Đã sao chép!';
                setTimeout(() => {
                    button.classList.remove('is-copied');
                    button.title = 'Sao chép email';
                }, 1800);
            } catch {
                // Ignore clipboard errors in restricted contexts.
            }
        });
    });

}
