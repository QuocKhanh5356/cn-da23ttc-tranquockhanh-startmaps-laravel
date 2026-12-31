<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposalIndexRequest;
use App\Http\Requests\StoreProposalRequest;
use App\Repositories\CategoryRepository;
use App\Repositories\ProposalRepository;
use App\Services\ProposalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function index(ProposalIndexRequest $request, ProposalRepository $repository): View
    {
        $filters = array_merge(['q' => '', 'status' => 'all', 'sort' => 'latest'], $request->validated());
        ['places' => $places, 'counts' => $counts] = $repository->listing($request->user('web')->id, $filters);

        return view('contributions.index', compact('places', 'counts', 'filters'));
    }

    public function create(CategoryRepository $repository): View
    {
        $categories = $repository->activeOptions();

        return view('contributions.create', compact('categories'));
    }

    public function store(StoreProposalRequest $request, ProposalService $service): RedirectResponse
    {
        try {
            $place = $service->submit($request->validated(), $request->user('web'));
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable $error) {
            report($error);

            return back()->withInput()->withErrors(['images' => 'Chưa lưu được đề xuất. Vui lòng chọn lại ảnh và thử gửi lại.']);
        }

        return redirect()->route('proposals.show', $place)->with('status', 'Đã gửi đề xuất. Admin sẽ kiểm tra trước khi công khai địa điểm.');
    }

    public function show(Request $request, string $proposal, ProposalRepository $repository): View
    {
        $place = $repository->ownedDetail($request->user('web')->id, $proposal);

        return view('contributions.show', compact('place'));
    }

    public function updateImages(Request $request, string $proposal, ProposalRepository $repository, ProposalService $service): RedirectResponse
    {
        $place = $repository->ownedDetail($request->user('web')->id, $proposal);
        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:3'],
            'images.*' => ['bail', 'required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
        ], [
            'images.required' => 'Vui lòng chọn ít nhất 1 ảnh.',
            'images.max' => 'Chỉ được tải lên tối đa 3 ảnh.',
            'images.*.image' => 'Tệp tải lên phải là hình ảnh.',
            'images.*.max' => 'Mỗi ảnh không được vượt quá 2MB.',
        ]);

        $service->replaceImages($place, $validated['images']);

        return back()->with('status', 'Đã cập nhật ảnh địa điểm.');
    }

    public function destroy(Request $request, string $proposal, ProposalRepository $repository, ProposalService $service): JsonResponse|RedirectResponse
    {
        $userId = $request->user('web')->id;
        $place = $repository->ownedDetail($userId, $proposal);
        $service->remove($place);

        if ($request->expectsJson()) {
            ['counts' => $counts] = $repository->listing($userId, ['status' => 'all', 'q' => '', 'sort' => 'latest']);

            return response()->json(['deleted' => true, 'counts' => $counts]);
        }

        return redirect()->route('proposals.index')->with('status', 'Đã xóa đóng góp khỏi danh sách.');
    }
}
