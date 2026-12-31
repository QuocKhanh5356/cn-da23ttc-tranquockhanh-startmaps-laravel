<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlaceImagesRequest;
use App\Http\Requests\Admin\PlaceRequest;
use App\Http\Requests\Admin\RecordActionRequest;
use App\Models\Place;
use App\Repositories\CategoryRepository;
use App\Repositories\PlaceRepository;
use App\Services\AdminPlaceImagesService;
use App\Services\AdminPlaceService;
use App\Support\AdminRecordVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlaceController extends Controller
{
    public function __construct(private PlaceRepository $places, private CategoryRepository $categories) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
            'status' => ['nullable', Rule::in(['approved', 'pending', 'rejected'])],
            'view' => ['nullable', Rule::in(['active', 'trash'])],
        ]);

        return view('admin.places.index', $this->places->listing($filters));
    }

    private function form(Place $place): View
    {
        $this->places->loadImages($place);

        return view('admin.places.form', [
            'place' => $place,
            'categories' => $this->categories->options(),
            'revision' => $place->exists ? AdminRecordVersion::token($place) : null,
            'imageRevision' => $place->exists ? AdminPlaceImagesService::version($place) : null,
        ]);
    }

    public function create(Request $request): View
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
        ]);

        return $this->form(new Place(['category_id' => $filters['category_id'] ?? null]));
    }

    public function images(PlaceImagesRequest $request, Place $place, AdminPlaceImagesService $service): RedirectResponse
    {
        $service->update($place, $request->validated());

        return to_route('admin.places.edit', $place)->withFragment('place-photos')->with('status', 'Đã cập nhật ảnh địa điểm.');
    }

    public function store(PlaceRequest $request, AdminPlaceService $service, AdminPlaceImagesService $images): RedirectResponse
    {
        $data = $request->validated();
        $place = DB::transaction(function () use ($request, $service, $images, $data): Place {
            $place = $service->save($data, $request->user('web'));
            if ($request->boolean('photo_editor')) {
                $place->refresh();
                $images->update($place, array_merge($data, [
                    'revision' => AdminRecordVersion::token($place),
                    'image_revision' => AdminPlaceImagesService::version($place),
                ]));
            }

            return $place;
        });

        return to_route('admin.places.edit', $place)->with('status', 'Đã thêm địa điểm. Bạn có thể mở trang tra cứu để kiểm tra khi địa điểm được công khai.');
    }

    public function edit(Request $request, Place $place): View
    {
        return $this->form($place)->with('returnUrl', $this->returnUrl($request, $place, $request->headers->get('referer')));
    }

    private function returnUrl(Request $request, Place $place, ?string $target): string
    {
        $fallback = route('admin.categories.index', ['category_id' => $place->category_id], false);
        if (! $target || preg_match('/[\\\\\x00-\x20\x7f]/', $target)) {
            return $fallback;
        }
        $origin = $request->getSchemeAndHttpHost();
        if (str_starts_with($target, $origin.'/')) {
            $target = substr($target, strlen($origin));
        }
        if (! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return $fallback;
        }
        $path = parse_url($target, PHP_URL_PATH);
        if (in_array($path, [route('admin.places.edit', $place, false), route('admin.places.update', $place, false)], true)) {
            return $fallback;
        }

        return $target;
    }

    public function exploreActions(Place $place): JsonResponse
    {
        return response()->json([
            'name' => $place->name,
            'revision' => AdminRecordVersion::token($place),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(PlaceRequest $request, Place $place, AdminPlaceService $service, AdminPlaceImagesService $images): RedirectResponse
    {
        $data = $request->validated();
        if ($request->boolean('photo_editor')) {
            $images->update($place, $data, fn (Place $locked) => $service->save($data, $request->user('web'), $locked));
        } else {
            $place = $service->save($data, $request->user('web'), $place);
        }

        return redirect($this->returnUrl($request, $place, $data['return_to'] ?? null))->with('status', 'Đã cập nhật địa điểm.');
    }

    public function visibility(RecordActionRequest $request, Place $place, AdminPlaceService $service): RedirectResponse|JsonResponse
    {
        $service->visibility($place, (bool) $request->validated('is_public'), $request->validated('revision'));
        if ($request->expectsJson()) {
            $place->refresh();

            return response()->json(['is_public' => $place->is_public, 'revision' => AdminRecordVersion::token($place)]);
        }

        return to_route('admin.places.index')->with('status', 'Đã cập nhật trạng thái công khai.');
    }

    public function destroy(RecordActionRequest $request, Place $place, AdminPlaceService $service): RedirectResponse|JsonResponse
    {
        $categoryId = $place->category_id;
        $service->delete($place, $request->validated('revision'));
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã chuyển địa điểm vào thùng rác.']);
        }

        return to_route('admin.categories.index', ['category_id' => $categoryId])->with('status', 'Đã chuyển địa điểm vào thùng rác.');
    }

    public function restore(RecordActionRequest $request, Place $place, AdminPlaceService $service): RedirectResponse
    {
        $service->restore($place, $request->validated('revision'));

        return to_route('admin.places.index', ['view' => 'trash'])->with('status', 'Đã khôi phục địa điểm ở chế độ ẩn. Kiểm tra thông tin trước khi bật công khai.');
    }

    public function forceDestroy(RecordActionRequest $request, Place $place, AdminPlaceService $service): RedirectResponse
    {
        $service->forceDelete($place, $request->validated('revision'));

        return to_route('admin.places.index', ['view' => 'trash'])->with('status', 'Đã xóa vĩnh viễn địa điểm.');
    }

    public function restoreAll(AdminPlaceService $service): RedirectResponse
    {
        $trashed = Place::onlyTrashed()->get();
        foreach ($trashed as $place) {
            $service->restore($place, AdminRecordVersion::token($place));
        }

        return to_route('admin.places.index', ['view' => 'trash'])
            ->with('status', $trashed->isEmpty() ? 'Thùng rác đang trống.' : "Đã khôi phục {$trashed->count()} địa điểm ở chế độ ẩn.");
    }

    public function emptyTrash(AdminPlaceService $service): RedirectResponse
    {
        $trashed = Place::onlyTrashed()->get();
        foreach ($trashed as $place) {
            $service->forceDelete($place, AdminRecordVersion::token($place));
        }

        return to_route('admin.places.index', ['view' => 'trash'])
            ->with('status', $trashed->isEmpty() ? 'Thùng rác đang trống.' : "Đã xóa vĩnh viễn {$trashed->count()} địa điểm trong thùng rác.");
    }
}
