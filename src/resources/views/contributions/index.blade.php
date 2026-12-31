@extends('layouts.map')
@section('title', 'Đóng góp | StartMaps')
@section('page', 'contributions')
@section('panel-title', 'Đóng góp')
@section('personal-panel')
@php
    $statuses = ['all' => 'Tất cả', 'pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối'];
@endphp
<div class="cp-contributions">
    <svg class="cp-contrib-symbols" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <symbol id="contrib-pin" viewBox="0 0 24 24"><path d="M12 21.5s7-6.3 7-11.8a7 7 0 1 0-14 0c0 5.5 7 11.8 7 11.8Z" fill="currentColor" fill-opacity=".14"/><path d="M12 7v5.5M9.25 9.75h5.5"/></symbol>
    </svg>
    <div class="cp-contrib-workspace">
        <section class="cp-contrib-panel" aria-label="Đóng góp của bạn">
            <a class="cp-contrib-primary cp-contrib-add" href="{{ route('proposals.create') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.5s7-6.3 7-11.8a7 7 0 1 0-14 0c0 5.5 7 11.8 7 11.8Z" fill="currentColor" fill-opacity=".18"/><path d="M12 7v5.5M9.25 9.75h5.5"/></svg>Thêm địa điểm</a>
            <form method="GET" action="{{ route('proposals.index') }}" class="cp-contrib-filter-form">
                <nav class="cp-contrib-tabs" aria-label="Lọc theo trạng thái">
                    @foreach ($statuses as $status => $label)
                        <a href="{{ route('proposals.index', ['status' => $status, 'q' => $filters['q'], 'sort' => $filters['sort']]) }}" data-contrib-tab="{{ $status }}" @class(['is-active' => $filters['status'] === $status]) @if($filters['status'] === $status) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$status === 'all' ? 'total' : $status] }}</span></a>
                    @endforeach
                </nav>
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            </form>
            @include('auth.partials.errors')
            <div class="cp-contrib-list" data-contrib-list>
                @forelse ($places as $place)
                    <article class="cp-contrib-row">
                        <div class="cp-contrib-row-header">
                            <span class="cp-contrib-category-icon" data-contribution-category="{{ $place->category->slug }}" data-category-name="{{ $place->category->name }}" data-category-image="{{ $place->category->imageUrl() }}" aria-hidden="true"><svg viewBox="0 0 24 24"><use href="#contrib-pin"/></svg></span>
                            <h3><a href="{{ route('proposals.show', $place) }}">{{ $place->name }}</a></h3>
                            <div class="cp-contrib-row-status">
                                @include('contributions.partials.status')
                                <time datetime="{{ $place->created_at->toIso8601String() }}">{{ $place->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</time>
                            </div>
                        </div>
                        <div class="cp-contrib-row-main">
                            <p>{{ $place->category->name }} · {{ $place->address }}</p>
                        </div>
                        <div class="cp-contrib-actions">
                            <a class="cp-contrib-detail" href="{{ route('proposals.show', $place) }}">{{ $place->status === 'rejected' ? 'Xem phản hồi' : 'Xem chi tiết' }}</a>
                            <button type="button" class="cp-contrib-delete" data-delete-proposal="{{ route('proposals.destroy', $place) }}" aria-label="Xóa đóng góp {{ $place->name }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>
                                <span>Xóa</span>
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="cp-contrib-empty"><svg aria-hidden="true"><use href="#contrib-pin"/></svg><h3>{{ $counts['total'] ? 'Chưa có đóng góp trong mục này' : 'Chưa có đóng góp' }}</h3><p>{{ $counts['total'] ? 'Chọn trạng thái khác để xem đóng góp.' : 'Địa điểm bạn gửi sẽ xuất hiện tại đây.' }}</p>
                    </div>
                @endforelse
            </div>
            @if($places->hasPages())
                <nav class="cp-contrib-pagination" aria-label="Phân trang đóng góp">
                    <span>Hiển thị {{ $places->firstItem() }}–{{ $places->lastItem() }} trong {{ $places->total() }} đóng góp</span>
                    <div>
                        @if($places->onFirstPage())<span class="is-disabled" aria-disabled="true">‹</span>@else<a href="{{ $places->previousPageUrl() }}" rel="prev" aria-label="Trang trước">‹</a>@endif
                        @foreach(range(max(1, $places->currentPage() - 2), min($places->lastPage(), $places->currentPage() + 2)) as $page)
                            <a href="{{ $places->url($page) }}" @class(['is-active' => $page === $places->currentPage()]) @if($page === $places->currentPage()) aria-current="page" @endif aria-label="Trang {{ $page }}">{{ $page }}</a>
                        @endforeach
                        @if($places->hasMorePages())<a href="{{ $places->nextPageUrl() }}" rel="next" aria-label="Trang sau">›</a>@else<span class="is-disabled" aria-disabled="true">›</span>@endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</div>
@endsection


