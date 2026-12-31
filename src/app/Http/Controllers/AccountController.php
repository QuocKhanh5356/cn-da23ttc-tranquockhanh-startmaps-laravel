<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAvatarRequest;
use App\Models\User;
use App\Repositories\AccountRepository;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('accounts.show', ['user' => $request->user('web')]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validate(
            ['email' => ['required', 'string', 'email:rfc', 'max:254', Rule::unique(User::class, 'email')->ignore($user->id)]],
            [
                'email.required' => 'Vui lòng nhập địa chỉ email mới.',
                'email.email' => 'Địa chỉ email không hợp lệ.',
                'email.max' => 'Email tối đa 254 ký tự.',
                'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            ]
        );

        $user->email = $validated['email'];
        $user->save();

        return to_route('account.show')->with('status', 'Đã cập nhật địa chỉ email mới.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $validated = $request->validate(
            [
                'current_password' => ['required', 'string', 'current_password:web'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
            [
                'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
                'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
                'password.required' => 'Vui lòng nhập mật khẩu mới.',
                'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
                'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            ]
        );

        $user->password = Hash::make($validated['password']);
        $user->remember_token = Str::random(60);
        $user->auth_version = (int) $user->auth_version + 1;
        $user->save();
        $request->session()->put('auth_version', $user->auth_version);

        return to_route('account.show')->with('status', 'Đã cập nhật mật khẩu mới.');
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

    public function savePlace(Request $request, string $place, AccountService $service): JsonResponse|RedirectResponse
    {
        $service->savePlace($request->user('web'), $place);
        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return to_route('account.saved')->with('status', 'Đã lưu địa điểm vào danh sách của bạn.');
    }

    public function unsavePlace(Request $request, string $place, AccountRepository $repository): JsonResponse|RedirectResponse
    {
        $repository->unsavePlace($request->user('web'), $place);
        if ($request->expectsJson()) {
            return response()->json(['saved' => false]);
        }

        return to_route('account.saved')->with('status', 'Đã bỏ lưu địa điểm.');
    }
}
