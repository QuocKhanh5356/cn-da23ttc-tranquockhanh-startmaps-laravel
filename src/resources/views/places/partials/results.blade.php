<section class="cp-results" aria-labelledby="results-heading" hidden>
    <div class="cp-list-heading cp-nearby-header">
        <h2 id="results-heading">Kết quả tìm kiếm <span id="result-count" role="status" aria-live="polite">0</span></h2>
        <button type="button" id="toggle-results-filters" class="cp-filter-toggle-btn" aria-expanded="false" aria-controls="results-filters-panel" aria-label="Bộ lọc" title="Bộ lọc">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M18 6h2M14 4v4M4 12h4M12 12h8M8 10v4M4 18h10M18 18h2M14 16v4"/></svg>
        </button>
    </div>
    <div id="results-filters-panel" class="cp-services-filters" role="group" aria-label="Bộ lọc nhanh" hidden>
        <button type="button" class="cp-filter-pill" data-radius="1000" aria-pressed="false">1 km</button>
        <button type="button" class="cp-filter-pill" data-radius="3000" aria-pressed="false">3 km</button>
        <button type="button" class="cp-filter-pill" data-radius="5000" aria-pressed="false">5 km</button>
        <span class="cp-filter-divider" aria-hidden="true"></span>
        <div class="cp-star-dropdown" id="star-dropdown">
            <button type="button" id="filter-min-rating-btn" class="cp-filter-pill cp-filter-star-btn" aria-expanded="false" aria-haspopup="listbox" aria-label="Lọc theo số sao">
                <svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>
                <span id="filter-min-rating-label">Tất cả</span>
                <svg class="cp-star-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div id="filter-min-rating-menu" class="cp-star-menu" role="listbox" hidden>
                <button type="button" class="cp-star-option is-selected" role="option" aria-selected="true" data-rating="0"><svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>Tất cả</button>
                <button type="button" class="cp-star-option" role="option" aria-selected="false" data-rating="4.5"><svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>4.5+ sao</button>
                <button type="button" class="cp-star-option" role="option" aria-selected="false" data-rating="4"><svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>4.0+ sao</button>
                <button type="button" class="cp-star-option" role="option" aria-selected="false" data-rating="3"><svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>3.0+ sao</button>
                <button type="button" class="cp-star-option" role="option" aria-selected="false" data-rating="2"><svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>2.0+ sao</button>
                <button type="button" class="cp-star-option" role="option" aria-selected="false" data-rating="1"><svg class="cp-star-gold-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg>1.0+ sao</button>
            </div>
        </div>
    </div>
    <p id="active-filters" class="visually-hidden">Hãy chọn loại tiện ích để xem địa điểm.</p>
    <p id="list-note" class="visually-hidden">Đang tải</p>
    <div id="place-results-body" aria-busy="true">
        <p id="places-loading" class="cp-api-loading" role="status">Đang tải địa điểm từ hệ thống…</p>
        <div id="places-error" class="cp-api-error" role="alert" hidden>
            <h3>Chưa tải được địa điểm</h3>
            <p id="places-error-message"></p>
            <button type="button" id="retry-places" class="btn cp-btn-primary">Thử lại</button>
        </div>
        <div id="place-list" class="cp-place-grid"></div>
        <div id="empty-state" class="cp-empty-state" hidden>
            <span aria-hidden="true">⌕</span><h3>Chưa có địa điểm phù hợp</h3>
            <p>Thử từ khóa khác hoặc đặt lại bộ lọc.</p>
            <button type="button" id="empty-reset" class="btn cp-btn-primary">Đặt lại bộ lọc</button>
        </div>
    </div>
    <nav id="places-pagination" class="cp-api-pagination" aria-label="Phân trang địa điểm" hidden>
        <button type="button" id="previous-page" disabled aria-label="Trang trước"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
        <span id="page-label" aria-live="polite"></span>
        <button type="button" id="next-page" disabled aria-label="Trang sau"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
    </nav>
    <noscript><p class="alert alert-warning">Vui lòng bật JavaScript để sử dụng bản đồ và bộ lọc.</p></noscript>
</section>
