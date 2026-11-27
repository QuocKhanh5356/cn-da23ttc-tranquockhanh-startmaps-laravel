<?php

namespace App\Http\Controllers;

use App\BLL\AccountService;
use App\DAL\AccountRepository;
use App\Http\Requests\UpdateAvatarRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('accounts.show', ['user' => $request->user('web')]);
    }

    public function avatar(Request $request): StreamedResponse
    {
        $path = $request->user('web')->avatar_path;
        abort_unless($path && Storage::disk('avatars')->exists($path), 404);

        return Storage::disk('avatars')->response($path, null, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateAvatar(UpdateAvatarRequest $request, AccountService $service): JsonResponse|RedirectResponse
    {
        $path = $service->updateAvatar($request->file('avatar'), $request->user('web')->id);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã lưu ảnh đại diện.', 'url' => route('account.avatar', ['v' => md5($path)], false)]);
        }

        return to_route('account.show')->with('status', 'Đã lưu ảnh đại diện.');
    }

    public function saved(Request $request, AccountRepository $repository): View
    {
        $places = $repository->savedPlaces($request->user('web'));

        return view('accounts.saved', compact('places'));
    }

    public function savePlace(Request $request, string $place, AccountService $service): RedirectResponse
    {
        $service->savePlace($request->user('web'), $place);

        return to_route('account.saved')->with('status', 'Đã lưu địa điểm vào danh sách của bạn.');
    }

    public function unsavePlace(Request $request, string $place, AccountRepository $repository): RedirectResponse
    {
        $repository->unsavePlace($request->user('web'), $place);

        return to_route('account.saved')->with('status', 'Đã bỏ lưu địa điểm.');
    }
}
