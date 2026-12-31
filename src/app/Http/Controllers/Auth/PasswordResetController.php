<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\SendPasswordResetLinkRequest;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const OTP_TTL_MINUTES = 5;

    private const OTP_MAX_ATTEMPTS = 5;

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function send(SendPasswordResetLinkRequest $request): RedirectResponse
    {
        $email = $request->validated('email');

        try {
            $user = User::where('email', $email)->where('dang_hoat_dong', true)->first();
            if ($user) {
                $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                Cache::put(
                    self::otpCacheKey($email),
                    [
                        'hash' => Hash::make($otp),
                        'attempts' => 0,
                        'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES)->timestamp,
                    ],
                    now()->addMinutes(self::OTP_TTL_MINUTES)
                );

                Mail::to($user->email)->send(new PasswordResetOtpMail($user, $otp, self::OTP_TTL_MINUTES));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        $request->session()->put('password_reset_email', $email);

        return to_route('password.verify');
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');
        if (! is_string($email) || $email === '') {
            return to_route('password.request');
        }

        return view('auth.verify-otp', ['email' => $email]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');
        if (! is_string($email) || $email === '') {
            return to_route('password.request')
                ->withErrors(['email' => 'Phiên xác thực đã hết hạn. Vui lòng nhập lại email.']);
        }

        $data = $request->validate(
            ['otp' => ['required', 'string', 'regex:/^\d{6}$/']],
            [
                'otp.required' => 'Vui lòng nhập mã xác thực gồm 6 chữ số.',
                'otp.regex' => 'Mã xác thực phải gồm đúng 6 chữ số.',
            ]
        );

        $cacheKey = self::otpCacheKey($email);
        $record = Cache::get($cacheKey);
        if (! is_array($record) || empty($record['hash']) || time() > (int) ($record['expires_at'] ?? 0)) {
            Cache::forget($cacheKey);

            return back()->withErrors(['otp' => 'Mã xác thực không đúng hoặc đã hết hạn. Vui lòng yêu cầu mã mới.']);
        }

        if (! Hash::check($data['otp'], (string) $record['hash'])) {
            $attempts = ((int) ($record['attempts'] ?? 0)) + 1;
            $remainingSeconds = max(1, ((int) $record['expires_at']) - time());

            if ($attempts >= self::OTP_MAX_ATTEMPTS) {
                Cache::forget($cacheKey);

                return back()->withErrors(['otp' => 'Bạn đã nhập sai quá nhiều lần. Vui lòng gửi lại mã mới.']);
            }

            $record['attempts'] = $attempts;
            Cache::put($cacheKey, $record, $remainingSeconds);

            return back()->withErrors(['otp' => 'Mã xác thực không chính xác. Vui lòng kiểm tra lại.']);
        }

        Cache::forget($cacheKey);

        $user = User::where('email', $email)->where('dang_hoat_dong', true)->first();
        if (! $user) {
            $request->session()->forget('password_reset_email');

            return to_route('password.request')
                ->withErrors(['email' => 'Tài khoản không khả dụng. Vui lòng thử lại.']);
        }

        $token = Password::broker()->createToken($user);
        $request->session()->forget('password_reset_email');

        return to_route('password.reset', ['token' => $token, 'email' => $user->email]);
    }

    public function edit(Request $request, string $token): View
    {
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:254']]);

        return view('auth.reset-password', ['token' => $token, 'email' => $data['email']]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $credentials = array_merge($request->validated(), ['dang_hoat_dong' => true]);
        $status = DB::transaction(function () use ($credentials): string {
            $locked = User::where('email', $credentials['email'])->lockForUpdate()->first();
            if (! $locked || ! $locked->is_active) {
                return Password::INVALID_USER;
            }

            return Password::broker()->reset($credentials, function (User $user, string $password): void {
                $user->password = Hash::make($password);
                $user->remember_token = Str::random(60);
                $user->auth_version = (int) $user->auth_version + 1;
                $user->save();
                event(new PasswordReset($user));
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->safe()->only('email'))->withErrors(['email' => 'Liên kết không hợp lệ, đã hết hạn hoặc đã sử dụng. Vui lòng yêu cầu mã mới.']);
        }

        return to_route('login')->with('status', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    public static function otpCacheKey(string $email): string
    {
        return 'password_reset_otp:'.hash('sha256', Str::lower(trim($email)));
    }
}
