<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminDeactivationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_deactivate_another_admin_and_revoke_tokens(): void
    {
        $actor = $this->admin();
        $target = $this->admin();
        $oldRememberToken = $target->remember_token;
        $reset = Password::createToken($target);

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $target), ['is_active' => '0'])->assertSessionHasNoErrors();

        $this->assertFalse($target->fresh()->is_active);
        $this->assertNotSame($oldRememberToken, $target->fresh()->remember_token);
        $this->assertFalse(Password::tokenExists($target, $reset));
        $this->assertAuthenticatedAs($actor);
    }

    public function test_inactive_admin_cannot_log_in(): void
    {
        $target = $this->admin();
        $target->forceFill(['is_active' => false])->save();

        $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_existing_inactive_admin_session_is_logged_out_on_next_request(): void
    {
        $target = $this->admin();
        $target->forceFill(['is_active' => false])->save();

        $this->actingAs($target)->get('/admin')->assertRedirectToRoute('login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $actor = $this->admin();

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $actor), ['is_active' => '0'])->assertSessionHasErrors('user');

        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_reactivated_admin_can_sign_in_again(): void
    {
        $actor = $this->admin();
        $target = $this->admin();
        $target->forceFill(['is_active' => false])->save();

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $target), ['is_active' => '1'])->assertSessionHasNoErrors();

        $this->assertTrue($target->fresh()->is_active);
        $this->post('/logout');
        $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertRedirectToRoute('admin.dashboard');
    }

    public function test_regular_user_cannot_change_admin_status(): void
    {
        $target = $this->admin();

        $this->actingAs(User::factory()->create())->patch(route('admin.usuarios.status', $target), ['is_active' => '0'])->assertForbidden();

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_guest_cannot_change_admin_status(): void
    {
        $target = $this->admin();

        $this->patch(route('admin.usuarios.status', $target), ['is_active' => '0'])->assertRedirectToRoute('login');

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_admin_deactivation_action_does_not_modify_regular_accounts(): void
    {
        $actor = $this->admin();
        $target = User::factory()->create();

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $target), ['is_active' => '0'])->assertNotFound();

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_invalid_status_does_not_change_access(): void
    {
        $actor = $this->admin();
        $target = $this->admin();

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $target), ['is_active' => 'invalid'])->assertSessionHasErrors('is_active');

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_deactivation_deletes_existing_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $actor = $this->admin();
        $target = $this->admin();
        DB::table('sessions')->insert(['id' => 'stale-admin-session', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $target), ['is_active' => '0'])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'stale-admin-session']);
    }

    public function test_inactive_admin_does_not_receive_password_reset_link(): void
    {
        Notification::fake();
        $target = $this->admin();
        $target->forceFill(['is_active' => false])->save();

        $this->post('/recuperar-senha', ['email' => $target->email])->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_inactive_admin_cannot_reuse_an_old_password_reset_token(): void
    {
        $target = $this->admin();
        $reset = Password::createToken($target);
        $password = $target->password;
        $target->forceFill(['is_active' => false])->save();

        $this->post('/redefinir-senha', ['email' => $target->email, 'token' => $reset, 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'])->assertSessionHasErrors('email');

        $this->assertSame($password, $target->fresh()->password);
        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_admin_list_shows_status_and_deactivation_controls(): void
    {
        $actor = $this->admin();
        $this->admin();

        $this->actingAs($actor)->get('/admin/usuarios?perfil=admin')->assertOk()->assertSee('Desativar administrador')->assertSee('Sua conta')->assertSee('Ativo');
    }
}
