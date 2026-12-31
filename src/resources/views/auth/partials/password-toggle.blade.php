<button type="button" class="cp-password-toggle cp-password-toggle-icon" data-password-toggle="{{ $target }}" aria-label="{{ $label ?? 'Hiện mật khẩu' }}" aria-controls="{{ $target }}" aria-pressed="false" hidden>
    <svg class="cp-password-hidden" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-6.5 0-10-7.5-10-8a17.6 17.6 0 0 1 4.65-5.64"/>
        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7.5 10 8a17.6 17.6 0 0 1-2.55 3.63"/>
        <path d="M10.59 10.59a2 2 0 0 0 2.82 2.82"/>
        <line x1="2.5" y1="2.5" x2="21.5" y2="21.5"/>
    </svg>
    <svg class="cp-password-visible" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M2 12s3.5-7.5 10-7.5S22 12 22 12s-3.5 7.5-10 7.5S2 12 2 12Z"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>
</button>
