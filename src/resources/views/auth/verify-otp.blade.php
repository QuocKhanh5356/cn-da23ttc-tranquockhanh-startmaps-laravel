@extends('layouts.app')
@section('title', 'Xác thực mã OTP | StartMaps')
@section('page', 'auth')
@section('content')
<div class="cp-auth-stage"><main class="cp-container cp-auth-shell cp-auth-modern cp-auth-forgot-page" id="main-content">
    @include('auth.partials.intro', ['showExploreLink' => false])
    <section class="cp-auth-card" aria-labelledby="otp-title">
        <h2 id="otp-title">Nhập mã xác thực</h2>
        <p class="cp-auth-description">
            Nhập mã xác thực đã được gửi tới email của bạn. Mã có hiệu lực trong vòng 5 phút.
        </p>
        @include('auth.partials.errors')
        <form method="POST" action="{{ route('password.verify.submit') }}" data-auth-form id="otp-verify-form">
            @csrf
            <div class="cp-auth-field">
                <label for="otp-value">Mã xác thực</label>
                <div class="cp-otp-wrapper">
                    <input
                        id="otp-value"
                        name="otp"
                        type="text"
                        class="cp-otp-native"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="6"
                        autocomplete="one-time-code"
                        value="{{ preg_replace('/\D/', '', (string) old('otp', '')) }}"
                        aria-label="Nhập mã xác thực 6 chữ số"
                        autofocus
                        required
                    >
                    <div class="cp-otp-group" aria-hidden="true">
                        @for ($i = 0; $i < 6; $i++)
                            <span class="cp-otp-box" data-otp-slot="{{ $i }}"></span>
                        @endfor
                    </div>
                </div>
                @error('otp')<p class="cp-input-error" id="otp-error">{{ $message }}</p>@enderror
            </div>
            <button class="cp-auth-submit" type="submit" data-submit-label="Đang xác thực…">Gửi</button>
            <p data-auth-progress class="cp-auth-progress" role="status" hidden>Đang xác thực mã…</p>
        </form>

        <div class="cp-auth-switch cp-otp-footer">
            <form method="POST" action="{{ route('password.email') }}" class="cp-otp-resend-form">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <span>Chưa nhận được mã?</span>
                <button type="submit" class="cp-otp-resend-btn">Gửi lại mã</button>
            </form>
            <a href="{{ route('password.request') }}">← Đổi địa chỉ email</a>
        </div>
    </section>
</main></div>
@endsection

@push('scripts')
<script>
    (() => {
        const input = document.getElementById('otp-value');
        const slots = Array.from(document.querySelectorAll('[data-otp-slot]'));
        if (!input || !slots.length) return;

        const render = () => {
            const digits = input.value.replace(/\D/g, '').slice(0, 6);
            if (input.value !== digits) {
                input.value = digits;
            }
            const focused = document.activeElement === input;
            const activeIndex = Math.min(digits.length, slots.length - 1);

            slots.forEach((slot, idx) => {
                slot.textContent = digits[idx] || '';
                slot.classList.toggle('is-filled', idx < digits.length);
                slot.classList.toggle('is-active', focused && idx === activeIndex);
            });
        };

        input.addEventListener('input', render);
        input.addEventListener('focus', render);
        input.addEventListener('blur', render);
        input.addEventListener('compositionend', render);
        render();
    })();
</script>
@endpush
