<header @class(['cp-header', 'cp-header-guest' => auth('web')->guest()])>
    <div class="cp-container cp-nav">
        <a class="cp-horizontal-brand" href="{{ route('home') }}" aria-label="StartMaps — Trang chủ"><img class="cp-brand-symbol" src="{{ asset('startmap-circle.svg') }}" alt="" width="44" height="44"><span class="cp-brand-name" aria-hidden="true"><span class="cp-brand-start">Start</span><span class="cp-brand-maps">Maps</span></span></a>
        @auth('web')
        <nav id="startmap-navigation" class="cp-nav-links" aria-label="Điều hướng chính">
            <a data-map-nav="home" href="{{ route('home') }}#explore" @class(['is-active' => request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif>
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.5" fill="currentColor" fill-opacity=".14"/><polygon points="15.8 8.2 13.7 13.7 8.2 15.8 10.3 10.3 15.8 8.2" fill="currentColor" stroke="currentColor" stroke-width="1.4"/></svg></span><span>Khám phá</span>
            </a>
            <a id="open-services" href="{{ route('home', ['services' => 1]) }}#explore" aria-label="Mở dịch vụ">
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2.8 3 7.5l9 4.7 9-4.7-9-4.7Z" fill="currentColor" fill-opacity=".14"/><path d="m3 12.2 9 4.7 9-4.7"/><path d="m3 16.8 9 4.7 9-4.7"/></svg></span><span>Dịch vụ</span>
            </a>
            @unless(auth('web')->user()?->isAdmin() || request()->routeIs('admin.*'))
            <a data-map-nav="saved" href="{{ route('account.saved') }}" @class(['is-active' => request()->routeIs('account.saved')]) @if(request()->routeIs('account.saved')) aria-current="page" @endif>
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 20.5s-7.5-4.7-7.5-10.2A4.5 4.5 0 0 1 12 7.2a4.5 4.5 0 0 1 7.5 3.1c0 5.5-7.5 10.2-7.5 10.2Z" fill="currentColor" fill-opacity=".14"/></svg></span><span>Đã lưu</span>
            </a>
            <a data-map-nav="contributions" href="{{ route('proposals.index') }}" @class(['is-active' => request()->routeIs('proposals.*')]) @if(request()->routeIs('proposals.*')) aria-current="page" @endif>
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21.5s7-6.3 7-11.8a7 7 0 1 0-14 0c0 5.5 7 11.8 7 11.8Z" fill="currentColor" fill-opacity=".14"/><path d="M12 7v5.5M9.25 9.75h5.5"/></svg></span><span>Đóng góp</span>
            </a>
            @endunless
            @if(auth('web')->user()?->isAdmin())
                <a href="{{ route('admin.accounts.index') }}" @class(['is-active' => request()->routeIs('admin.*')]) @if(request()->routeIs('admin.*')) aria-current="page" @endif>
                    <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 4.5 8 9 8 9s8-4.5 8-9V6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg></span><span>Quản lý</span>
                </a>
            @endif
        </nav>
        @endauth
        <button type="button" class="cp-rail-help" data-bs-toggle="modal" data-bs-target="#help-modal" aria-label="Trợ giúp">?<span>Trợ giúp</span></button>
        @auth('web')
        <a class="cp-profile-link cp-rail-account" href="{{ route('account.show') }}" aria-label="Mở tài khoản" title="Tài khoản" @if(request()->routeIs('account.show')) aria-current="page" @endif>
            <span class="cp-profile-avatar" aria-hidden="true">@if(auth('web')->user()->avatar_path)<img src="{{ route('account.avatar', ['v' => md5(auth('web')->user()->avatar_path)]) }}" alt="">@else{{ auth('web')->user()->avatarInitial() }}@endif</span>
        </a>
        @endauth
        @guest('web')
        @unless(request()->routeIs('login', 'register', 'password.*'))
        <nav class="cp-account-nav" aria-label="Tài khoản">
                <a class="cp-account-link" href="{{ route('login') }}">Đăng nhập</a>
                <a class="cp-account-button" href="{{ route('register') }}">Đăng ký</a>
        </nav>
        @endunless
        @endguest
    </div>
</header>
