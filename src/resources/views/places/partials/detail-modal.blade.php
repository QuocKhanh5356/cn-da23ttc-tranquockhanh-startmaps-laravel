<section class="cp-place-detail-panel cp-detail-profile" id="place-modal" aria-labelledby="place-modal-title" hidden>
    <div class="cp-detail-inner">
        <div class="modal-header"><h2 class="visually-hidden" id="place-modal-title">Thông tin địa điểm</h2><button type="button" class="cp-detail-back" data-close-detail>← Quay lại danh sách</button></div>
        <p id="detail-loading" class="cp-api-loading" role="status" hidden>Đang tải thông tin mới nhất…</p>
        <div id="detail-error" class="cp-api-error" role="alert" hidden><p id="detail-error-message"></p><button type="button" id="detail-retry" class="cp-api-link">Thử tải lại</button></div>
        <div class="cp-detail-cover-wrap">
            <div id="detail-cover" class="cp-detail-cover"><span class="cp-detail-cover-empty">Chưa có ảnh địa điểm</span></div>
        </div>
        <div class="cp-detail-title-group">
            <h3 id="detail-name" class="cp-detail-name"></h3>
            <div class="cp-detail-subtitle"><span id="detail-rating">Chưa có bài đánh giá</span></div>
        </div>
        <div class="cp-detail-intro">
            <div class="cp-detail-quick-actions">
                <button type="button" id="detail-directions" class="cp-detail-action is-primary"><span aria-hidden="true">↱</span>Chỉ đường</button>
                @auth('web')
                    <form id="detail-save-form" method="POST" data-url="{{ route('account.saved.store', ['place' => '__PLACE__'], false) }}" hidden>@csrf<button type="submit" class="cp-detail-action"><span aria-hidden="true">♧</span><strong class="cp-save-label">Lưu địa điểm</strong></button></form>
                @else
                    <a href="{{ route('login') }}" class="cp-detail-action"><span aria-hidden="true">♧</span>Đăng nhập để lưu</a>
                @endauth
                <button type="button" id="detail-share" class="cp-detail-action"><span aria-hidden="true">↗</span>Chia sẻ</button>
            </div>
            <p id="detail-action-status" class="cp-detail-action-status" role="status" hidden></p>
        </div>
        <nav class="cp-detail-tabs" role="tablist" aria-label="Các phần thông tin địa điểm">
            <button id="tab-detail-hotline" type="button" role="tab" aria-controls="detail-hotline" aria-selected="true" data-detail-section="detail-hotline" aria-pressed="true">Tổng quan</button>
            <button id="tab-detail-photos" type="button" role="tab" aria-controls="detail-photos" aria-selected="false" tabindex="-1" data-detail-section="detail-photos" aria-pressed="false">Ảnh</button>
            <button id="tab-detail-reviews" type="button" role="tab" aria-controls="detail-reviews" aria-selected="false" tabindex="-1" data-detail-section="detail-reviews" aria-pressed="false">Đánh giá</button>
        </nav>
        <section id="detail-hotline" class="cp-detail-section" role="tabpanel" aria-labelledby="tab-detail-hotline">
            <div class="cp-detail-info-row">
                <span class="cp-detail-info-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span>
                <p id="detail-address" class="cp-address cp-detail-info-text"></p>
                <button type="button" id="detail-copy-address" class="cp-detail-copy-btn" aria-label="Sao chép địa chỉ" title="Sao chép địa chỉ">
                    <svg class="cp-icon-copy" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    <svg class="cp-icon-check" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                </button>
            </div>
            <div class="cp-detail-info-row">
                <span class="cp-detail-info-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 3 4 4-2 3a17 17 0 0 0 7 7l3-2 4 4c-1 3-4 3-6 2C8 18 3 13 2 7c0-2 1-4 3-4Z"/></svg></span>
                <span class="cp-detail-info-text"><span class="cp-detail-info-label">Hotline:</span> <a id="detail-phone" class="cp-detail-phone-link" hidden></a><span id="detail-phone-empty" class="cp-detail-phone-empty">Chưa có số điện thoại</span></span>
                <button type="button" id="detail-copy-phone" class="cp-detail-copy-btn" aria-label="Sao chép số điện thoại" title="Sao chép số điện thoại" hidden>
                    <svg class="cp-icon-copy" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    <svg class="cp-icon-check" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                </button>
            </div>
        </section>
        <section id="detail-photos" class="cp-detail-section" role="tabpanel" aria-labelledby="tab-detail-photos" hidden>
            <div class="cp-detail-section-title"><h4 id="detail-photos-title">Ảnh địa điểm</h4><span id="detail-photo-count">0 ảnh</span></div>
            <div id="detail-images" class="cp-image-gallery"></div>
            <p id="detail-photos-empty" class="cp-detail-empty">Chưa có ảnh thực tế được xác minh cho địa điểm này.</p>
        </section>
        <section id="detail-reviews" class="cp-detail-section" role="tabpanel" aria-labelledby="tab-detail-reviews" hidden>
            <h4 id="detail-reviews-title">Đánh giá</h4>
            <div class="cp-user-reviews" id="user-reviews" data-url="{{ route('place-reviews.index', ['place' => '__PLACE__'], false) }}">
                <div id="user-review-summary" class="cp-user-review-summary" aria-live="polite"></div>
                @auth('web')
                <form id="place-review-form" class="cp-user-review-form">
                    <h5 id="user-review-form-title">Đánh giá của bạn</h5>
                    <fieldset class="cp-review-star-picker"><legend class="visually-hidden">Chọn từ 1 đến 5 sao</legend>
                        @for($star = 1; $star <= 5; $star++)
                        <input type="radio" name="rating" id="place-review-star-{{ $star }}" value="{{ $star }}" required><label for="place-review-star-{{ $star }}" title="{{ $star }} sao"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z"/></svg><span class="visually-hidden">{{ $star }} sao</span></label>
                        @endfor
                    </fieldset>
                    <span id="user-review-star-label">Chọn số sao</span>
                    <label for="place-review-comment">Nhận xét <span>(không bắt buộc)</span></label><textarea id="place-review-comment" name="comment" maxlength="2000" rows="3" placeholder="Chia sẻ trải nghiệm của bạn"></textarea>
                    <button type="submit" id="user-review-submit">Gửi đánh giá</button>
                </form>
                @else
                <a href="{{ route('login') }}" class="cp-user-review-login">Đăng nhập để đánh giá</a>
                @endauth
                <p id="user-review-feedback" role="status" hidden></p><button type="button" id="user-review-retry" hidden>Thử lại</button>
                <div id="user-review-list"></div>
                <nav id="user-review-pagination" aria-label="Trang đánh giá" hidden><button type="button" id="user-review-prev">‹ Trước</button><span id="user-review-page"></span><button type="button" id="user-review-next">Sau ›</button></nav>
            </div>
        </section>
    </div>
</section>
