<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminFiltersTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(array $attributes = []): Pet
    {
        return Pet::create(array_replace(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Médio', 'sex' => 'Fêmea', 'description' => 'Uma gata carinhosa.', 'status' => 'available'], $attributes));
    }

    private function adoption(string $status, string $name = 'Ana Silva', string $species = 'Gato', string $date = '2026-11-04 15:00:00'): Adoption
    {
        $user = User::factory()->create(['name' => $name]);
        $pet = $this->pet(['species' => $species]);
        $adoption = Adoption::create(['user_id' => $user->id, 'pet_id' => $pet->id, 'message' => 'Tenho um lar seguro para este animal.', 'status' => $status]);
        $adoption->forceFill(['created_at' => $date, 'updated_at' => $date, 'finalized_at' => in_array($status, Adoption::FINAL_STATUSES, true) ? $date : null])->save();

        return $adoption;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    #[TestWith(['/admin/adocoes', 'pending'])]
    #[TestWith(['/admin/historico', 'approved'])]
    public function test_adoption_filters_combine_adopter_status_species_and_dates(string $path, string $status): void
    {
        $matching = $this->adoption($status);
        $this->adoption($status, 'Beatriz Santos');
        $this->adoption($status, 'Ana Silva', 'Cachorro');
        $this->adoption('rejected');
        $this->adoption($status, 'Ana Silva', 'Gato', '2026-11-05 15:00:00');

        $this->actingAs($this->admin())->get($path.'?'.http_build_query(['adotante' => 'Ana', 'status' => $status, 'tipo' => 'Gato', 'data_inicio' => '2026-11-04', 'data_fim' => '2026-11-04']))
            ->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$matching->id])->assertSee('value="Ana"', false);
    }

    #[TestWith(['/admin/adocoes', 'pending'])]
    #[TestWith(['/admin/historico', 'approved'])]
    public function test_date_filter_includes_entire_day_in_brasilia_timezone(string $path, string $status): void
    {
        $early = $this->adoption($status, date: '2026-11-04 03:00:00');
        $late = $this->adoption($status, date: '2026-11-05 02:59:59');
        $this->adoption($status, date: '2026-11-04 02:59:59');
        $this->adoption($status, date: '2026-11-05 03:00:00');

        $this->actingAs($this->admin())->get($path.'?data_inicio=2026-11-04&data_fim=2026-11-04')
            ->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$late->id, $early->id]);
    }

    public function test_history_uses_finalization_date_instead_of_submission_date(): void
    {
        $adoption = $this->adoption('approved');
        $adoption->forceFill(['created_at' => '2026-10-01 15:00:00'])->save();

        $this->actingAs($this->admin())->get('/admin/historico?data_inicio=2026-11-04&data_fim=2026-11-04')
            ->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$adoption->id]);
    }

    public function test_history_includes_withdrawals_and_excludes_active_requests(): void
    {
        $withdrawn = $this->adoption('cancelled');
        $this->adoption('reserved');

        $this->actingAs($this->admin())->get('/admin/historico')
            ->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$withdrawn->id])->assertSee('Cancelada');
    }

    public function test_cancelled_status_filter_includes_all_cancellation_reasons_with_clear_labels(): void
    {
        $withdrawn = $this->adoption('cancelled');
        $withdrawn->update(['admin_note' => 'Desistência solicitada pelo usuário.']);
        $byOrganization = $this->adoption('cancelled');
        $byOrganization->update(['admin_note' => 'Solicitação cancelada porque o pet foi inativado pela ONG.']);
        $becauseAdopted = $this->adoption('cancelled');
        $becauseAdopted->update(['admin_note' => 'Esta solicitação foi cancelada porque outra pessoa adotou este pet.']);

        $this->actingAs($this->admin())->get('/admin/historico?status=cancelled')
            ->assertOk()
            ->assertViewHas('adocoes', fn ($rows) => $rows->count() === 3)
            ->assertSee('Cancelada')
            ->assertSee('Cancelada pela ONG')
            ->assertSee('Cancelada: pet adotado')
            ->assertSee('Desistência');
    }

    public function test_final_date_can_be_used_without_initial_date(): void
    {
        $matching = $this->adoption('pending');
        $this->adoption('pending', date: '2026-11-05 15:00:00');

        $this->actingAs($this->admin())->get('/admin/adocoes?data_fim=2026-11-04')
            ->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$matching->id]);
    }

    #[TestWith(['/admin/adocoes'])]
    #[TestWith(['/admin/historico'])]
    public function test_invalid_date_range_is_rejected(string $path): void
    {
        $this->actingAs($this->admin())->get($path.'?data_inicio=2026-11-05&data_fim=2026-11-04')
            ->assertSessionHasErrors(['data_fim' => 'A data final deve ser igual ou posterior à data inicial.']);
    }

    public function test_malformed_adoption_filters_are_rejected(): void
    {
        $this->actingAs($this->admin())->get('/admin/adocoes?adotante[]=Ana&status=invalid&data_inicio=not-a-date')
            ->assertSessionHasErrors(['adotante', 'status', 'data_inicio']);
    }

    public function test_pet_filters_combine_name_species_and_medium_size(): void
    {
        $matching = $this->pet(['name' => 'Luna cadastrada', 'status' => 'unavailable']);
        $this->pet(['name' => 'Luna grande', 'size' => 'Grande']);
        $this->pet(['name' => 'Luna cachorro', 'species' => 'Cachorro']);
        $this->pet(['name' => 'Mimi']);

        $this->actingAs($this->admin())->get('/admin/pets?'.http_build_query(['arquivo' => 'active', 'nome' => 'Luna', 'tipo' => 'Gato', 'porte' => 'Médio']))
            ->assertOk()->assertViewHas('pets', fn ($rows) => $rows->modelKeys() === [$matching->id])->assertSee('Luna cadastrada')->assertDontSee('Luna grande')->assertDontSee('Luna cachorro');
    }

    public function test_pet_filters_show_empty_results_without_error(): void
    {
        $this->pet();

        $this->actingAs($this->admin())->get('/admin/pets?nome=Inexistente')->assertOk()->assertViewHas('pets', fn ($rows) => $rows->isEmpty());
    }

    public function test_admin_pet_list_defaults_to_available_and_can_filter_adopted_pets(): void
    {
        $available = $this->pet(['name' => 'Luna']);
        $adopted = $this->pet(['name' => 'Toby', 'status' => 'adopted']);
        $this->pet(['name' => 'Rex', 'status' => 'reserved']);
        $inactive = $this->pet(['name' => 'Mimi']);
        $inactive->forceFill(['archived_at' => now(), 'inactivation_reason' => 'Indisponibilidade temporária'])->save();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/pets')
            ->assertOk()
            ->assertViewHas('pets', fn ($rows) => $rows->modelKeys() === [$available->id])
            ->assertSee('Pets disponíveis')
            ->assertDontSee('Toby');

        $this->get('/admin/pets?arquivo=adopted')
            ->assertOk()
            ->assertViewHas('pets', fn ($rows) => $rows->modelKeys() === [$adopted->id])
            ->assertSee('Toby')
            ->assertDontSee('Luna');

        $this->get('/admin/pets?arquivo=active')
            ->assertOk()
            ->assertViewHas('pets', fn ($rows) => $rows->count() === 3);
    }

    public function test_malformed_admin_pet_filters_are_rejected(): void
    {
        $this->actingAs($this->admin())->get('/admin/pets?nome[]=Luna&tipo[]=Gato&porte=invalid')->assertSessionHasErrors(['nome', 'tipo', 'porte']);
    }

    public function test_public_pet_details_use_organization_location(): void
    {
        OrganizationSetting::create(['address_street' => 'Rua da ONG', 'address_number' => '100', 'address_city' => 'São Paulo', 'address_state' => 'SP']);
        $pet = $this->pet();

        $this->get(route('pets.show', $pet))->assertOk()->assertSee('São Paulo')->assertSee('SP')->assertSee('Rua da ONG, 100')->assertSee('retirar o pet');
    }

    public function test_history_shows_pet_cover_photo(): void
    {
        $adoption = $this->adoption('approved');
        $adoption->pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/history.png', 'is_cover' => true]);

        $this->actingAs($this->admin())->get('/admin/historico')->assertOk()->assertSee('storage/pets/fotos/history.png')->assertSee('alt="Foto de Luna"', false)->assertSee($adoption->user->email);
    }

    public function test_history_shows_placeholder_when_pet_has_no_photo(): void
    {
        $this->adoption('cancelled');

        $this->actingAs($this->admin())->get('/admin/historico')->assertOk()->assertSee('Sem foto')->assertSee('Luna');
    }
}
