<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\CategoryRepository;
use App\Repositories\PlaceRepository;
use App\Support\AdminRecordVersion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Quản lý dịch vụ, ảnh đại diện và trạng thái hoạt động. */
class AdminCategoryService
{
    public function __construct(private PlaceRepository $places, private CategoryRepository $categories) {}

    public function save(array $data, ?Category $category = null): Category
    {
        $written = null;
        try {
            return DB::transaction(function () use ($data, $category, &$written): Category {
                if ($category) {
                    $category = $this->categories->locked($category->id);
                    AdminRecordVersion::check($category, $data['revision']);
                } else {
                    $category = new Category;
                }
                $category->fill(Arr::only($data, ['name', 'slug', 'description', 'is_active']));
                $this->categories->save($category);
                if ($file = $data['avatar'] ?? null) {
                    $mime = $file->getMimeType();
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
                    if (! $extension) {
                        throw ValidationException::withMessages(['avatar' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.']);
                    }
                    $oldPath = $category->avatar_path;
                    $written = $category->id.'/'.Str::uuid().'.'.$extension;
                    if (! Storage::disk('category_images')->put($written, file_get_contents($file->getRealPath()))) {
                        throw new \RuntimeException('Cannot store service image.');
                    }
                    $category->forceFill(['avatar_path' => $written, 'avatar_mime_type' => $mime]);
                    $this->categories->save($category);
                    if ($oldPath) {
                        DB::afterCommit(fn () => $this->removeImage($oldPath));
                    }
                }

                return $category;
            });
        } catch (Throwable $exception) {
            if ($written) {
                $this->removeImage($written);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['slug' => 'Mã danh mục đã được sử dụng.']);
            }
            throw $exception;
        }
    }

    private function removeImage(string $path): void
    {
        try {
            Storage::disk('category_images')->delete($path);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function setActive(Category $category, bool $active, string $revision): Category
    {
        return DB::transaction(function () use ($category, $active, $revision): Category {
            $locked = $this->categories->locked($category->id);
            AdminRecordVersion::check($locked, $revision);
            $locked->is_active = $active;
            $this->categories->save($locked);

            return $locked->refresh();
        });
    }

    public function delete(Category $category, string $revision): void
    {
        DB::transaction(function () use ($category, $revision): void {
            $locked = $this->categories->locked($category->id);
            AdminRecordVersion::check($locked, $revision);
            // Xóa mềm địa điểm không gỡ liên kết khóa ngoại với danh mục.
            if ($this->places->hasCategory($locked->id)) {
                throw ValidationException::withMessages(['category' => 'Dịch vụ còn địa điểm liên kết nên chưa thể xóa. Chọn Tạm dừng để ẩn dịch vụ khỏi trang tra cứu.']);
            }
            $this->categories->remove($locked);
            if ($locked->avatar_path) {
                DB::afterCommit(fn () => $this->removeImage($locked->avatar_path));
            }
        });
    }
}
