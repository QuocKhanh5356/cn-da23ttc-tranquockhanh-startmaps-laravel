@if ($trash)
<section id="managed-places" class="cp-trash-v2" data-trash-workspace aria-label="Thùng rác">
    <header class="cp-trash-head">
        <div class="cp-trash-head-left">
            <span class="cp-trash-head-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>
            </span>
            <div>
                <div class="cp-trash-title-row">
                    <h1>Thùng rác</h1>
                    <span class="cp-trash-count">{{ $places->total() }} địa điểm</span>
                </div>
                <p class="cp-trash-sub">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    Các mục sẽ tự động xóa vĩnh viễn sau 30 ngày kể từ lúc đưa vào thùng rác
                </p>
            </div>
        </div>
        <div class="cp-trash-head-actions">
            <form method="POST" action="{{ route('admin.places.restore-all') }}" data-confirm="Khôi phục tất cả địa điểm trong thùng rác về chế độ ẩn?">
                @csrf @method('PATCH')
                <button type="submit" class="cp-trash-top-btn is-restore" @disabled($places->total() === 0)>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                    Khôi phục tất cả
                </button>
            </form>
            <form method="POST" action="{{ route('admin.places.empty-trash') }}" data-confirm="Xóa vĩnh viễn TOÀN BỘ địa điểm trong thùng rác? Không thể khôi phục sau khi xóa.">
                @csrf @method('DELETE')
                <button type="submit" class="cp-trash-top-btn is-empty" @disabled($places->total() === 0)>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15"/></svg>
                    Dọn sạch thùng rác
                </button>
            </form>
        </div>
    </header>

    <div class="cp-admin-table-wrap" tabindex="0" role="region" aria-label="Địa điểm đã xóa">
        <table class="cp-trash-table">
            <thead>
                <tr>
                    <th scope="col">Địa điểm</th>
                    <th scope="col">Dịch vụ</th>
                    <th scope="col">Ngày xóa</th>
                    <th scope="col">Tự động xóa sau</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($places as $place)
                @php
                    $deletedAt = $place->deleted_at;
                    $daysPassed = $deletedAt ? max(0, (int) $deletedAt->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                    $daysLeft = max(0, 30 - $daysPassed);
                    $percentLeft = max(4, min(100, (int) round(($daysLeft / 30) * 100)));
                    $urgency = $daysLeft <= 5 ? 'is-danger' : ($daysLeft <= 14 ? 'is-warn' : 'is-safe');
                    $slug = $place->category?->slug ?? 'other';
                    $catColors = [
                        'atm' => 'cp-t-amber',
                        'tram-xang' => 'cp-t-orange',
                        'benh-vien' => 'cp-t-red',
                        'nha-thuoc' => 'cp-t-pink',
                        'khach-san' => 'cp-t-purple',
                        'rua-xe-o-to' => 'cp-t-cyan',
                        'dich-vu-cong-cong' => 'cp-t-sky',
                        'tram-sac' => 'cp-t-green',
                        'diem-uong-nuoc' => 'cp-t-blue',
                    ];
                    $catTheme = $catColors[$slug] ?? 'cp-t-slate';
                @endphp
                <tr data-trash-row data-trash-search-text="{{ mb_strtolower($place->name.' '.$place->address.' '.($place->category?->name ?? ''), 'UTF-8') }}">
                    <td data-label="Địa điểm">
                        <div class="cp-svc-place-cell">
                            <span class="cp-svc-place-thumb">
                                @if ($photo = $place->images->first())
                                    <img src="{{ route('place-images.show', $photo) }}" alt="Ảnh {{ $place->name }}" loading="lazy" width="54" height="46">
                                @else
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
                                @endif
                            </span>
                            <div class="cp-svc-place-info">
                                <strong>{{ $place->name }}</strong>
                                <small>{{ $place->address }}</small>
                            </div>
                        </div>
                    </td>
                    <td data-label="Dịch vụ">
                        <span class="cp-trash-svc-pill {{ $catTheme }}">{{ $place->category?->name ?? 'Khác' }}</span>
                    </td>
                    <td data-label="Ngày xóa" class="cp-trash-date">
                        {{ $deletedAt ? $deletedAt->format('d/m/Y') : '—' }}
                    </td>
                    <td data-label="Tự động xóa sau">
                        <div class="cp-trash-countdown">
                            <span class="cp-trash-cd-pill {{ $urgency }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                {{ $daysLeft === 0 ? 'Sắp xóa hôm nay' : "Còn {$daysLeft} ngày" }}
                            </span>
                            <div class="cp-trash-cd-bar" aria-hidden="true">
                                <div class="cp-trash-cd-fill {{ $urgency }}" style="width: {{ $percentLeft }}%"></div>
                            </div>
                        </div>
                    </td>
                    <td data-label="Thao tác">
                        <div class="cp-trash-row-actions">
                            <form method="POST" action="{{ route('admin.places.restore', $place) }}" data-confirm="Khôi phục địa điểm {{ $place->name }} ở chế độ ẩn?">
                                @csrf @method('PATCH')
                                <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}">
                                <button type="submit" class="cp-trash-act is-restore">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                    Khôi phục
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.places.force-destroy', $place) }}" data-confirm="Xóa vĩnh viễn {{ $place->name }}? Dữ liệu và ảnh liên quan sẽ bị xóa, không thể khôi phục.">
                                @csrf @method('DELETE')
                                <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}">
                                <button type="submit" class="cp-trash-act is-del">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15"/></svg>
                                    Xóa vĩnh viễn
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr data-trash-empty><td colspan="5"><div class="cp-svc-empty">Thùng rác trống.</div></td></tr>
            @endforelse
            @if ($places->isNotEmpty())
                <tr data-trash-empty hidden><td colspan="5"><div class="cp-svc-empty">Không tìm thấy địa điểm phù hợp.</div></td></tr>
            @endif
            </tbody>
        </table>
    </div>
    @if ($places->hasPages())
        <div class="cp-admin-pagination cp-account-group-pagination">{{ $places->links('pagination::bootstrap-5') }}</div>
    @endif
