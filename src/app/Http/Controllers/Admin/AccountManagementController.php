<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountStatusRequest;
use App\Http\Requests\Admin\DeleteAccountRequest;
use App\Models\User;
use App\Repositories\AccountRepository;
use App\Services\AdminAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountManagementController extends Controller
{
    public function index(Request $request, AccountRepository $repository): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'role' => ['nullable', Rule::in(['all', 'user', 'admin'])],
            'status' => ['nullable', Rule::in(['all', 'active', 'locked'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'managers_page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'users_page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        ['accounts' => $accounts, 'counts' => $counts, 'displayCodes' => $displayCodes] = $repository->unifiedListing($filters);

        return view('admin.accounts.index', compact('accounts', 'counts', 'displayCodes', 'filters'));
    }

    public function avatar(User $user): StreamedResponse
    {
        $path = $user->avatar_path;
        abort_unless($path && Storage::disk('avatars')->exists($path), 404);

        return Storage::disk('avatars')->response($path, null, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(AccountStatusRequest $request, User $user, AdminAccountService $service): RedirectResponse
    {
        $active = $request->boolean('is_active');
        $changed = $service->setActive($user, $active, $request->validated('revision'), $request->user('web'));

        // Không nhận URL quay lại từ request. Sau thay đổi, danh sách mới phản ánh trạng thái mới nhất.
        return to_route('admin.accounts.index')->with('status', ! $changed ? 'Trạng thái tài khoản đã đúng với yêu cầu.' : ($active ? 'Đã mở khóa tài khoản. Người dùng cần đăng nhập lại.' : 'Đã khóa tài khoản và thu hồi các phiên đăng nhập cũ.'));
    }

    public function destroy(DeleteAccountRequest $request, User $user, AdminAccountService $service): RedirectResponse
    {
        $service->delete($user, $request->validated('revision'), $request->user('web'));

        return to_route('admin.accounts.index')->with('status', 'Đã xóa vĩnh viễn tài khoản.');
    }
}
