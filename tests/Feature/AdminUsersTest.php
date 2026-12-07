<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function data(): array
    {
        return ['name' => 'Nova Administradora', 'email' => 'new-admin@example.test', 'password' => 'strongpassword123', 'password_confirmation' => 'strongpassword123'];
    }

    public function test_administrator_creates_another_admin_and_keeps_current_session(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.usuarios.store'), $this->data())->assertRedirectToRoute('admin.usuarios', ['perfil' => 'admin'])->assertSessionHasNoErrors();

        $created = User::where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'admin_created', 'subject_id' => $created->id, 'subject_label' => $created->name]);
        $this->assertSame('admin', $created->role);
        $this->assertTrue(Hash::check('strongpassword123', $created->password));
        $this->assertAuthenticatedAs($admin);
        $this->post('/logout');
        $this->post('/login', ['email' => $created->email, 'password' => 'strongpassword123'])->assertRedirectToRoute('admin.dashboard');
    }

    public function test_new_admin_role_is_fixed_even_if_another_role_is_submitted(): void
    {
        $this->actingAs($this->admin())->post(route('admin.usuarios.store'), $this->data() + ['role' => 'user'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'new-admin@example.test', 'role' => 'admin']);
    }

    public function test_admin_creation_normalizes_email_and_rejects_case_variant_duplicates(): void
    {
        $admin = $this->admin();
        $data = array_replace($this->data(), ['email' => '  NOVO-ADMIN@EXAMPLE.TEST ']);

        $this->actingAs($admin)->post(route('admin.usuarios.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'novo-admin@example.test', 'role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.usuarios.store'), array_replace($data, ['email' => 'Novo-Admin@example.test']))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 2);
    }

    #[TestWith(['GET', '/admin/usuarios'])]
    #[TestWith(['GET', '/admin/usuarios/novo-administrador'])]
    #[TestWith(['POST', '/admin/usuarios/administradores'])]
    public function test_regular_users_cannot_manage_or_create_admins(string $method, string $path): void
    {
        $this->actingAs(User::factory()->create())->call($method, $path, $this->data())->assertForbidden();

        $this->assertDatabaseCount('users', 1);
    }

    #[TestWith(['GET', '/admin/usuarios/novo-administrador'])]
    #[TestWith(['POST', '/admin/usuarios/administradores'])]
    public function test_guests_must_sign_in_to_manage_admins(string $method, string $path): void
    {
        $this->call($method, $path, $this->data())->assertRedirectToRoute('login');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_creation_rejects_duplicate_email_and_password_mismatch(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.usuarios.store'), array_replace($this->data(), ['email' => $admin->email, 'password_confirmation' => 'different']))->assertSessionHasErrors(['email' => 'Este e-mail já está cadastrado.', 'password' => 'A confirmação da senha não confere.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_list_defaults_to_regular_users_and_counts_roles_separately(): void
    {
        $admin = $this->admin();
        $users = User::factory()->count(3)->create();

        $response = $this->actingAs($admin)->get('/admin/usuarios')->assertOk()->assertViewHas('totalRegularUsers', 3)->assertViewHas('totalAdmins', 1)->assertViewHas('totalUsers', 4)->assertViewHas('usuarios', fn ($rows) => $rows->count() === 3 && $rows->every(fn ($user) => $user->role === 'user'));
        $response->assertSee($users->first()->maskedEmail())->assertDontSee($users->first()->email)->assertDontSee($admin->email)
            ->assertSee('E-mail protegido por privacidade')->assertSee('title="E-mail protegido por privacidade"', false);
    }

    public function test_role_filter_can_show_only_administrators(): void
    {
        $admin = $this->admin();
        User::factory()->count(2)->create();

        $this->actingAs($admin)->get('/admin/usuarios?perfil=admin')->assertOk()->assertViewHas('usuarios', fn ($rows) => $rows->modelKeys() === [$admin->id])->assertViewHas('totalRegularUsers', 2);
    }

    public function test_role_filter_can_show_all_accounts(): void
    {
        $admin = $this->admin();
        User::factory()->count(2)->create();

        $this->actingAs($admin)->get('/admin/usuarios?perfil=all')->assertOk()->assertViewHas('usuarios', fn ($rows) => $rows->count() === 3);
    }

    public function test_invalid_role_filter_is_rejected(): void
    {
        $this->actingAs($this->admin())->get('/admin/usuarios?perfil[]=admin')->assertSessionHasErrors('perfil');
    }

    public function test_dashboard_user_count_excludes_admin_accounts(): void
    {
        $admin = $this->admin();
        $this->admin();
        User::factory()->count(3)->create();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertViewHas('totalUsers', 3)->assertSee('Usuários comuns');
    }

    public function test_admin_registration_form_renders(): void
    {
        $this->actingAs($this->admin())->get(route('admin.usuarios.create'))->assertOk()->assertSee('Cadastrar administrador')->assertSee('password_confirmation');
    }
}
