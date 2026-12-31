@extends('contributions.layout')
@section('title', 'Gửi đề xuất địa điểm | StartMaps')
@section('compact-proposal', 'true')
@section('proposal-title', 'Bạn biết một nơi hữu ích?')
@section('proposal-description', 'Chia sẻ thông tin và vị trí. Admin sẽ kiểm tra trước khi hiển thị cho cộng đồng.')
@section('proposal-content')
@if ($categories->isEmpty())
<section class="cp-admin-card"><h2>Chưa có loại tiện ích để nhận đề xuất</h2><p>Vui lòng quay lại sau khi admin bổ sung danh mục.</p></section>
@else
<div class="cp-proposal-page-head">
    <a class="cp-submission-back" href="{{ route('proposals.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 6-6m-6 6 6 6"/></svg><span>Quay lại</span></a>
</div>
<form method="POST" action="{{ route('proposals.store') }}" enctype="multipart/form-data" class="cp-admin-form" id="proposal-form">
    @csrf
    <section class="cp-admin-card cp-proposal-information">
        <h2>Thông tin địa điểm</h2>
        <div class="cp-admin-form-grid">
            <div class="cp-admin-field"><label for="name">Tên địa điểm <span>*</span></label><input id="name" name="name" value="{{ old('name') }}" placeholder="VD: Quán Cà Phê Mây" minlength="2" maxlength="200" required autofocus></div>
            <div class="cp-admin-field"><label for="category_id">Dịch vụ <span>*</span></label><select id="category_id" name="category_id" required><option value="">Chọn loại dịch vụ...</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="cp-admin-field cp-admin-span">
                <div class="cp-field-label-row">
                    <label for="address">Địa chỉ <span>*</span></label>
                    <button type="button" class="cp-address-from-map" id="proposal-fill-address">Lấy từ bản đồ</button>
                </div>
                <input id="address" name="address" value="{{ old('address') }}" placeholder="Nhập địa chỉ chính xác..." maxlength="500" required>
            </div>
            <div class="cp-admin-field cp-admin-span"><label for="phone">Số điện thoại</label><input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" value="{{ old('phone') }}" placeholder="09xx xxx xxx"></div>
        </div>
    </section>
    <section class="cp-admin-card cp-proposal-location">
        <div class="cp-admin-map-heading"><div><h2>Chọn vị trí <span>*</span></h2><p>Chạm bản đồ hoặc kéo ghim đến đúng vị trí địa điểm.</p></div></div>
        <input type="hidden" name="latitude" id="admin-latitude" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" id="admin-longitude" value="{{ old('longitude') }}">
        <div id="admin-map-warning" class="cp-map-warning" role="status" hidden>Bản đồ nền chưa tải được. Kiểm tra kết nối trước khi chọn vị trí.</div>
        <div class="cp-proposal-map-box">
            <div id="admin-place-map" aria-label="Chọn vị trí đề xuất" tabindex="0"></div>
            <div class="cp-proposal-map-tools">
                <button class="cp-map-pill-btn" id="proposal-locate" type="button">Vị trí của tôi</button>
                <button class="cp-map-pill-btn" id="choose-map-center" type="button" hidden>Đặt ghim ở giữa</button>
            </div>
        </div>
        <p id="admin-location-status" class="cp-admin-map-status" role="status">Đang chuẩn bị bản đồ…</p>
        <noscript><p>Bật JavaScript để chọn vị trí trên bản đồ.</p></noscript>
        <div class="cp-proposal-save"><a class="cp-admin-btn cp-admin-btn-light" href="{{ route('proposals.index') }}">Hủy</a><button type="submit" class="cp-admin-btn" id="proposal-submit">Gửi đóng góp</button></div>
    </section>
    <section class="cp-admin-card cp-proposal-photos">
        <h2>Ảnh địa điểm</h2>
        <div class="cp-dropzone" id="proposal-dropzone" tabindex="0" role="button" aria-label="Chọn hoặc kéo thả ảnh địa điểm">
            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="images-status" class="cp-dropzone-input">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <strong>Kéo thả hoặc nhấn để chọn</strong>
            <span>Tối đa 3 ảnh · JPG, PNG, WebP (≤ 2MB)</span>
        </div>
        <p id="images-status" class="cp-dropzone-error" role="status" hidden></p>
        <div id="image-previews" class="cp-dropzone-previews" aria-label="Ảnh đã chọn"></div>
        @if ($errors->any())<p class="cp-admin-help">Nếu có lỗi, hãy chọn lại ảnh trước khi gửi. Trình duyệt không giữ tệp tải lên.</p>@endif
    </section>
</form>
@endif
@endsection
