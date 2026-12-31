<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\AccountRepository;
use App\Repositories\PlaceRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Đăng ký, cập nhật ảnh đại diện và kiểm tra địa điểm trước khi lưu vào tài khoản. */
class AccountService
{
    public function __construct(private AccountRepository $accounts, private PlaceRepository $places) {}

    public function updateAvatar(UploadedFile $file, int $userId): string
    {
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages(['avatar' => 'Không đọc được ảnh đại diện.']);
        }
        $output = imagecreatetruecolor(512, 512);
        imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
        $size = min(imagesx($image), imagesy($image));
        imagecopyresampled($output, $image, 0, 0, (int) floor((imagesx($image) - $size) / 2), (int) floor((imagesy($image) - $size) / 2), 512, 512, $size, $size);
        ob_start();
        imagepng($output);
        $bytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($output);
        $path = Str::uuid().'.png';
        $disk = Storage::disk('avatars');
        $disk->put($path, $bytes);
        try {
            $previous = DB::transaction(function () use ($userId, $path): ?string {
                $user = $this->accounts->locked($userId);
                $previous = $user->avatar_path;
                $user->avatar_path = $path;
                $this->accounts->save($user);

                return $previous;
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
        if ($previous) {
            try {
                $disk->delete($previous);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $path;
    }

    public function savePlace(User $user, string $place): void
    {
        $record = $this->places->publicQuery()->findOrFail($place);
        $this->accounts->savePlace($user, $record->id);

    }

    public function register(array $data): User
    {
        $user = new User(array_intersect_key($data, array_flip(['name', 'email'])));
        $user->password = Hash::make($data['password']);
        $user->role = 'user';
        $user->is_active = true;

        try {
            $this->accounts->save($user);
        } catch (UniqueConstraintViolationException $exception) {
            // UNIQUE trong MySQL vẫn bảo vệ khi hai request đăng ký cùng lúc.
            throw ValidationException::withMessages(['email' => 'Email này đã được đăng ký.']);
        }

        return $user;
    }
}
