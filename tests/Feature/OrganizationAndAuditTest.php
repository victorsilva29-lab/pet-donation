<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\AuditLog;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrganizationAndAuditTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function pet(): Pet
    {
        return Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa.', 'status' => 'available']);
    }

    public function test_admin_configures_public_ong_contact_without_changing_mail_sender(): void
    {
        $admin = $this->admin();
        $sender = config('mail.from.address');

        $mapUrl = 'https://maps.app.goo.gl/local-da-ong';
        $this->actingAs($admin)->put(route('admin.organization.update'), ['name' => 'ONG Exemplo', 'email' => 'contato@example.test', 'phone' => '(63) 99999-0000', 'address_street' => 'Rua da ONG', 'address_number' => '50', 'address_neighborhood' => 'Centro', 'address_city' => 'Palmas', 'address_state' => 'TO', 'address_postal_code' => '77000-000', 'map_url' => $mapUrl, 'opening_hours' => 'Segunda a sexta, 9h às 17h'])->assertSessionHasNoErrors();

        $this->get('/contato')->assertOk()->assertSee('ONG Exemplo')->assertSee('contato@example.test')->assertSee('(63) 99999-0000')->assertSee('9h às 17h')->assertSee('Rua da ONG, 50, Centro, Palmas, TO, 77000-000')->assertSee('href="'.$mapUrl.'"', false);
        $this->assertDatabaseCount('organization_settings', 1);
        $this->assertDatabaseHas('organization_settings', ['address_street' => 'Rua da ONG', 'address_number' => '50', 'address_city' => 'Palmas', 'address_state' => 'TO', 'map_url' => $mapUrl]);
        $this->assertSame($sender, config('mail.from.address'));
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'organization_updated']);
    }

    public function test_repeated_ong_updates_keep_a_single_public_record(): void
    {
        $this->actingAs($this->admin())->put(route('admin.organization.update'), ['name' => 'Primeiro nome'])->assertSessionHasNoErrors();

        $this->put(route('admin.organization.update'), ['name' => 'Nome atualizado'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('organization_settings', 1);
        $this->get('/contato')->assertOk()->assertSee('Nome atualizado')->assertDontSee('Primeiro nome');
    }

    public function test_legacy_organization_address_is_split_into_editable_fields(): void
    {
        OrganizationSetting::create(['name' => 'ONG', 'address' => 'Cidade Paraiso do Tocantins, Bairro: Centro, N:60, Endereço Rua 8']);

        $this->actingAs($this->admin())->get(route('admin.organization.edit'))->assertOk()
            ->assertSee('name="address_street" class="form-control" value="Rua 8"', false)
            ->assertSee('name="address_number" class="form-control" value="60"', false)
            ->assertSee('name="address_neighborhood" class="form-control" value="Centro"', false)
            ->assertSee('name="address_city" class="form-control" value="Paraiso do Tocantins"', false);
    }

    public function test_saving_organization_address_clears_legacy_value_that_would_return(): void
    {
        OrganizationSetting::create(['name' => 'ONG', 'address' => 'Cidade Paraiso do Tocantins, Bairro: Centro, N:60, Endereço Rua 8']);

        $fields = ['name' => 'ONG', 'address_street' => '', 'address_number' => '', 'address_neighborhood' => '', 'address_complement' => '', 'address_city' => '', 'address_state' => '', 'address_postal_code' => '', 'map_url' => 'https://maps.app.goo.gl/local-da-ong'];
        $this->actingAs($this->admin())->put(route('admin.organization.update'), $fields)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('organization_settings', ['id' => 1, 'address' => null, 'map_url' => 'https://maps.app.goo.gl/local-da-ong']);
        $this->get(route('admin.organization.edit'))->assertOk()->assertDontSee('Cidade Paraiso do Tocantins')->assertDontSee('Rua 8');
    }

    public function test_invalid_public_contact_is_not_saved(): void
    {
        $this->actingAs($this->admin())->put(route('admin.organization.update'), ['name' => 'ONG', 'email' => 'invalid', 'phone' => '<script>', 'map_url' => 'https://example.com/localizacao'])->assertSessionHasErrors(['email', 'phone', 'map_url']);

        $this->assertDatabaseCount('organization_settings', 0);
    }

    #[TestWith(['/contato'])]
    #[TestWith(['/perguntas-frequentes'])]
    #[TestWith(['/adocao-responsavel'])]
    #[TestWith(['/privacidade'])]
    public function test_public_information_page_renders_without_login(string $path): void
    {
        $this->get($path)->assertOk();
    }

    #[TestWith(['/admin/ong'])]
    #[TestWith(['/admin/atividades'])]
    public function test_private_management_pages_forbid_regular_users(string $path): void
    {
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    }

    public function test_regular_user_cannot_change_organization_data(): void
    {
        $this->actingAs(User::factory()->create())->put(route('admin.organization.update'), ['name' => 'Unauthorized'])->assertForbidden();

        $this->assertDatabaseCount('organization_settings', 0);
    }

    public function test_guest_must_sign_in_to_view_audit_logs(): void
    {
        $this->get('/admin/atividades')->assertRedirectToRoute('login');
    }

    public function test_approval_and_pickup_record_actor_without_password_or_private_message(): void
    {
        OrganizationSetting::create(['address_street' => 'Rua da ONG', 'address_number' => '50', 'address_city' => 'Palmas', 'address_state' => 'TO']);
        $pet = $this->pet();
        $request = Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Mensagem privada do interessado.', 'status' => 'pending']);
        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('admin.adocoes.update', $request), ['status' => 'reserved'])->assertSessionHasNoErrors();

        $this->patch(route('admin.adocoes.update', $request), ['status' => 'approved', 'terms_signed' => '1', 'pet_delivered' => '1'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'reservation_approved', 'subject_id' => $request->id]);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'adoption_completed', 'subject_label' => 'Luna']);
        $this->get('/admin/atividades')->assertOk()->assertSee($admin->name)->assertSee('Retirada confirmada')->assertDontSee('Mensagem privada do interessado.');
    }

    public function test_deactivating_admin_records_responsible_administrator(): void
    {
        $actor = $this->admin();
        $target = $this->admin();

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $target), ['is_active' => '0'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['actor_id' => $actor->id, 'actor_name' => $actor->name, 'action' => 'admin_deactivated', 'subject_id' => $target->id]);
    }

    public function test_failed_action_does_not_create_audit_record(): void
    {
        $actor = $this->admin();

        $this->actingAs($actor)->patch(route('admin.usuarios.status', $actor), ['is_active' => '0'])->assertSessionHasErrors('user');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_activity_list_filters_and_paginates(): void
    {
        $actor = $this->admin();
        $this->actingAs($actor);
        foreach (range(1, 23) as $number) {
            AuditLog::record('pet_archived', 'pet', $number, 'Pet '.$number);
        }
        AuditLog::record('organization_updated', 'organization', 1, 'ONG');

        $this->get('/admin/atividades?acao=pet_archived&page=2')->assertOk()->assertViewHas('activities', fn ($rows) => $rows->total() === 23 && $rows->count() === 3);
    }

    public function test_user_adoptions_pagination_does_not_expose_other_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $pet = $this->pet();
        foreach (range(1, 14) as $number) {
            Adoption::create(['user_id' => $user->id, 'pet_id' => $pet->id, 'message' => 'Meu pedido '.$number, 'status' => 'pending']);
        }
        Adoption::create(['user_id' => $other->id, 'pet_id' => $pet->id, 'message' => 'Pedido de outra pessoa.', 'status' => 'pending']);

        $this->actingAs($user)->get('/minhas-solicitacoes?page=2')->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->total() === 14 && $rows->count() === 2)->assertDontSee('Pedido de outra pessoa.');
    }

    public function test_ong_public_text_is_escaped(): void
    {
        OrganizationSetting::create(['name' => '<script>alert(1)</script>']);

        $this->get('/contato')->assertOk()->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }
}
