@extends('layouts.app')
@section('page', 'admin')
@push('styles')
    @vite(['resources/css/admin.css'])
@endpush

@section('content')
<main class="cp-container cp-admin" id="main-content">
    <div class="cp-admin-frame">
        <div class="cp-admin-sidebar-wrap">
        <aside class="cp-admin-sidebar" id="admin-navigation">
            <div class="cp-admin-sidebar-top">
                <div class="cp-admin-sidebar-label">Bảng quản lý</div>
                <nav aria-label="Điều hướng quản trị">
                    <a href="{{ route('admin.accounts.index') }}" @class(['is-active' => request()->routeIs('admin.accounts.*')])><svg class="cp-nav-icon-accounts" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>Tài khoản</a>
                    <a href="{{ route('admin.categories.index') }}" @class(['is-active' => request()->routeIs('admin.categories.*') || (request()->routeIs('admin.places.*') && request('view') !== 'trash')])><svg class="cp-nav-icon-services" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h8l10 10-8 8L3 11V3Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>Dịch vụ</a>
                    <a href="{{ route('admin.reviews.index') }}" @class(['is-active' => request()->routeIs('admin.reviews.*')])><svg class="cp-nav-icon-reviews" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4H5v17h14V4h-4M9 3h6v4H9zM8 13l3 3 5-6"/></svg>Duyệt đóng góp</a>
                    <a href="{{ route('admin.places.index', ['view' => 'trash']) }}" @class(['cp-admin-trash-link', 'is-active' => request('view') === 'trash' || request()->routeIs('admin.places.force-destroy')])><svg class="cp-nav-icon-trash" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>Thùng rác</a>
                </nav>
            </div>
            <div class="cp-admin-sidebar-footer">
                <button class="cp-admin-collapse-btn" type="button" data-admin-menu-toggle aria-controls="admin-navigation" aria-expanded="true">
                    <span>Thu gọn menu</span>
                </button>
            </div>
        </aside>
        <button class="cp-admin-edge-toggle" type="button" data-admin-menu-toggle aria-controls="admin-navigation" aria-expanded="true" aria-label="Thu gọn menu quản trị" title="Thu gọn menu quản trị"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m12 5-5 5 5 5"/></svg></button>
        </div>
        <section class="cp-admin-main" aria-labelledby="admin-page-title">
            @if ($__env->hasSection('hide-admin-heading'))
                <h1 id="admin-page-title" class="visually-hidden">@yield('admin-title', 'Quản lý')</h1>
            @else
                <div class="cp-admin-heading"><h1 id="admin-page-title">@yield('admin-title', 'Quản lý')</h1>@yield('admin-actions')</div>
            @endif
            @include('auth.partials.errors')
            @yield('admin-content')
        </section>
    </div>
</main>
@endsection
