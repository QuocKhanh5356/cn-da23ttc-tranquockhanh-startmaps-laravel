@extends('layouts.app')
@section('title', 'Đặt lại mật khẩu | StartMaps')
@section('page', 'auth')
@push('styles')<meta name="referrer" content="no-referrer">@endpush
@section('content')
<div class="cp-auth-stage"><main class="cp-container cp-auth-shell cp-auth-modern cp-auth-forgot-page" id="main-content">
    @include('auth.partials.intro', ['showExploreLink' => false])
    <section class="cp-auth-card" aria-labelledby="reset-title">
        <h2 id="reset-title">Đặt lại mật khẩu</h2>
        <p class="cp-auth-description">Chọn mật khẩu mới có ít nhất 8 ký tự.</p>
        @include('auth.partials.errors')
        <form method="POST" action="{{ route('password.update') }}" data-auth-form>
            @csrf<input type="hidden" name="token" value="{{ $token }}">
            <div class="cp-auth-field"><label for="email">Email</label><div class="cp-auth-input">@include('auth.partials.field-icon', ['icon' => 'email'])<input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" maxlength="254" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>@error('email')<p class="cp-input-error" id="email-error">{{ $message }}</p>@enderror</div>
            <div class="cp-auth-field"><label for="password">Mật khẩu mới</label><div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])<input id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Ít nhất 8 ký tự" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>@include('auth.partials.password-toggle', ['target' => 'password', 'label' => 'Hiện mật khẩu mới'])</div>@error('password')<p class="cp-input-error" id="password-error">{{ $message }}</p>@enderror</div>
            <div class="cp-auth-field"><label for="password_confirmation">Nhập lại mật khẩu mới</label><div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])<input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" placeholder="Xác nhận mật khẩu mới" required>@include('auth.partials.password-toggle', ['target' => 'password_confirmation', 'label' => 'Hiện xác nhận mật khẩu'])</div></div>
            <button type="submit" class="cp-auth-submit" data-submit-label="Đang đặt lại mật khẩu…">Lưu mật khẩu mới</button><p data-auth-progress class="cp-auth-progress" role="status" hidden>Đang xử lý yêu cầu…</p>
        </form>
        <p class="cp-auth-switch"><a href="{{ route('login') }}">Quay lại trang đăng nhập</a></p>
    </section>
</main></div>
@endsection
