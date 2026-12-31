<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    protected $redirectRoute = 'login';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => [
                'required', 'string', 'not_regex:/\x00/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Mật khẩu tối đa 72 byte.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.max' => 'Email tối đa 254 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.not_regex' => 'Mật khẩu chứa ký tự không hợp lệ.',
        ];
    }

    public function authenticate(): void
    {
        $key = 'login:'.hash('sha256', $this->string('email').'|'.$this->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            event(new Lockout($this));
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Bạn đã thử quá nhiều lần. Vui lòng đợi {$seconds} giây.",
            ])->redirectTo(route('login'));
        }

        $email = $this->validated('email');
        $password = $this->validated('password');
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'Chưa có tài khoản với email này. Vui lòng kiểm tra lại email hoặc đăng ký mới.',
            ])->redirectTo(route('login'));
        }

        if (! $user->dang_hoat_dong) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'Tài khoản này hiện đang bị tạm khóa.',
            ])->redirectTo(route('login'));
        }

        if (! Hash::check($password, (string) $user->getAuthPassword())) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'password' => 'Mật khẩu không chính xác. Vui lòng kiểm tra lại hoặc chọn Quên mật khẩu.',
            ])->redirectTo(route('login'));
        }

        Auth::guard('web')->login($user, false);
        RateLimiter::clear($key);
    }
}
