<?php

namespace App\Services;

use App\Models\Place;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\PlaceRepository;
use App\Support\AdminRecordVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Xử lý quyết định duyệt, từ chối và xóa đề xuất đã từ chối. */
class ProposalReviewService
{
    public function __construct(private PlaceRepository $places, private CategoryRepository $categories) {}

    public function decide(Place $place, array $data, User $admin): void
    {
        abort_unless($admin->isAdmin(), 403);
        DB::transaction(function () use ($place, $data, $admin): void {
            $locked = $this->places->locked($place->id);
            AdminRecordVersion::check($locked, $data['revision']);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Đề xuất này đã được xử lý. Hãy tải lại trang để xem kết quả.']);
            }
            $approve = $data['decision'] === 'approve';
            $public = $approve && (bool) ($data['is_public'] ?? false);
            $category = $this->categories->sharedRequired($locked->category_id);
            if ($public && ! $category->is_active) {
                throw ValidationException::withMessages(['is_public' => 'Danh mục đang tắt. Bỏ chọn công khai hoặc sửa danh mục trước khi duyệt.']);
            }
            $reason = $approve ? null : trim((string) ($data['reason'] ?? ''));
            if (! $approve && $reason === '') {
                throw ValidationException::withMessages(['reason' => 'Hãy nhập lý do từ chối.']);
            }
            $locked->status = $approve ? 'approved' : 'rejected';
            $locked->is_public = $public;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now();
            $locked->rejection_reason = $reason;
            $this->places->save($locked);
            $this->places->addModerationLog($locked, ['reviewed_by' => $admin->id, 'decision' => $locked->status,
                'reason' => $reason, 'created_at' => now()]);
        });
    }

    public function deleteRejected(Place $place, string $revision): void
    {
        DB::transaction(function () use ($revision, $place): void {
            $locked = $this->places->locked($place->id);
            AdminRecordVersion::check($locked, $revision);
            if ($locked->status !== 'rejected') {
                throw ValidationException::withMessages(['decision' => 'Chỉ có thể xóa đóng góp đã từ chối.']);
            }
            $locked->is_public = false;
            $this->places->save($locked);
            $this->places->remove($locked);
        });

    }
}
