@extends('layouts.app')
@section('title', 'Tài khoản | StartMaps')
@section('page', 'account')
@section('content')
<main class="cp-container cp-settings" id="main-content">
    <div class="cp-settings-heading"><div><h1>Tài khoản</h1></div></div>
    <section class="cp-settings-card" aria-label="Cài đặt tài khoản">
        <aside class="cp-settings-profile" aria-label="Hồ sơ của bạn">
            <div class="cp-settings-avatar-wrap">
                <div class="cp-settings-avatar" data-account-avatar aria-label="Ảnh đại diện">@if($user->avatar_path)<img src="{{ route('account.avatar', ['v' => md5($user->avatar_path)]) }}" alt="Ảnh đại diện của bạn">@else{{ $user->avatarInitial() }}@endif</div>
                <button type="button" class="cp-settings-camera" data-avatar-picker aria-label="Thay đổi ảnh đại diện"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg></button>
            </div>
            <div class="cp-settings-identity"><h2>{{ $user->name }}</h2><input id="account-avatar" class="visually-hidden" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-feedback"><p id="avatar-feedback" role="status" hidden></p></div>
        </aside>
        <div class="cp-settings-content">
        <details class="cp-settings-section cp-settings-email" @if($errors->has('email')) open @endif>
            <summary><span class="cp-settings-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg></span><span class="cp-settings-section-label"><strong>Email</strong><span>{{ $user->email }}</span></span><span class="cp-settings-edit">Thay đổi<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></span></summary>
            <form method="POST" action="{{ route('account.email.update') }}" class="cp-settings-fields" id="account-email-form">
                @csrf
                @method('PATCH')
                <label for="account-current-email">Email hiện tại</label>
                <input id="account-current-email" type="email" value="{{ $user->email }}" readonly autocomplete="off">
                <label for="account-email">Email mới</label>
                <input id="account-email" name="email" type="email" value="{{ old('email') }}" autocomplete="off" maxlength="254" placeholder="Nhập địa chỉ email mới" required @error('email') aria-invalid="true" aria-describedby="account-email-error" @enderror>
                @error('email')<p class="cp-input-error" id="account-email-error">{{ $message }}</p>@enderror
                <button type="submit" class="cp-settings-save" id="account-email-save" disabled>Lưu email mới</button>
            </form>
        </details>
        <details class="cp-settings-section" @if($errors->hasAny(['current_password', 'password'])) open @endif>
            <summary><span class="cp-settings-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span><span class="cp-settings-section-label"><strong>Mật khẩu</strong><span class="cp-settings-masked" aria-label="Mật khẩu được bảo mật">••••••••</span></span><span class="cp-settings-edit">Thay đổi<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></span></summary>
            <form method="POST" action="{{ route('account.password.update') }}" class="cp-settings-fields" id="account-password-form">
                @csrf
                @method('PATCH')
                <label for="account-current-password">Mật khẩu hiện tại</label>
                <input id="account-current-password" name="current_password" type="password" autocomplete="off" placeholder="Nhập mật khẩu hiện tại" required>
                @error('current_password')<p class="cp-input-error">{{ $message }}</p>@enderror
                <label for="account-new-password">Mật khẩu mới</label>
                <input id="account-new-password" name="password" type="password" autocomplete="off" minlength="8" placeholder="Ít nhất 8 ký tự" required>
                @error('password')<p class="cp-input-error">{{ $message }}</p>@enderror
                <label for="account-password-confirmation">Nhập lại mật khẩu mới</label>
                <input id="account-password-confirmation" name="password_confirmation" type="password" autocomplete="off" minlength="8" placeholder="Xác nhận mật khẩu mới" required>
                <button type="submit" class="cp-settings-save" id="account-password-save" disabled>Lưu mật khẩu mới</button>
            </form>
        </details>
        <div class="cp-settings-signout"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Đăng xuất</button></form></div>
        </div>
    </section>
</main>
@endsection
@push('modals')
<div class="modal fade" id="avatar-editor" tabindex="-1" aria-labelledby="avatar-editor-title" aria-hidden="true" data-upload-url="{{ route('account.avatar.update', [], false) }}">
    <div class="modal-dialog modal-dialog-centered cp-avatar-dialog"><div class="modal-content cp-avatar-editor">
        <div class="modal-header">
            <h2 id="avatar-editor-title">Chỉnh ảnh đại diện</h2>
            <button type="button" class="cp-avatar-close" data-bs-dismiss="modal" aria-label="Đóng"><svg class="cp-icon-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="modal-body"><fieldset id="avatar-controls">
            <div class="cp-avatar-crop"><canvas id="avatar-canvas" width="512" height="512" tabindex="0" role="img" aria-label="Vùng cắt ảnh đại diện"></canvas><div class="cp-avatar-crop-mask" aria-hidden="true"></div></div>
            <div class="cp-avatar-zoom-row">
                <button type="button" id="avatar-zoom-out" class="cp-avatar-zoom-step" aria-label="Thu nhỏ">−</button>
                <input type="range" id="avatar-zoom" min="1" max="3" step="0.01" value="1" aria-label="Phóng to ảnh đại diện">
                <button type="button" id="avatar-zoom-in" class="cp-avatar-zoom-step" aria-label="Phóng to">+</button>
                <output id="avatar-zoom-value" for="avatar-zoom">100%</output>
            </div>
        </fieldset><p id="avatar-editor-feedback" role="status" hidden></p></div>
        <div class="modal-footer">
            <button type="button" class="cp-avatar-btn-cancel" data-bs-dismiss="modal">Hủy</button>
            <button type="button" class="cp-avatar-btn-save" id="avatar-save">Lưu ảnh</button>
        </div>
    </div></div>
</div>
@endpush
