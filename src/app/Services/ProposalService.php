<?php

namespace App\Services;

use App\Models\Place;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\PlaceRepository;
use App\Support\PlaceImagePath;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Tiếp nhận thông tin và ảnh do người dùng gửi để quản trị viên duyệt. */
class ProposalService
{
    public function __construct(private PlaceRepository $places, private CategoryRepository $categories) {}

    public function submit(array $data, User $user): Place
    {
        $paths = [];
        $disk = Storage::disk('place_images');
        try {
            return DB::transaction(function () use ($data, $user, $disk, &$paths): Place {
                $category = $this->categories->shared($data['category_id']);
                if (! $category?->is_active) {
                    throw ValidationException::withMessages(['category_id' => 'Loại tiện ích không còn hoạt động. Vui lòng chọn lại.']);
                }
                $place = new Place(Arr::only($data, ['category_id', 'name', 'address', 'description', 'latitude', 'longitude']));
                $place->submitted_by = $user->id;
                $place->status = 'pending';
                $place->is_public = false;
                if (array_key_exists('phone', $data)) {
                    $place->thong_tin_bo_sung = ['phone' => $data['phone'] ?? ''];
                }
                $this->places->save($place);
                $this->storeImageFiles($place, $data['images'] ?? [], $disk, $paths);

                return $place;
            });
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                try {
                    $disk->delete($path);
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw $error;
        }
    }

    /** Xóa đề xuất chưa duyệt/bị từ chối hoặc gỡ khỏi danh sách đóng góp nếu đã duyệt công khai. */
    public function remove(Place $place): void
    {
        if ($place->status === 'approved') {
            $place->submitted_by = null;
            $place->save();

            return;
        }

        $paths = $place->images()->pluck('duong_dan')->all();
        DB::transaction(function () use ($place): void {
            $place->images()->delete();
            $place->moderationLogs()->delete();
            $place->delete();
        });

        $disk = Storage::disk('place_images');
        foreach ($paths as $path) {
            try {
                $disk->delete($path);
            } catch (Throwable $error) {
                report($error);
            }
        }
    }

    /** Cập nhật bộ ảnh mới cho đề xuất chưa duyệt. */
    public function replaceImages(Place $place, array $files): void
    {
        $newPaths = [];
        $oldPaths = $place->images()->pluck('duong_dan')->all();
        $disk = Storage::disk('place_images');
        try {
            DB::transaction(function () use ($place, $files, $disk, &$newPaths): void {
                $place->images()->delete();
                $this->storeImageFiles($place, $files, $disk, $newPaths);
            });
        } catch (Throwable $error) {
            foreach ($newPaths as $path) {
                try {
                    $disk->delete($path);
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw $error;
        }

        foreach ($oldPaths as $path) {
            try {
                $disk->delete($path);
            } catch (Throwable $error) {
                report($error);
            }
        }
    }

    private function storeImageFiles(Place $place, array $files, $disk, array &$paths): void
    {
        $folder = PlaceImagePath::categoryFolder($place->category);
        $nextSeq = PlaceImagePath::nextSequence($disk, $folder);
        foreach ($files as $index => $file) {
            $mime = $file->getMimeType();
            $extension = PlaceImagePath::extensionForMime($mime);
            if (! $extension) {
                throw ValidationException::withMessages(['images' => 'Ảnh tải lên không hợp lệ.']);
            }
            $path = PlaceImagePath::build($folder, $nextSeq++, $extension);
            $paths[] = $path;
            $stream = fopen($file->getRealPath(), 'rb');
            try {
                if (! $disk->put($path, $stream)) {
                    throw new \RuntimeException('Cannot store proposal image.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
            $this->places->addImage($place, ['path' => $path, 'mime_type' => $mime,
                'size' => $file->getSize(), 'sort_order' => $index]);
        }
    }
}
