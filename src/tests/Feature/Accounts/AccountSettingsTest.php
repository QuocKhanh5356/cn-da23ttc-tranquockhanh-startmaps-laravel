<?php

namespace Tests\Feature\Accounts;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AccountSettingsTest extends AccountTestCase
{
    public function test_user_can_update_email_to_unique_address(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($user, 'web')
            ->withSession(['auth_version' => $user->auth_version])
            ->from(route('account.show'))
            ->patch(route('account.email.update'), ['email' => 'taken@example.com'])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('email');

        $this->actingAs($user, 'web')
            ->withSession(['auth_version' => $user->auth_version])
            ->from(route('account.show'))
            ->patch(route('account.email.update'), ['email' => ' NEW-ADMIN@EXAMPLE.COM '])
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('status');

        $this->assertSame('new-admin@example.com', $user->fresh()->email);
    }

    public function test_user_can_update_password_with_valid_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password'), 'auth_version' => 1]);

        $this->actingAs($user, 'web')
            ->withSession(['auth_version' => $user->auth_version])
            ->from(route('account.show'))
            ->patch(route('account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user, 'web')
            ->withSession(['auth_version' => $user->auth_version])
            ->from(route('account.show'))
            ->patch(route('account.password.update'), [
                'current_password' => 'old-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('status');

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('new-password-123', $fresh->password));
        $this->assertSame(2, $fresh->auth_version);
    }
}
