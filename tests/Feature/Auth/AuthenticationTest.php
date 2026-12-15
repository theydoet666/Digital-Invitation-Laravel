<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_role_cannot_be_spoofed(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'super_admin',
            'status' => 'suspended',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertTrue(Hash::check('Password123', $user->password));
    }

    public function test_customer_and_admin_redirected_to_respective_dashboards(): void
    {
        $customer = User::factory()->create([
            'password' => Hash::make('Secret123'),
            'role' => UserRole::Customer,
        ]);

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'Secret123',
        ])->assertRedirect(route('customer.dashboard'));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $admin = User::factory()->admin()->create([
            'password' => Hash::make('Secret123'),
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Secret123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Secret123'),
            'status' => UserStatus::Inactive,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_role_based_access_control_is_enforced(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/dashboard')->assertOk();

        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $this->actingAs($superAdmin)->get('/admin/dashboard')->assertOk();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Secret123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'WrongPass1',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'WrongPass1',
        ])->assertStatus(429);
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPass123'),
        ]);

        $this->actingAs($user)
            ->put('/profile', [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'phone' => '0811111111',
            ])
            ->assertRedirect();

        $this->assertSame('Nama Baru', $user->fresh()->name);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
    }
}