</section>
@else
<section id="managed-places" class="cp-admin-card cp-admin-table-card">
    <div class="cp-admin-table-top"><div class="cp-admin-title-count"><h2>Địa điểm</h2><span>{{ $places->total() }} địa điểm</span></div><a class="cp-admin-btn" href="{{ route('admin.places.create') }}">+ Thêm địa điểm</a></div>
    <div class="cp-admin-table-wrap" tabindex="0" role="region" aria-label="Danh sách địa điểm"><table class="cp-admin-table cp-admin-places-table">
        <thead><tr><th scope="col">Địa điểm</th><th scope="col">Dịch vụ</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
        @forelse ($places as $place)
            <tr>
                <td><div class="cp-admin-place-identity">
                    <span class="cp-admin-place-thumb">
                        @if ($photo = $place->images->first())
                            <img src="{{ route('place-images.show', $photo) }}" alt="Ảnh {{ $place->name }}" loading="lazy" width="64" height="56">
                        @else
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
                        @endif
                    </span>
                    <div><strong>{{ $place->name }}</strong><small>{{ $place->address }}</small></div>
                </div></td>
                <td data-label="Dịch vụ">{{ $place->category->name }}@if (! $place->category->is_active)<small>Dịch vụ đã tắt</small>@endif</td>
                <td data-label="Trạng thái">
                    @php($active = $place->is_public && $place->status === 'approved')
                    <form method="POST" action="{{ route('admin.places.visibility', $place) }}" data-place-status data-place-name="{{ $place->name }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}">
                        <input type="hidden" name="is_public" value="{{ $active ? '0' : '1' }}">
                        <button type="submit" @class(['cp-service-status-button', 'is-paused' => !$active]) aria-pressed="{{ $active ? 'true' : 'false' }}" @disabled($place->status !== 'approved' || (!$place->category->is_active && !$active))><span aria-hidden="true"></span><span data-status-label>{{ $active ? 'Hoạt động' : 'Tạm dừng' }}</span></button>
                        <small data-service-status-feedback role="status"></small>
                    </form>
                </td>
                <td data-label="Thao tác"><div class="cp-admin-row-actions">
                    <a href="{{ route('admin.places.edit', $place) }}">Sửa</a>
                    <form method="POST" action="{{ route('admin.places.destroy', $place) }}" data-confirm="Chuyển địa điểm này vào thùng rác và ẩn khỏi trang tra cứu?">@csrf @method('DELETE')<input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}"><button type="submit" class="cp-admin-danger-link">Xóa</button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="4"><div class="cp-admin-empty">Không tìm thấy địa điểm.</div></td></tr>@endforelse
        </tbody>
    </table></div>
    @if ($places->hasPages())<div class="cp-admin-pagination cp-account-group-pagination">{{ $places->links('pagination::bootstrap-5') }}</div>@endif
</section>
@endif
