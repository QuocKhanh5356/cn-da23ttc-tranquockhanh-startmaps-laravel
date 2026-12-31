<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\PasswordResetController;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class PasswordResetTest extends AuthTestCase
{
    public function test_guest_can_view_forgot_and_reset_forms(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Nhận mã xác thực');
        $this->get('/forgot-password/verify')->assertRedirect(route('password.request'));
        $this->get('/reset-password/token123?email=user%40example.com')->assertOk()->assertSee('Lưu mật khẩu mới');
    }

    public function test_reset_request_sends_hashed_six_digit_otp_and_does_not_disclose_account_existence(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'user@example.com']);

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => ' USER@EXAMPLE.COM ']);
        $known->assertRedirect(route('password.verify'))->assertSessionMissing('status');

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user): bool {
            $this->assertTrue($mail->hasTo($user->email));
            $this->assertMatchesRegularExpression('/^\d{6}$/', $mail->otp);

            $stored = Cache::get(PasswordResetController::otpCacheKey($user->email));
            $this->assertIsArray($stored);
            $this->assertNotSame($mail->otp, $stored['hash']);
            $this->assertTrue(Hash::check($mail->otp, $stored['hash']));

            return true;
        });

        $this->post('/forgot-password', ['email' => 'missing@example.com'])
            ->assertRedirect(route('password.verify'))
            ->assertSessionMissing('status');
        Mail::assertSentCount(1);
    }

    public function test_locked_account_does_not_receive_an_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.verify'))
            ->assertSessionMissing('status');

        Mail::assertNothingSent();
        $this->assertNull(Cache::get(PasswordResetController::otpCacheKey($user->email)));
    }

    public function test_valid_otp_redirects_to_reset_password_form_and_consumes_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'otp-user@example.com']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.verify'));

        $this->get(route('password.verify'))
            ->assertOk()
            ->assertSee('Nhập mã xác thực')
            ->assertSee('Nhập mã xác thực đã được gửi tới email của bạn. Mã có hiệu lực trong vòng 5 phút.');

        $sentOtp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$sentOtp): bool {
            $sentOtp = $mail->otp;

            return true;
        });

        $this->post(route('password.verify.submit'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');

        $response = $this->post(route('password.verify.submit'), ['otp' => $sentOtp]);
        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('/reset-password/', $location);
        $this->assertStringContainsString('email=otp-user%40example.com', $location);
        $this->assertNull(Cache::get(PasswordResetController::otpCacheKey($user->email)));
    }

    public function test_valid_reset_accepts_numeric_password_revokes_old_sessions_and_cannot_be_reused(): void
    {
        $user = User::factory()->create(['auth_version' => 7, 'remember_token' => 'old-token']);
        $token = Password::broker()->createToken($user);
        $data = ['email' => $user->email, 'token' => $token, 'password' => '88888888', 'password_confirmation' => '88888888'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertTrue(Hash::check('88888888', $user->fresh()->password));
        $this->assertSame(8, $user->fresh()->auth_version);
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertDatabaseCount('ma_dat_lai_mat_khau', 0);
        $this->assertGuest();
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_expired_or_mismatched_tokens_cannot_change_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $original = $user->password;
        $token = Password::broker()->createToken($user);
        $data = ['email' => $other->email, 'token' => $token, 'password' => '88888888', 'password_confirmation' => '88888888'];
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->travel(61)->minutes();
        $this->post('/reset-password', array_merge($data, ['email' => $user->email]))->assertSessionHasErrors('email');
        $this->assertSame($original, $user->fresh()->password);
    }

    public function test_short_or_unconfirmed_password_is_rejected_without_consuming_token(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);
        $this->post('/reset-password', ['email' => $user->email, 'token' => $token, 'password' => '1234567', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Password::broker()->tokenExists($user, $token));
    }

    public function test_otp_email_renders_startmap_branding_code_and_security_notice(): void
    {
        $user = User::factory()->create(['name' => 'Trần Quốc Khánh']);
        $mail = new PasswordResetOtpMail($user, '383717', 5);
        $mail->assertHasSubject('[StartMaps] Mã xác thực đặt lại mật khẩu: 383717');
        $mail->assertSeeInHtml('STARTMAPS');
        $mail->assertSeeInHtml('Trần Quốc Khánh');
        $mail->assertSeeInHtml('383717');
        $mail->assertSeeInHtml('5 phút');
        $mail->assertSeeInHtml('Lưu ý bảo mật');
    }
}
