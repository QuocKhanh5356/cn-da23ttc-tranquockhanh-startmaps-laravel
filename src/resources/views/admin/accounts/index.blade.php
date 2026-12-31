@extends('admin.layout')
@section('title', 'Quản lý tài khoản | StartMaps')
@section('admin-title', 'Quản lý tài khoản')
@section('hide-admin-heading', '1')
@section('admin-content')
@php
    $activeRole = $filters['role'] ?? 'all';
    $searchQuery = $filters['q'] ?? '';
    $avatarThemes = ['cp-av-green', 'cp-av-teal', 'cp-av-violet', 'cp-av-rose', 'cp-av-amber'];
@endphp
<section class="cp-accounts-card" aria-label="Danh sách tài khoản" data-accounts-has-pages="{{ $accounts->hasPages() ? 'true' : 'false' }}">
    <div class="cp-accounts-toolbar">
        <form method="GET" action="{{ route('admin.accounts.index') }}" class="cp-accounts-search" role="search">
            @if ($activeRole !== 'all')
                <input type="hidden" name="role" value="{{ $activeRole }}">
            @endif
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" name="q" value="{{ $searchQuery }}" maxlength="200" placeholder="Tìm theo tên, email..." aria-label="Tìm theo tên hoặc email">
        </form>
        <nav class="cp-accounts-tabs" aria-label="Lọc theo vai trò">
            <a href="{{ route('admin.accounts.index', array_filter(['q' => $searchQuery])) }}" data-role-filter="all" @class(['cp-accounts-tab', 'is-active' => $activeRole === 'all'])>Tất cả ({{ $counts['all'] }})</a>
            <a href="{{ route('admin.accounts.index', array_filter(['role' => 'admin', 'q' => $searchQuery])) }}" data-role-filter="admin" @class(['cp-accounts-tab', 'is-active' => $activeRole === 'admin'])>Quản trị ({{ $counts['admin'] }})</a>
            <a href="{{ route('admin.accounts.index', array_filter(['role' => 'user', 'q' => $searchQuery])) }}" data-role-filter="user" @class(['cp-accounts-tab', 'is-active' => $activeRole === 'user'])>Người dùng ({{ $counts['user'] }})</a>
        </nav>
    </div>

    <div class="cp-admin-table-wrap" tabindex="0" role="region" aria-label="Bảng tài khoản">
        <table class="cp-accounts-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Tài khoản</th>
                    <th scope="col">Vai trò</th>
                    <th scope="col">Đóng góp</th>
                    <th scope="col">Ngày đăng ký</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($accounts as $account)
                @php
                    $isAdmin = $account->role === 'admin';
                    $proposalsCount = (int) ($account->proposals_count ?? 0);
                    $accountCode = $displayCodes[$account->id] ?? ($isAdmin ? 'SM0' : 'SM'.str_pad((string) $account->id, 3, '0', STR_PAD_LEFT));
                    $avTheme = $isAdmin ? 'cp-av-admin' : $avatarThemes[$account->id % count($avatarThemes)];
                @endphp
                <tr data-account-id="{{ $account->id }}" data-account-role="{{ $account->role }}" data-account-search="{{ mb_strtolower($accountCode.' '.$account->name.' '.$account->email, 'UTF-8') }}">
                    <td data-label="ID"><span @class(['cp-accounts-code', 'is-admin' => $isAdmin])>{{ $accountCode }}</span></td>
                    <td data-label="Tài khoản">
                        <div class="cp-accounts-user">
                            <span class="cp-accounts-avatar {{ $avTheme }}" aria-hidden="true">
                                @if ($account->avatar_path)
                                    <img src="{{ route('admin.accounts.avatar', ['user' => $account, 'v' => md5($account->avatar_path)]) }}" alt="" loading="lazy">
                                @else
                                    {{ $account->avatarInitial() }}
                                @endif
                            </span>
                            <div class="cp-accounts-identity">
                                <strong>{{ $account->name }}</strong>
                                <small>{{ $account->email }}</small>
                            </div>
                        </div>
                    </td>
                    <td data-label="Vai trò">
                        <span @class(['cp-accounts-role', 'is-admin' => $isAdmin])>{{ $isAdmin ? 'Quản trị viên' : 'Người dùng' }}</span>
                    </td>
                    <td data-label="Đóng góp">
                        @if ($isAdmin)
                            <span class="cp-accounts-contrib is-muted">Trống</span>
                        @elseif ($proposalsCount > 0)
                            <span class="cp-accounts-contrib is-has-items">{{ $proposalsCount }} đề xuất</span>
                        @else
                            <span class="cp-accounts-contrib is-muted">0 đề xuất</span>
                        @endif
                    </td>
                    <td data-label="Ngày đăng ký" class="cp-accounts-date">{{ $account->created_at->format('d/m/Y') }}</td>
                    <td data-label="Thao tác">
                        @if ($account->id === auth('web')->id())
                            <span class="cp-accounts-self">Tài khoản của bạn</span>
                        @else
                            <div class="cp-accounts-actions">
                                <button type="button" class="cp-accounts-btn is-view" data-bs-toggle="modal" data-bs-target="#account-detail-{{ $account->id }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    Chi tiết
                                </button>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="cp-accounts-empty">Không tìm thấy tài khoản phù hợp.</div></td></tr>
            @endforelse
            <tr data-accounts-empty hidden><td colspan="6"><div class="cp-accounts-empty">Không tìm thấy tài khoản phù hợp.</div></td></tr>
            </tbody>
        </table>
    </div>

    @if ($accounts->hasPages())
        <div class="cp-accounts-footer">
            <div class="cp-accounts-pagination">{{ $accounts->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</section>
@endsection

@push('modals')
@foreach ($accounts as $account)
    @if ($account->id !== auth('web')->id())
        @php
            $isAdmin = $account->role === 'admin';
            $proposalsCount = (int) ($account->proposals_count ?? 0);
            $accountCode = $displayCodes[$account->id] ?? ($isAdmin ? 'SM0' : 'SM'.str_pad((string) $account->id, 3, '0', STR_PAD_LEFT));
        @endphp
        <div class="modal fade" id="account-detail-{{ $account->id }}" tabindex="-1" aria-labelledby="account-detail-title-{{ $account->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content cp-account-detail-modal">
                    <div class="cp-detail-banner" aria-hidden="true"></div>
                    <div class="cp-detail-profile">
                        <span class="cp-detail-avatar {{ $isAdmin ? 'cp-av-admin' : $avatarThemes[$account->id % count($avatarThemes)] }}">
                            @if ($account->avatar_path)
                                <img src="{{ route('admin.accounts.avatar', ['user' => $account, 'v' => md5($account->avatar_path)]) }}" alt="">
                            @else
                                {{ $account->avatarInitial() }}
                            @endif
                        </span>
                        <h2 class="cp-detail-name" id="account-detail-title-{{ $account->id }}">{{ $account->name }}</h2>
                        <p class="cp-detail-email">{{ $account->email }}</p>
                        <span @class(['cp-detail-role-pill', 'is-admin' => $isAdmin])>
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                @if ($isAdmin)
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                @else
                                    <circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                                @endif
                            </svg>
                            {{ $isAdmin ? 'Quản trị viên' : 'Người dùng' }}
                        </span>
                    </div>
                    <div class="cp-detail-stats">
                        <div class="cp-detail-stat">
                            <strong>{{ $isAdmin ? 'Trống' : $proposalsCount.' đề xuất' }}</strong>
                            <span>Đóng góp</span>
                        </div>
                        <div class="cp-detail-stat">
                            <strong>{{ $account->created_at->format('d/m/Y') }}</strong>
                            <span>Ngày tham gia</span>
                        </div>
                        <div class="cp-detail-stat">
                            <strong>{{ $accountCode }}</strong>
                            <span>Mã tài khoản</span>
                        </div>
                    </div>
                    <div class="cp-detail-info-list">
                        <div class="cp-detail-info-row">
                            <span class="cp-detail-info-label">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                Địa chỉ email
                            </span>
                            <span class="cp-detail-info-value">
                                {{ $account->email }}
                                <button type="button" class="cp-detail-copy-btn" data-copy-text="{{ $account->email }}" aria-label="Sao chép email" title="Sao chép email">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                </button>
                            </span>
                        </div>
                    </div>
                    <div class="cp-detail-footer">
                        <form method="POST" action="{{ route('admin.accounts.destroy', $account) }}" data-confirm="Xóa vĩnh viễn tài khoản {{ $account->name }}? Không thể khôi phục tài khoản sau khi xóa.">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="revision" value="{{ \App\Support\AccountRecordVersion::token($account) }}">
                            <button type="submit" class="cp-detail-btn is-delete">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                Xóa tài khoản
                            </button>
                        </form>
                        <button type="button" class="cp-detail-btn is-close" data-bs-dismiss="modal">Đóng</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endforeach
@endpush
