<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_routes_are_admin_only(): void
    {
        $profile = route('admin.profile');
        $this->get($profile)->assertRedirect(route('admin.login'));
        $this->put($profile, [])->assertRedirect(route('admin.login'));
        $this->put(route('admin.profile.password'), [])->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());
        $this->get($profile)->assertForbidden();
        $this->put($profile, [])->assertForbidden();
        $this->put(route('admin.profile.password'), [])->assertForbidden();
    }

    public function test_admin_can_rename_their_account_and_update_the_login_email_with_current_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $other = User::factory()->create();
        $profile = route('admin.profile');
        $this->actingAs($admin)->get($profile)->assertOk()->assertSee('Profil admin')->assertSee($admin->email);
        $this->put($profile, ['name' => 'Admin Baru', 'email' => $admin->email])->assertRedirect($profile);
        $this->assertSame('Admin Baru', $admin->fresh()->name);

        $this->from($profile)->put($profile, ['name' => 'Tidak tersimpan', 'email' => 'baru@example.test'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('Admin Baru', $admin->fresh()->name);
        $this->put($profile, ['name' => 'Admin Baru', 'email' => $other->email, 'current_password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->put($profile, [
            'name' => 'Admin Cetak', 'email' => 'baru@example.test', 'current_password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect($profile);
        $this->get($profile)->assertOk()->assertSee('Admin Cetak')->assertSee('baru@example.test');
        $this->assertNull($admin->fresh()->email_verified_at);

        $this->post(route('admin.logout'));
        $this->post(route('admin.authenticate'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->post(route('admin.authenticate'), ['email' => 'baru@example.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_password_update_requires_confirmation_and_keeps_the_current_session_active(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $profile = route('admin.profile');
        $passwordRoute = route('admin.profile.password');
        $oldHash = $admin->getAuthPassword();
        $this->actingAs($admin)->get($profile)->assertOk();

        $newPassword = 'uji-Edelweis-2026';
        $data = ['current_password' => 'password', 'password' => $newPassword, 'password_confirmation' => $newPassword];
        $this->from($profile)->put($passwordRoute, array_replace($data, ['current_password' => 'keliru']))
            ->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.current_password');
        $this->put($passwordRoute, array_replace($data, ['password_confirmation' => 'tidak sama']))
            ->assertSessionHasErrors('password');
        $this->assertSame($oldHash, $admin->fresh()->getAuthPassword());

        $this->put($passwordRoute, $data)->assertSessionHasNoErrors()->assertRedirect($profile);
        $this->assertTrue(Hash::check($newPassword, $admin->fresh()->getAuthPassword()));
        $this->get($profile)->assertOk();
        $this->assertAuthenticatedAs($admin);

        $this->withSession(['password_hash_web' => $oldHash])->get($profile)->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->post(route('admin.authenticate'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->post(route('admin.authenticate'), ['email' => $admin->email, 'password' => $newPassword])
            ->assertRedirect($profile);
    }
}
