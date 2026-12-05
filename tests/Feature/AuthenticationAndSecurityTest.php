<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_default_bronze_tier_zero_xp_and_bcrypt_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Aaliyah Mohammed',
            'email' => 'aaliyah.tt@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticated();

        $user = User::where('email', 'aaliyah.tt@example.com')->firstOrFail();
        $this->assertSame('Bronze', $user->vip_tier);
        $this->assertSame(0, (int) $user->xp_points);
        $this->assertNotSame('SecurePass123!', $user->password);
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));
    }

    public function test_duplicate_email_registration_is_rejected(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Second User',
            'email' => 'duplicate@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_login_and_logout_cleanly(): void
    {
        $user = User::factory()->create([
            'email' => 'shopper@example.com',
            'password' => Hash::make('Password1'),
        ]);

        $this->post('/login', [
            'email' => 'shopper@example.com',
            'password' => 'Password1',
        ])->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_invalid_login_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'valid@example.com',
            'password' => Hash::make('CorrectPass1'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'valid@example.com',
            'password' => 'WrongPass999',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
