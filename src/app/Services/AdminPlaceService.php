<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\PlaceRepository;
use App\Support\AdminRecordVersion;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Lưu địa điểm, đổi chế độ công khai và xử lý khôi phục hoặc xóa. */
class AdminPlaceService
{
    public function __construct(private PlaceRepository $places, private CategoryRepository $categories) {}

    private function checkPublication(Place $place, bool $public, Category $category): void
    {
        if ($public && $place->status !== 'approved') {
            throw ValidationException::withMessages(['is_public' => 'Chỉ địa điểm đã duyệt mới được công khai. Chỉnh sửa thông tin không thay thế bước duyệt đề xuất.']);
        }
        if ($public && ! $category->is_active) {
            throw ValidationException::withMessages(['is_public' => 'Danh mục đang tắt. Chọn danh mục đang hoạt động hoặc tắt công khai địa điểm.']);
        }
    }

    private function category(int $id): Category
    {
        $category = $this->categories->shared($id);
        if (! $category) {
            throw ValidationException::withMessages(['category_id' => 'Danh mục không còn tồn tại. Vui lòng chọn lại.']);
        }

        return $category;
    }

    public function save(array $data, User $admin, ?Place $place = null): Place
    {
        return DB::transaction(function () use ($data, $admin, $place): Place {
            $new = $place === null;
            if (! $new) {
                $place = $this->places->locked($place->id);
                AdminRecordVersion::check($place, $data['revision']);
                if ((int) $data['category_id'] !== (int) $place->category_id) {
                    throw ValidationException::withMessages(['category_id' => 'Dịch vụ được khóa khi chỉnh sửa địa điểm.']);
                }
            } else {
                $place = new Place;
                // Điểm do admin trực tiếp nhập được xác nhận tại bước lưu; đề xuất của user sẽ có luồng riêng.
                $place->submitted_by = $admin->id;
                $place->status = 'approved';
            }
            $category = $this->category((int) $data['category_id']);
            $public = (bool) $data['is_public'];
            $this->checkPublication($place, $public, $category);
            $place->fill(Arr::only($data, ['name', 'category_id', 'address', 'description', 'latitude', 'longitude']));
            $place->is_public = $public;
            if (array_key_exists('phone', $data)) {
                $details = $place->thong_tin_bo_sung ?? [];
                $phone = $data['phone'] ?? '';
                if (($details['phone'] ?? '') !== $phone) {
                    unset($details['phone_source']);
                }
                $details['phone'] = $phone;
                $place->thong_tin_bo_sung = $details;
            }
            if ($new) {
                $place->reviewed_by = $admin->id;
                $place->reviewed_at = now();
            }
            $this->places->save($place);

            return $place;
        });
    }

    public function visibility(Place $place, bool $public, string $revision): void
    {
        DB::transaction(function () use ($place, $public, $revision): void {
            $locked = $this->places->locked($place->id);
            AdminRecordVersion::check($locked, $revision);
            $this->checkPublication($locked, $public, $this->category($locked->category_id));
            $locked->is_public = $public;
            $this->places->save($locked);
        });
    }

    public function delete(Place $place, string $revision): void
    {
        DB::transaction(function () use ($place, $revision): void {
            $locked = $this->places->locked($place->id);
            AdminRecordVersion::check($locked, $revision);
            $locked->is_public = false;
            $this->places->save($locked);
            $this->places->remove($locked);
        });
    }

    public function restore(Place $place, string $revision): void
    {
        DB::transaction(function () use ($place, $revision): void {
            $locked = $this->places->locked($place->id, true);
            AdminRecordVersion::check($locked, $revision);
            if (! $locked->trashed()) {
                throw ValidationException::withMessages(['place' => 'Địa điểm này không nằm trong thùng rác.']);
            }
            // Khôi phục dữ liệu trước; admin quyết định công khai bằng thao tác riêng.
            $locked->is_public = false;
            $this->places->restore($locked);
        });
    }

    public function forceDelete(Place $place, string $revision): void
    {
        DB::transaction(function () use ($place, $revision): void {
            $locked = $this->places->locked($place->id, true);
            AdminRecordVersion::check($locked, $revision);
            if (! $locked->trashed()) {
                throw ValidationException::withMessages(['place' => 'Chỉ có thể xóa vĩnh viễn địa điểm đang trong thùng rác.']);
            }
            $paths = $this->places->removePermanently($locked);
            DB::afterCommit(function () use ($paths): void {
                foreach ($paths as $path) {
                    try {
                        Storage::disk('place_images')->delete($path);
                    } catch (\Throwable $error) {
                        report($error);
                    }
                }
            });
        });
    }
}
