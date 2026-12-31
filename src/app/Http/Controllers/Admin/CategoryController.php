<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\RecordActionRequest;
use App\Models\Category;
use App\Repositories\CategoryRepository;
use App\Services\AdminCategoryService;
use App\Support\AdminRecordVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request, CategoryRepository $repository): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'place_q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
            'status' => ['nullable', Rule::in(['approved', 'pending', 'rejected'])],
            'places_page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        return view('admin.categories.index', $repository->listing($filters));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category, 'revision' => null]);
    }

    public function store(CategoryRequest $request, AdminCategoryService $service): RedirectResponse
    {
        $service->save($request->validated());

        return to_route('admin.categories.index')->with('status', 'Đã thêm danh mục.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'revision' => AdminRecordVersion::token($category)]);
    }

    public function update(CategoryRequest $request, Category $category, AdminCategoryService $service): RedirectResponse
    {
        $service->save($request->validated(), $category);

        return to_route('admin.categories.index')->with('status', 'Đã cập nhật danh mục. Trạng thái hoạt động được áp dụng ngay trên trang tra cứu.');
    }

    public function destroy(RecordActionRequest $request, Category $category, AdminCategoryService $service): RedirectResponse
    {
        $service->delete($category, $request->validated('revision'));

        return to_route('admin.categories.index')->with('status', 'Đã xóa danh mục chưa có địa điểm.');
    }

    public function status(RecordActionRequest $request, Category $category, AdminCategoryService $service): JsonResponse|RedirectResponse
    {
        $category = $service->setActive($category, (bool) $request->validated('is_active'), $request->validated('revision'));
        if ($request->expectsJson()) {
            return response()->json(['is_active' => $category->is_active, 'revision' => AdminRecordVersion::token($category)]);
        }

        return to_route('admin.categories.index')->with('status', $category->is_active ? 'Dịch vụ đã hoạt động.' : 'Đã tạm dừng dịch vụ.');
    }
}
