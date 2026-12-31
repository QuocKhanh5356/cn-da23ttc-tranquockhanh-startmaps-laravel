@extends('layouts.app')
@section('title', 'Đăng nhập | StartMaps')
@section('page', 'auth')

@section('content')
<div class="cp-auth-stage cp-auth-login-stage"><main class="cp-container cp-auth-shell cp-auth-modern cp-auth-login" id="main-content">
    @include('auth.partials.intro', ['showExploreLink' => false])
    <section class="cp-auth-card" aria-labelledby="login-title">
        <h2 id="login-title">Đăng nhập</h2>
        <form method="POST" action="{{ route('login.store') }}" autocomplete="off" data-auth-form>
            @csrf
            <div class="cp-auth-field">
                <label for="email">Email</label>
                <div class="cp-auth-input">
                    @include('auth.partials.field-icon', ['icon' => 'email'])
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Nhập địa chỉ email"
                        autocomplete="off" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next"
                        maxlength="254" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')<p class="cp-input-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <div class="cp-auth-field">
                <div class="cp-auth-field-heading">
                    <label for="password">Mật khẩu</label>
                    <a class="cp-auth-forgot" href="{{ route('password.request') }}">Quên mật khẩu?</a>
                </div>
                <div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])
                    <input id="password" name="password" type="password" placeholder="Nhập mật khẩu" autocomplete="off" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @include('auth.partials.password-toggle', ['target' => 'password', 'label' => 'Hiện mật khẩu'])
                </div>
                @error('password')<p class="cp-input-error" id="password-error">{{ $message }}</p>@enderror
            </div>
            <div class="cp-auth-actions">
                <button class="cp-auth-submit" type="submit" data-submit-label="Đang đăng nhập…">Đăng nhập</button>
            </div>
            <p class="cp-auth-progress" role="status" data-auth-progress hidden>Đang xử lý yêu cầu…</p>
        </form>
        <p class="cp-auth-switch">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a></p>
    </section>
</main></div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.querySelector('.cp-auth-login form');
        if (form.contains(document.activeElement)) return;

        const credentials = form.querySelectorAll('input[autocomplete="off"]');

        // Keep saved credentials from filling the fields before the visitor uses the form.
        credentials.forEach(input => input.readOnly = true);

        const enableEntry = () => {
            credentials.forEach(input => input.readOnly = false);
            form.removeEventListener('focusin', enableEntry);
            form.removeEventListener('pointerdown', enableEntry);
        };

        form.addEventListener('focusin', enableEntry);
        form.addEventListener('pointerdown', enableEntry);
    })();
</script>
@endpush
