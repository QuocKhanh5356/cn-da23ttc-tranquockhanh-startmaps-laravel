<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordActionRequest;
use App\Http\Requests\Admin\ReviewProposalRequest;
use App\Models\Category;
use App\Models\Place;
use App\Repositories\ProposalReviewRepository;
use App\Services\ProposalReviewService;
use App\Support\AdminRecordVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProposalReviewController extends Controller
{
    public function __construct(private ProposalReviewRepository $proposals) {}

    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])],
            'q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
            'selected' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);
        $status = $data['status'] ?? 'pending';
        $sort = $data['sort'] ?? 'newest';
        ['counts' => $counts, 'places' => $places, 'selected' => $selected] = $this->proposals->workspace($data, $request->except('page'));
        $revision = $selected ? AdminRecordVersion::token($selected) : null;
        $categories = Category::orderBy('ten')->get(['id', 'ten']);
        $pendingCount = (int) ($counts['pending'] ?? 0);

        return view('admin.contributions.index', compact('places', 'status', 'sort', 'pendingCount', 'counts', 'categories', 'selected', 'revision'));
    }

    public function show(Request $request, Place $place): View
    {
        $status = $this->proposals->queueQuery(Place::query(), $place->status)->whereKey($place->id)->exists() ? $place->status : 'all';
        $request->merge(['selected' => $place->id, 'status' => $status]);

        return $this->index($request);
    }

    public function store(ReviewProposalRequest $request, Place $place, ProposalReviewService $service): RedirectResponse
    {
        $service->decide($place, $request->validated(), $request->user('web'));

        if ($request->boolean('workspace')) {
            $filters = $request->safe()->only(['q', 'category_id', 'sort']);
            $status = $request->validated('review_status', 'pending');
            $next = $this->proposals->queueQuery($this->proposals->reviewQuery($filters), $status)->whereKeyNot($place->id);
            $direction = ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc';
            $nextId = $next->orderBy($status === 'approved' ? 'ngay_duyet' : 'ngay_tao', $direction)->orderBy('id', $direction)->value('id');

            return to_route('admin.reviews.index', array_filter(array_merge($filters, ['status' => $status, 'selected' => $nextId]), fn ($value) => $value !== null && $value !== ''))
                ->with('status', $request->input('decision') === 'approve' ? 'Đã duyệt đóng góp.' : 'Đã từ chối và lưu lý do cho người đóng góp.');
        }

        return redirect()->route('admin.reviews.show', $place)->with('status', $request->input('decision') === 'approve' ? 'Đã duyệt đề xuất.' : 'Đã từ chối đề xuất và lưu lý do cho người gửi.');
    }

    public function destroy(RecordActionRequest $request, Place $place, ProposalReviewService $service): RedirectResponse
    {
        $service->deleteRejected($place, $request->validated('revision'));

        return to_route('admin.reviews.index', ['status' => 'rejected'])->with('status', 'Đã chuyển đóng góp vào thùng rác.');
    }
}
