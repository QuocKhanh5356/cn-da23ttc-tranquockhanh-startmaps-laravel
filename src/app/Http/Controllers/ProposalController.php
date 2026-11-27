<?php

namespace App\Http\Controllers;

use App\BLL\ProposalService;
use App\DAL\CategoryRepository;
use App\DAL\ProposalRepository;
use App\Http\Requests\ProposalIndexRequest;
use App\Http\Requests\StoreProposalRequest;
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
}
