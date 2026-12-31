<svg class="cp-auth-input-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    @if($icon === 'email')
        <rect x="2.75" y="5" width="18.5" height="14" rx="3"/>
        <path d="m3.25 7.5 7.6 5.35a2 2 0 0 0 2.3 0l7.6-5.35"/>
    @elseif($icon === 'user')
        <circle cx="12" cy="8.5" r="3.5"/>
        <path d="M5 19.5c0-3.5 3.1-5.5 7-5.5s7 2 7 5.5"/>
    @else
        <rect x="4.75" y="10" width="14.5" height="11" rx="3"/>
        <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5.5v1.75"/>
        <circle cx="12" cy="15" r=".75"/>
    @endif
</svg>
