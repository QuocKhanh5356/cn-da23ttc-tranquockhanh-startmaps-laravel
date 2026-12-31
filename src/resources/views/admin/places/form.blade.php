@extends('admin.layout')
@section('title', ($place->exists ? 'Sửa địa điểm' : 'Thêm địa điểm').' | StartMaps')
@section('page', 'admin-place-form')
@section('admin-title', $place->exists ? 'Chỉnh sửa địa điểm' : 'Thêm địa điểm mới')
@section('hide-admin-heading', '1')
@section('admin-content')
@php
    $avatar = $place->images->firstWhere('sort_order', 0);
    $gallery = $place->images->filter(fn ($image) => $image->sort_order > 0);
    $isPublic = (!$place->exists || $place->status === 'approved') && old('is_public', $place->exists ? $place->is_public : true);
    $canTogglePublic = !$place->exists || $place->status === 'approved';
    $latVal = old('latitude', $place->exists ? $place->latitude : '');
    $lngVal = old('longitude', $place->exists ? $place->longitude : '');
    $selectedCategory = $categories->firstWhere('id', $place->category_id);
    $coordsText = ($latVal !== '' && $lngVal !== '')
        ? number_format((float) $latVal, 5).', '.number_format((float) $lngVal, 5)
        : 'Chưa chọn tọa độ';
@endphp
<form
    method="POST"
    action="{{ $place->exists ? route('admin.places.update', $place) : route('admin.places.store') }}"
    enctype="multipart/form-data"
    id="admin-place-form"
    class="cp-pf-card"
    data-place-editor
    data-pf-form
