@php
    $workspaceCategories = $allCategories ?? ($serviceCategories instanceof \Illuminate\Contracts\Pagination\Paginator ? $serviceCategories->getCollection() : $serviceCategories);
    $placesMap = $allPlacesByCategory ?? collect();
    $requestedId = (int) request('category_id');
    $selectedCategoryId = $workspaceCategories->contains('id', $requestedId)
        ? $requestedId
        : ($workspaceCategories->first()?->id ?? 0);
@endphp
<div class="cp-svc-workspace" data-svc-workspace>
    {{-- Cột trái: Danh sách dịch vụ A-Z --}}
    <aside class="cp-svc-sidebar" aria-label="Danh mục dịch vụ">
        <div class="cp-svc-sb-head">
            <div class="cp-svc-sb-title">
                <h2>Dịch vụ</h2>
                <span class="cp-svc-sb-count">{{ $workspaceCategories->count() }}</span>
            </div>
            <a class="cp-svc-add-cat" href="{{ route('admin.categories.create') }}">+ Thêm</a>
        </div>
        <div class="cp-svc-sb-search">
            <div class="cp-svc-search-box">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" data-svc-cat-search placeholder="Tìm danh mục..." aria-label="Tìm danh mục dịch vụ" autocomplete="off">
            </div>
        </div>
        <div class="cp-svc-cat-list" role="tablist" aria-label="Chọn dịch vụ">
            @forelse ($workspaceCategories as $category)
                @php
                    $catPlaces = $placesMap->get($category->id, collect());
                    $isSelected = $category->id === $selectedCategoryId;
                @endphp
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                    data-svc-select="{{ $category->id }}"
                    data-svc-cat-name="{{ mb_strtolower($category->name.' '.$category->slug, 'UTF-8') }}"
                    @class(['cp-svc-cat-item', 'is-active' => $isSelected])
                >
                    <span class="cp-svc-cat-icon" data-service-slug="{{ $category->slug }}" data-service-name="{{ $category->name }}" data-service-image="{{ $category->imageUrl() }}" aria-hidden="true"></span>
                    <span class="cp-svc-cat-info">
                        <span class="cp-svc-cat-name">
                            <span>{{ $category->name }}</span>
                            <span @class(['cp-svc-dot', 'is-off' => ! $category->is_active]) data-svc-cat-dot="{{ $category->id }}" aria-hidden="true"></span>
                        </span>
                        <span class="cp-svc-cat-sub" data-svc-cat-sub="{{ $category->id }}">{{ $category->is_active ? 'Đang hoạt động' : 'Tạm dừng' }}</span>
                    </span>
                    <span class="cp-svc-cat-badge">{{ $catPlaces->count() }}</span>
                </button>
            @empty
                <div class="cp-svc-empty-sm">Chưa có dịch vụ.</div>
            @endforelse
            <div class="cp-svc-empty-sm" data-svc-cat-empty hidden>Không tìm thấy danh mục.</div>
        </div>
    </aside>

    {{-- Cột phải: Chi tiết & địa điểm của dịch vụ đang chọn --}}
    <section class="cp-svc-main" aria-label="Địa điểm thuộc dịch vụ">
        @forelse ($workspaceCategories as $category)
            @php
                $catPlaces = $placesMap->get($category->id, collect());
                $activeCount = $catPlaces->filter(fn ($p) => $p->is_public && $p->status === 'approved')->count();
                $pausedCount = $catPlaces->count() - $activeCount;
                $isSelected = $category->id === $selectedCategoryId;
            @endphp
            <div class="cp-svc-pane" data-svc-pane="{{ $category->id }}" @if (! $isSelected) hidden @endif>
                <header class="cp-svc-head">
                    <div class="cp-svc-selected">
                        <span class="cp-svc-sel-icon" data-service-slug="{{ $category->slug }}" data-service-name="{{ $category->name }}" data-service-image="{{ $category->imageUrl() }}" aria-hidden="true"></span>
                        <div>
                            <div class="cp-svc-sel-title">
                                <h1>{{ $category->name }}</h1>
                                <form method="POST" action="{{ route('admin.categories.status', $category) }}" data-service-status data-svc-cat-status="{{ $category->id }}" data-service-name="{{ $category->name }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($category) }}">
                                    <input type="hidden" name="is_active" value="{{ $category->is_active ? '0' : '1' }}">
                                    <button type="submit" @class(['cp-svc-cat-pill', 'is-paused' => ! $category->is_active]) title="Nhấn để bật/tắt dịch vụ">
                                        <span class="cp-svc-switch-track" aria-hidden="true"></span>
                                        <span data-status-label>{{ $category->is_active ? 'Hoạt động' : 'Tạm dừng' }}</span>
                                    </button>
                                    <small data-service-status-feedback role="status"></small>
                                </form>
                            </div>
                            <p class="cp-svc-sel-meta">{{ $catPlaces->count() }} địa điểm trực thuộc danh mục này</p>
                        </div>
                    </div>
                    <div class="cp-svc-head-actions">
                        <a class="cp-svc-btn is-outline" href="{{ route('admin.categories.edit', $category) }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            Sửa dịch vụ
                        </a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Xóa dịch vụ {{ $category->name }}?">
                            @csrf @method('DELETE')
                            <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($category) }}">
                            <button type="submit" class="cp-svc-btn is-danger">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                Xóa
                            </button>
                        </form>
                        <a class="cp-svc-btn is-primary" href="{{ route('admin.places.create', ['category_id' => $category->id]) }}">+ Thêm địa điểm</a>
                    </div>
                </header>

                <div class="cp-svc-toolbar">
                    <div class="cp-svc-search-box is-wide">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="search" data-svc-place-search placeholder="Tìm địa điểm, địa chỉ..." aria-label="Tìm địa điểm trong {{ $category->name }}" autocomplete="off">
                    </div>
                    <div class="cp-svc-toolbar-right">
                        <select class="cp-svc-sort" data-svc-sort aria-label="Sắp xếp địa điểm">
                            <option value="nearest" selected>Gần nhất</option>
                            <option value="farthest">Xa nhất</option>
                            <option value="name">Sắp xếp: A–Z</option>
                        </select>
                        <div class="cp-svc-tabs" role="group" aria-label="Lọc trạng thái địa điểm">
                            <button type="button" class="cp-svc-tab is-active" data-svc-status-tab="all">Tất cả (<span data-cnt-all>{{ $catPlaces->count() }}</span>)</button>
                            <button type="button" class="cp-svc-tab" data-svc-status-tab="active">Hoạt động (<span data-cnt-active>{{ $activeCount }}</span>)</button>
                            <button type="button" class="cp-svc-tab" data-svc-status-tab="paused">Tạm dừng (<span data-cnt-paused>{{ $pausedCount }}</span>)</button>
                        </div>
                    </div>
                </div>

                <div class="cp-admin-table-wrap">
                    <table class="cp-svc-table">
                        <thead>
                            <tr>
                                <th scope="col">Địa điểm</th>
                                <th scope="col" class="col-status">Trạng thái</th>
                                <th scope="col" class="col-actions">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($catPlaces as $place)
                                @php($active = $place->is_public && $place->status === 'approved')
                                <tr
                                    data-svc-place-row
                                    data-place-state="{{ $active ? 'active' : 'paused' }}"
                                    data-place-search="{{ mb_strtolower($place->name.' '.$place->address, 'UTF-8') }}"
                                    data-place-name="{{ mb_strtolower($place->name, 'UTF-8') }}"
                                    data-lat="{{ $place->latitude }}"
                                    data-lng="{{ $place->longitude }}"
                                >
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
                                                <strong>{{ $place->name }} <span class="cp-svc-dist" data-place-dist hidden></span></strong>
                                                <small>{{ $place->address }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Trạng thái">
                                        <form method="POST" action="{{ route('admin.places.visibility', $place) }}" data-place-status data-place-name="{{ $place->name }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}">
                                            <input type="hidden" name="is_public" value="{{ $active ? '0' : '1' }}">
                                            <button
                                                type="submit"
                                                @class(['cp-svc-switch-btn', 'is-paused' => ! $active])
                                                aria-pressed="{{ $active ? 'true' : 'false' }}"
                                                aria-label="{{ $active ? 'Tạm dừng' : 'Kích hoạt' }} địa điểm {{ $place->name }}"
                                                @disabled($place->status !== 'approved' || (! $category->is_active && ! $active))
                                                title="{{ $place->status !== 'approved' ? 'Cần duyệt địa điểm trước khi kích hoạt' : (! $category->is_active ? 'Dịch vụ đang tạm dừng' : 'Nhấn để đổi trạng thái') }}"
                                            >
                                                <span class="cp-svc-switch-track" aria-hidden="true"></span>
                                                <span data-status-label>{{ $active ? 'Hoạt động' : 'Tạm dừng' }}</span>
                                            </button>
                                            <small data-service-status-feedback role="status"></small>
                                        </form>
                                    </td>
                                    <td data-label="Thao tác">
                                        <div class="cp-svc-row-actions">
                                            <a class="cp-svc-act is-edit" href="{{ route('admin.places.edit', $place) }}">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                Sửa
                                            </a>
                                            <form method="POST" action="{{ route('admin.places.destroy', $place) }}" data-confirm="Chuyển địa điểm {{ $place->name }} vào thùng rác và ẩn khỏi trang tra cứu?">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}">
                                                <button type="submit" class="cp-svc-act is-del">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                                    Xóa
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr data-svc-empty><td colspan="3"><div class="cp-svc-empty">Danh mục này chưa có địa điểm nào.</div></td></tr>
                            @endforelse
                            @if ($catPlaces->isNotEmpty())
                                <tr data-svc-empty hidden><td colspan="3"><div class="cp-svc-empty">Không tìm thấy địa điểm phù hợp.</div></td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="cp-svc-empty" style="padding:60px 20px;">Chưa có dịch vụ nào. Nhấn <strong>+ Thêm</strong> ở cột bên trái để tạo mới.</div>
        @endforelse
    </section>
</div>
