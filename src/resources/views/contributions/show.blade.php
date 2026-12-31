@extends('contributions.layout')
@section('title', 'Chi tiết đóng góp | StartMaps')
@section('compact-proposal', 'true')
@section('flash', '')

@section('proposal-content')
<article class="cp-submission">
    <a class="cp-submission-back" href="{{ route('proposals.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 6-6m-6 6 6 6"/></svg><span>Quay lại</span></a>

    @if (session('status'))
        <div class="cp-submission-flash" role="status">{{ session('status') }}</div>
    @endif
    @include('auth.partials.errors')

    <header class="cp-submission-header-card">
        <div class="cp-submission-title-row">
            <h1>{{ $place->name }}</h1>
            @include('contributions.partials.status')
        </div>
        <time datetime="{{ $place->created_at->toIso8601String() }}">Gửi lúc {{ $place->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('H:i · d/m/Y') }}</time>
    </header>

    <section class="cp-submission-info">
        <h2>Thông tin địa điểm</h2>
        <dl>
            <div>
                <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>Dịch vụ</dt>
                <dd>{{ $place->category->name }}</dd>
            </div>
            <div>
                <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>Địa chỉ</dt>
                <dd>{{ $place->address }}</dd>
            </div>
            @if ($phone = $place->thong_tin_bo_sung['phone'] ?? null)
                <div>
                    <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>Số điện thoại</dt>
                    <dd>{{ $phone }}</dd>
                </div>
            @endif
        </dl>

        @if (filled($place->description))
            <p class="cp-preserve-lines cp-submission-desc">{{ $place->description }}</p>
        @endif

        <div class="cp-submission-photos">
            <h3>Ảnh địa điểm</h3>
            @if ($place->images->isNotEmpty())
                <div class="cp-image-gallery">
                    @foreach ($place->images as $image)
                        <a href="{{ route('place-images.show', $image) }}" target="_blank" rel="noopener">
                            <img src="{{ route('place-images.show', $image) }}" alt="Ảnh {{ $loop->iteration }} của {{ $place->name }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @else
                <div class="cp-submission-empty-photo" aria-label="Chưa có ảnh">
                    <span class="cp-empty-question" aria-hidden="true">?</span>
                    <p>Chưa có ảnh địa điểm</p>
                </div>
            @endif

            @if ($place->status !== 'approved')
                <form class="cp-submission-upload" method="POST" action="{{ route('proposals.images', $place) }}" enctype="multipart/form-data">
                    @csrf
                    <label for="proposal-images-update">Cập nhật ảnh (tối đa 3 ảnh, JPG/PNG/WebP)</label>
                    <div class="cp-submission-upload-row">
                        <input id="proposal-images-update" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
                        <button type="submit" class="cp-submission-upload-btn">Cập nhật ảnh</button>
                    </div>
                </form>
            @endif
        </div>
    </section>

    @if ($place->status === 'rejected' && filled($place->rejection_reason))
        <section class="cp-submission-rejection" aria-label="Lý do từ chối">
            <div class="cp-submission-rejection-head">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <h3>Lý do từ chối</h3>
            </div>
            <p class="cp-preserve-lines">{{ $place->rejection_reason }}</p>
            <a class="cp-submission-resubmit" href="{{ route('proposals.create') }}">Gửi lại đề xuất mới</a>
        </section>
    @endif
</article>
@endsection
