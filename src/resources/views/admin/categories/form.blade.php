@extends('admin.layout')
@section('title', ($category->exists ? 'Sửa dịch vụ' : 'Thêm dịch vụ').' | StartMaps')
@section('page', 'admin-category-form')
@section('admin-title', $category->exists ? 'Chỉnh sửa dịch vụ' : 'Thêm dịch vụ mới')
@section('hide-admin-heading', '1')
@section('admin-content')
@php
    $isActive = (bool) old('is_active', $category->exists ? $category->is_active : true);
    $currentName = old('name', $category->name);
    $currentSlug = old('slug', $category->slug);
@endphp
<form
    method="POST"
    action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
    enctype="multipart/form-data"
    class="cp-cat-form-card"
    data-place-editor
    data-cat-editor
>
    @csrf
    @if ($category->exists)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    @endif

    <header class="cp-cat-form-head">
        <div class="cp-cat-form-head-left">
            <span class="cp-cat-form-head-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M3 3h8l10 10-8 8L3 11V3Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>
            </span>
            <div>
                <h1>{{ $category->exists ? 'Chỉnh sửa dịch vụ' : 'Thêm dịch vụ mới' }}</h1>
                <p>Dịch vụ và ảnh đại diện sẽ dùng chung trong Quản lý và Bản đồ</p>
            </div>
        </div>
    </header>

    <div class="cp-cat-form-body">
        {{-- Cột trái: Thông tin cơ bản --}}
        <section class="cp-cat-form-col">
            <div class="cp-cat-form-sec-label">Thông tin cơ bản</div>

            <div class="cp-cat-field">
                <label for="name">Tên dịch vụ <span class="req">*</span></label>
                <input
                    id="name"
                    name="name"
                    value="{{ $currentName }}"
                    minlength="2"
                    maxlength="100"
                    placeholder="Nhập tên dịch vụ"
                    required
                    autofocus
                    data-cat-name-input
                >
            </div>

            <div class="cp-cat-field">
                <label for="slug">Mã dịch vụ</label>
                <div class="cp-cat-slug-group">
                    <span class="cp-cat-slug-prefix">/dich-vu/</span>
                    <input
                        id="slug"
                        name="slug"
                        value="{{ $currentSlug }}"
                        maxlength="120"
                        data-cat-slug-input
                        data-slug-edited="{{ $currentSlug ? 'true' : 'false' }}"
                    >
                </div>
                <span class="cp-cat-field-help">Tự động tạo từ tên dịch vụ nếu để trống.</span>
            </div>

            <div class="cp-cat-status-box">
                <div>
                    <strong>Trạng thái hoạt động</strong>
                    <span>Hiển thị ngay trên bản đồ và trang tra cứu</span>
                </div>
                <input type="hidden" name="is_active" value="{{ $isActive ? '1' : '0' }}" data-cat-active-input>
                <button
                    type="button"
                    class="cp-cat-switch {{ $isActive ? '' : 'is-off' }}"
                    role="switch"
                    aria-checked="{{ $isActive ? 'true' : 'false' }}"
                    aria-label="Trạng thái hoạt động dịch vụ"
                    data-cat-active-toggle
                ></button>
            </div>
        </section>

        {{-- Cột phải: Ảnh đại diện & Live Preview --}}
        <section class="cp-cat-form-col is-media">
            <div class="cp-cat-form-sec-label">Ảnh đại diện dịch vụ</div>

            <div class="cp-cat-upload-zone">
                <div class="cp-place-avatar-preview cp-cat-avatar-ring" data-avatar-preview>
                    @if ($category->imageUrl())
                        <img src="{{ $category->imageUrl() }}" alt="Ảnh đại diện {{ $category->name }}" width="108" height="108">
                    @else
                        <span class="cp-category-avatar-default" data-service-slug="{{ $category->slug ?? 'other' }}" data-service-name="{{ $category->name ?? 'Dịch vụ mới' }}" aria-hidden="true"></span>
                    @endif
                </div>
                <div class="cp-cat-upload-actions">
                    <label class="cp-cat-btn-sm is-teal" for="service-avatar-picker">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        {{ $category->imageUrl() ? 'Đổi ảnh' : 'Chọn ảnh' }}
                    </label>
                    <button type="button" class="cp-cat-btn-sm" data-crop-avatar @disabled(!$category->imageUrl())>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
                        Chỉnh góc
                    </button>
                </div>
                <input id="service-avatar-picker" type="file" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-avatar-picker>
                <input type="file" name="avatar" hidden data-avatar-file>
                <p class="cp-place-photo-feedback" role="status" data-photo-feedback></p>
            </div>

            <div class="cp-cat-preview-box">
                <div class="cp-cat-preview-title">Xem trước trong danh sách</div>
                <div class="cp-cat-preview-row">
                    <span class="cp-cat-preview-ico" data-cat-preview-ico aria-hidden="true">
                        @if ($category->imageUrl())
                            <img src="{{ $category->imageUrl() }}" alt="">
                        @else
                            <svg viewBox="0 0 24 24"><path d="M12 22s7.5-7.4 7.5-13a7.5 7.5 0 1 0-15 0C4.5 14.6 12 22 12 22Z"/><circle cx="12" cy="9" r="2.8"/></svg>
                        @endif
                    </span>
                    <span class="cp-cat-preview-name" data-cat-preview-name>{{ $currentName ?: 'Dịch vụ mới' }}</span>
                    <span class="cp-cat-preview-badge">{{ $category->exists ? $category->places()->count() : 0 }}</span>
                </div>
            </div>
        </section>
    </div>

    <footer class="cp-cat-form-foot">
        <a class="cp-cat-foot-btn is-cancel" href="{{ route('admin.categories.index') }}">Hủy</a>
        <button type="submit" class="cp-cat-foot-btn is-save">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            {{ $category->exists ? 'Lưu thay đổi' : 'Thêm dịch vụ' }}
        </button>
    </footer>
</form>
@include('admin.partials.image-crop')
@endsection