>
    @csrf
    <input type="hidden" name="return_to" value="{{ old('return_to', $returnUrl ?? route('admin.categories.index', ['category_id' => $place->category_id], false)) }}">
    @if ($place->exists)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
        <input type="hidden" name="image_revision" value="{{ $imageRevision }}">
    @endif
    <input type="hidden" name="photo_editor" value="1">
    <input type="hidden" name="is_public" value="{{ $isPublic ? '1' : '0' }}" data-pf-public-input>

    <header class="cp-pf-head">
        <div class="cp-pf-head-left">
            <div>
                <div class="cp-pf-head-title-row">
                    <h1>{{ $place->exists ? 'Chỉnh sửa địa điểm' : 'Thêm địa điểm mới' }}</h1>
                    <button
                        type="button"
                        @class(['cp-pf-toggle-pill', 'is-paused' => !$isPublic])
                        role="switch"
                        aria-checked="{{ $isPublic ? 'true' : 'false' }}"
                        aria-label="Trạng thái công khai địa điểm"
                        data-pf-public-toggle
                        @disabled(!$canTogglePublic)
                        title="{{ $canTogglePublic ? 'Nhấn để bật/tắt hiển thị địa điểm' : 'Cần duyệt địa điểm trước khi kích hoạt' }}"
                    >
                        <span class="cp-pf-switch-track" aria-hidden="true"></span>
                        <span data-pf-public-label>{{ $isPublic ? 'Hoạt động' : 'Tạm dừng' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div class="cp-pf-body">
        {{-- Cột trái: Thông tin & Bản đồ --}}
        <section class="cp-pf-col-left">
            <div class="cp-pf-sec-label">Thông tin địa điểm</div>

            <div class="cp-pf-field">
                <label for="name">Tên địa điểm <span class="req">*</span></label>
                <input id="name" name="name" value="{{ old('name', $place->name) }}" minlength="2" maxlength="200" required placeholder="Nhập tên địa điểm">
            </div>

            <div class="cp-pf-row-address">
                <div class="cp-pf-field">
                    <label for="address">Địa chỉ <span class="req">*</span></label>
                    <input id="address" name="address" value="{{ old('address', $place->address) }}" maxlength="500" required placeholder="Chọn vị trí trên bản đồ hoặc nhập địa chỉ" data-map-address-url="{{ route('map.address', absolute: false) }}" aria-describedby="admin-address-status">
                    <p id="admin-address-status" class="cp-pf-address-status" role="status"></p>
                </div>
                <div class="cp-pf-field">
                    @if ($place->exists)
                        <span class="cp-pf-label-text">Dịch vụ</span>
                        <input type="hidden" name="category_id" value="{{ $place->category_id }}">
                        <div class="cp-pf-svc-pill">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7l11 11-7 7L3 10V3Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>
                            <span>{{ $selectedCategory?->name }}</span>
                        </div>
                    @else
                        <label for="category_id">Dịch vụ <span class="req">*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Chọn dịch vụ</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $place->category_id) === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' — đã tắt' }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <div class="cp-pf-row-equal">
                <div class="cp-pf-field">
                    <label for="phone">Số điện thoại</label>
                    <input type="tel" id="phone" name="phone" inputmode="tel" autocomplete="tel" maxlength="30" value="{{ old('phone', $place->thong_tin_bo_sung['phone'] ?? '') }}" placeholder="Nhập số điện thoại">
                </div>
                <div class="cp-pf-field">
                    <span class="cp-pf-label-text">Tọa độ GPS</span>
                    <div class="cp-pf-coords" data-pf-coords>{{ $coordsText }}</div>
                </div>
            </div>

            <div class="cp-pf-field cp-pf-map-field">
                <label for="admin-place-map">Vị trí trên bản đồ <span class="req">*</span></label>
                <p class="cp-pf-map-hint">Nhấn lên bản đồ hoặc kéo ghim đỏ để cập nhật vị trí và địa chỉ tự động.</p>
                <input type="hidden" name="latitude" id="admin-latitude" value="{{ $latVal }}">
                <input type="hidden" name="longitude" id="admin-longitude" value="{{ $lngVal }}">
                <div id="admin-map-warning" class="cp-map-warning" role="status" hidden>Bản đồ chưa tải được. Kiểm tra kết nối trước khi chọn vị trí.</div>
                <div class="cp-pf-map-wrap">
                    <div id="admin-place-map" aria-label="Chọn vị trí địa điểm. Nhấn Enter để đặt ghim tại tâm bản đồ." tabindex="0" data-hide-zoom-control></div>
                </div>
                <p id="admin-location-status" class="cp-admin-map-status cp-pf-map-status" role="status">Đang chuẩn bị bản đồ…</p>
                <noscript><p class="cp-form-errors">Bật JavaScript để chọn vị trí và chỉnh ảnh.</p></noscript>
            </div>
        </section>

        {{-- Cột phải: Ảnh đại diện & Ảnh bổ sung --}}
        <aside id="place-photos" class="cp-pf-col-right">
            <div class="cp-pf-sec-label">Ảnh đại diện</div>
            <div class="cp-pf-upload-zone">
                <div class="cp-place-avatar-preview cp-pf-avatar-circle" data-avatar-preview>
                    @if ($avatar)
                        <img src="{{ route('place-images.show', $avatar) }}" alt="Ảnh đại diện {{ $place->name }}" width="116" height="116">
                    @else
                        <span>Chưa có ảnh</span>
                    @endif
                </div>
                <div class="cp-pf-avatar-actions">
                    <label class="cp-pf-btn-sm is-teal" for="place-avatar-picker">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        {{ $avatar ? 'Đổi ảnh' : 'Chọn ảnh' }}
                    </label>
                    <button type="button" class="cp-pf-btn-sm" data-crop-avatar @disabled(!$avatar)>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
                        Chỉnh góc
                    </button>
                </div>
                <input id="place-avatar-picker" type="file" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-avatar-picker>
                <input type="file" name="avatar" hidden data-avatar-file>
            </div>

            <div class="cp-pf-gallery-box">
                <div class="cp-pf-sec-label">
                    <span>Ảnh bổ sung</span>
                    <span class="cp-pf-sec-count" data-pf-gallery-count>{{ $gallery->count() }} / 3 ảnh</span>
                </div>
                <div class="cp-pf-gallery-grid">
                    @foreach ($gallery as $photo)
                        @php($markedRemove = in_array($photo->id, old('remove_images', [])))
                        <div @class(['cp-place-gallery-item', 'cp-pf-gallery-item', 'is-removed' => $markedRemove]) data-existing-photo>
                            <img src="{{ route('place-images.show', $photo) }}" alt="Ảnh bổ sung của {{ $place->name }}" width="150" height="150">
                            <input type="checkbox" name="remove_images[]" value="{{ $photo->id }}" class="visually-hidden" @checked($markedRemove)>
                            <button type="button" class="cp-pf-g-remove" data-pf-toggle-remove aria-label="Bỏ ảnh" title="Bỏ ảnh">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                            <button type="button" class="cp-pf-g-crop" data-crop-existing>Chỉnh góc</button>
                            <button type="button" class="cp-pf-g-restore" data-pf-toggle-remove aria-label="Khôi phục ảnh">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                Khôi phục
                            </button>
                        </div>
                    @endforeach
                    <div class="cp-place-new-photos cp-pf-new-photos" data-new-photos></div>
                    <label class="cp-pf-g-add" for="supplemental-photos">
                        <span class="plus" aria-hidden="true">+</span>
                        <span>Thêm ảnh</span>
                    </label>
                </div>
                <input id="supplemental-photos" class="visually-hidden" type="file" accept="image/jpeg,image/png,image/webp" multiple data-gallery-picker>
                <input type="file" name="images[]" multiple hidden data-gallery-files>
                <p class="cp-place-photo-feedback cp-pf-feedback" role="status" data-photo-feedback></p>
            </div>
        </aside>
    </div>

    <footer class="cp-pf-foot">
        <a href="{{ route('admin.categories.index', ['category_id' => $place->category_id]) }}" class="cp-pf-btn is-cancel" data-place-back>Hủy</a>
        <button type="submit" class="cp-pf-btn is-save">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            {{ $place->exists ? 'Lưu thay đổi' : 'Thêm địa điểm' }}
        </button>
    </footer>
</form>
@include('admin.partials.image-crop')
@endsection
