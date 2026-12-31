@extends('layouts.app')
@section('content')
<main class="cp-map-app cp-explore-page @hasSection('personal-panel') has-personal-panel @else panel-collapsed @endif" id="main-content">
    <h1 class="visually-hidden">Bản đồ tiện ích StartMaps khu vực Trà Vinh</h1>
    <div id="explore" class="cp-map-workspace">
        @include('places.partials.map')
        <div class="cp-floating-search">
            <form id="place-search-form" class="cp-map-search" role="search">
                <label class="visually-hidden" for="place-query">Tìm tên địa điểm hoặc địa chỉ</label>
                <input id="place-query" name="q" type="search" maxlength="200" placeholder="Tìm trên StartMaps…" autocomplete="off">
                <button type="button" id="clear-place-query" class="cp-search-clear" aria-label="Xóa từ khóa tìm kiếm" hidden><svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                <button type="submit" aria-label="Tìm địa điểm"><svg viewBox="0 0 24 24"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 5 5"/></svg></button>
                <button type="button" id="open-results" aria-label="Chỉ đường" aria-expanded="false" aria-controls="map-sidebar"><svg class="cp-directions-logo" viewBox="0 0 24 24" aria-hidden="true"><path d="M10.6 1.8a2 2 0 0 1 2.8 0l8.8 8.8a2 2 0 0 1 0 2.8l-8.8 8.8a2 2 0 0 1-2.8 0l-8.8-8.8a2 2 0 0 1 0-2.8z"/><path d="M8.5 16.5v-4.2a2.2 2.2 0 0 1 2.2-2.2h5.1m-2.7-2.8 3.1 2.8-3.1 2.8"/></svg></button>
            </form>
        </div>
        <aside id="map-sidebar" class="cp-map-sidebar" aria-label="Thông tin địa điểm">
            <button id="sheet-size" type="button" class="cp-sheet-handle" aria-label="Mở rộng bảng thông tin" aria-expanded="false"><span></span></button>
            <div class="cp-sidebar-heading"><strong id="sidebar-title">@hasSection('personal-panel') @yield('panel-title') @else Khám phá Trà Vinh @endif</strong><button id="collapse-detail-sheet" type="button" class="cp-detail-collapse-btn" aria-label="Thu gọn xuống để xem bản đồ" aria-expanded="true" title="Thu gọn / Mở rộng"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button><button id="close-sidebar" type="button" aria-label="Thu gọn bảng thông tin"><svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button></div>
            <section id="directions-panel" class="cp-directions-panel" aria-label="Chỉ đường" hidden>
                <div id="directions-card-header" class="cp-directions-card-header"><span>Tìm đường &amp; địa điểm</span></div>
                <form id="directions-form">
                    <div class="cp-direction-fields">
                        <span class="cp-origin-dot" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8" fill="white" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3.5" fill="currentColor"/></svg></span><label class="visually-hidden" for="direction-origin">Điểm xuất phát</label><input id="direction-origin" value="Vị trí của bạn" placeholder="Chọn điểm xuất phát" maxlength="200" autocomplete="off">
                        <span class="cp-destination-dot" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 22s7.5-7.4 7.5-13a7.5 7.5 0 1 0-15 0C4.5 14.6 12 22 12 22Z" fill="currentColor"/><circle cx="12" cy="9" r="3" fill="white"/></svg></span><label class="visually-hidden" for="direction-destination">Điểm đến</label><input id="direction-destination" placeholder="Chọn điểm đến hoặc nhấp bản đồ" maxlength="200" autocomplete="off">
                        <button type="submit" id="direction-search" aria-label="Tìm điểm đến" title="Tìm điểm đến"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 5 5"/></svg></button>
                        <button type="button" id="swap-directions" aria-label="Đổi điểm đi và điểm đến" title="Đổi chiều"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 19V5m0 0-3.5 3.5M8 5l3.5 3.5" stroke="#0f172a"/><path d="M16 5v14m0 0-3.5-3.5M16 19l3.5-3.5" stroke="#0f172a"/></svg></button>
                    </div>
                </form>
                <p id="direction-status" class="cp-direction-status" role="status" hidden></p>
                <div id="direction-results"></div>
                <section id="route-panel" class="cp-route-panel" aria-label="Thông báo tìm đường" hidden>
                    <p id="route-message" role="status"></p>
                    <div class="cp-route-actions"><button type="button" id="route-retry" hidden>Thử tìm lại đường</button></div>
                </section>
            </section>
            @hasSection('personal-panel')<div id="personal-panel">@yield('personal-panel')</div>@endif
            @include('places.partials.detail-modal')
        </aside>
        <button type="button" id="toggle-directions-panel" class="cp-panel-edge" aria-label="Tạm thu bảng chỉ đường" aria-expanded="true" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 7-5 5 5 5"/></svg></button>
        <section id="community-panel" class="cp-service-menu cp-community-panel" aria-labelledby="community-title" hidden>
            <button id="community-sheet-handle" type="button" class="cp-sheet-handle cp-services-sheet-handle" aria-label="Mở rộng hoặc thu gọn bảng" aria-expanded="false"><span></span></button>
            <div class="cp-service-menu-heading"><h2 id="community-title">Đã lưu</h2><svg class="cp-services-watermark" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s7.5-7.4 7.5-13a7.5 7.5 0 1 0-15 0C4.5 14.6 12 22 12 22Z"/><circle cx="12" cy="9" r="2.8"/></svg><button id="close-community" type="button" aria-label="Đóng bảng"><svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
            <div id="community-content" aria-live="polite"></div>
        </section>
        <section id="services-panel" class="cp-service-menu" aria-labelledby="services-title" hidden>
            <button id="services-sheet-handle" type="button" class="cp-sheet-handle cp-services-sheet-handle" aria-label="Mở rộng hoặc thu gọn bảng dịch vụ" aria-expanded="false"><span></span></button>
            <div class="cp-service-menu-heading cp-services-header">
                <div class="cp-services-title-wrap">
                    <h2 id="services-title">Dịch vụ</h2>
                </div>
                <svg class="cp-services-watermark" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s7.5-7.4 7.5-13a7.5 7.5 0 1 0-15 0C4.5 14.6 12 22 12 22Z"/><circle cx="12" cy="9" r="2.8"/></svg>
                <button id="close-services" type="button" aria-label="Đóng bảng dịch vụ"><svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="cp-services-body">
                <div id="category-chips" class="cp-category-chips"></div>
                <span id="category-source" role="status">Đang tải danh mục…</span>
                <button type="button" id="retry-categories" hidden>Thử tải lại danh mục</button>
                <select id="place-category" aria-label="Loại tiện ích" disabled hidden><option value="">Trống</option></select>
                <div id="search-panel">
                    @include('places.partials.results')
                </div>
            </div>
        </section>
    </div>
</main>
@endsection
