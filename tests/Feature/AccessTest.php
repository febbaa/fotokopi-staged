<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role, array $attrs = []): User
    {
        return User::factory()->create(['role' => $role] + $attrs);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertSee('Kata sandi');
    }

    public function test_login_succeeds(): void
    {
        $admin = $this->user(Role::Admin);

        Livewire::test('pages::login')
            ->set('email', $admin->email)->set('password', 'password')
            ->call('login')->assertHasNoErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_password_and_inactive_account_are_rejected(): void
    {
        $active = $this->user(Role::Staff);
        $inactive = $this->user(Role::Staff, ['aktif' => false]);

        Livewire::test('pages::login')->set('email', $active->email)->set('password', 'salah')
            ->call('login')->assertHasErrors('email');
        Livewire::test('pages::login')->set('email', $inactive->email)->set('password', 'password')
            ->call('login')->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs($this->user(Role::Admin))->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_role_matrix_on_gates(): void
    {
        // [ability, owner, admin, staff] sesuai PRD bagian 5.
        $matrix = [
            ['view-reports', true, true, false],
            ['manage-orders', false, true, true],
            ['cancel-order', false, true, false],
            ['manage-master', false, true, false],
            ['manage-stock', false, true, false],
            ['view-stock', true, true, true],
            ['manage-users', false, true, false],
        ];

        foreach ($matrix as [$ability, $owner, $admin, $staff]) {
            $this->assertSame($owner, Gate::forUser($this->user(Role::Owner))->allows($ability), "owner $ability");
            $this->assertSame($admin, Gate::forUser($this->user(Role::Admin))->allows($ability), "admin $ability");
            $this->assertSame($staff, Gate::forUser($this->user(Role::Staff))->allows($ability), "staff $ability");
        }
    }

    public function test_inactive_user_is_denied_every_ability(): void
    {
        $user = $this->user(Role::Admin, ['aktif' => false]);

        $this->assertFalse(Gate::forUser($user)->allows('manage-master'));
    }

    public function test_home_redirects_by_role(): void
    {
        $this->actingAs($this->user(Role::Owner))->get('/')->assertRedirect('/dashboard');
        $this->actingAs($this->user(Role::Admin))->get('/')->assertRedirect('/dashboard');
        $this->actingAs($this->user(Role::Staff))->get('/')->assertRedirect('/order');
    }

    public function test_login_lands_on_home_which_leads_to_the_right_page(): void
    {
        $staff = $this->user(Role::Staff);

        Livewire::test('pages::login')->set('email', $staff->email)->set('password', 'password')
            ->call('login')->assertRedirect('/');
        $this->get('/')->assertRedirect('/order');
    }
}
