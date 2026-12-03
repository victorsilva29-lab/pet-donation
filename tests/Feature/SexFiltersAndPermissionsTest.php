<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SexFiltersAndPermissionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(string $sex = 'Fêmea', array $attributes = []): Pet
    {
        return Pet::create(array_replace(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => $sex, 'description' => 'Uma gata carinhosa.', 'status' => 'available', 'city' => 'Palmas', 'state' => 'TO', 'address' => 'Rua da ONG, 100'], $attributes));
    }

    private function adoption(User $user, Pet $pet, string $status = 'pending'): Adoption
    {
        return Adoption::create(['user_id' => $user->id, 'pet_id' => $pet->id, 'message' => 'Tenho um lar seguro para receber este pet.', 'status' => $status, 'finalized_at' => in_array($status, Adoption::FINAL_STATUSES, true) ? now() : null]);
    }

    #[TestWith(['recentes', ['Luna', 'Amora']])]
    #[TestWith(['antigos', ['Amora', 'Luna']])]
    #[TestWith(['nome', ['Amora', 'Luna']])]
    public function test_public_catalog_orders_matching_pets(string $order, array $names): void
    {
        $this->pet('Fêmea', ['name' => 'Amora']);
        $this->pet('Fêmea', ['name' => 'Luna']);
        $this->pet('Macho', ['name' => 'Rex']);

        $this->get('/pets?sexo=Fêmea&ordem='.$order)->assertOk()
            ->assertViewHas('pets', fn ($pets) => $pets->pluck('name')->all() === $names);
    }

    public function test_catalog_species_totals_exclude_hidden_pets(): void
    {
        $this->pet();
        $this->pet('Macho', ['species' => 'Cachorro', 'status' => 'reserved']);
        $this->pet('Fêmea', ['status' => 'adopted']);
        $this->pet()->forceFill(['archived_at' => now(), 'inactivation_reason' => 'Tratamento'])->save();

        $this->get('/pets')->assertOk()->assertViewHas('speciesCounts', fn ($counts) => $counts->sum() === 2 && (int) $counts->get('Gato') === 1);
    }

    public function test_catalog_rejects_unknown_order(): void
    {
        $this->from('/pets')->get('/pets?ordem=invalida')->assertRedirect('/pets')->assertSessionHasErrors('ordem');
    }

    #[TestWith(['/pets', 'Macho'])]
    #[TestWith(['/pets', 'Fêmea'])]
    #[TestWith(['/admin/pets', 'Macho'])]
    #[TestWith(['/admin/pets', 'Fêmea'])]
    public function test_pet_lists_filter_by_sex(string $path, string $sex): void
    {
        $matching = $this->pet($sex);
        $this->pet($sex === 'Macho' ? 'Fêmea' : 'Macho');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get($path.'?'.http_build_query(['sexo' => $sex]))->assertOk()->assertViewHas('pets', fn ($pets) => $pets->modelKeys() === [$matching->id])->assertSee('name="sexo"', false);
    }

    #[TestWith(['/admin/adocoes', 'pending'])]
    #[TestWith(['/admin/historico', 'approved'])]
    public function test_admin_adoption_lists_filter_by_pet_sex(string $path, string $status): void
    {
        $owner = User::factory()->create();
        $matching = $this->adoption($owner, $this->pet('Fêmea'), $status);
        $this->adoption($owner, $this->pet('Macho'), $status);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($path.'?'.http_build_query(['sexo' => 'Fêmea']))->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$matching->id])->assertSee('name="sexo"', false);
    }

    public function test_user_filters_combine_name_species_size_sex_status_and_date(): void
    {
        $user = User::factory()->create();
        $pet = $this->pet();
        $matching = $this->adoption($user, $pet);
        $this->adoption($user, $this->pet('Macho'));
        $this->adoption($user, $this->pet('Fêmea', ['species' => 'Cachorro']));
        $this->adoption($user, $this->pet('Fêmea', ['size' => 'Grande']));
        $this->adoption($user, $this->pet('Fêmea', ['name' => 'Mel']));
        $this->adoption($user, $pet, 'rejected');
        $old = $this->adoption($user, $pet);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->adoption(User::factory()->create(), $pet);
        $date = now(Adoption::DISPLAY_TIMEZONE)->format('Y-m-d');
        $filters = ['nome' => 'Luna', 'tipo' => 'Gato', 'sexo' => 'Fêmea', 'porte' => 'Pequeno', 'status' => 'pending', 'data_inicio' => $date, 'data_fim' => $date];

        $this->actingAs($user)->get('/minhas-solicitacoes?'.http_build_query($filters))->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$matching->id])->assertSee('Limpar filtros');
    }

    public function test_user_filters_never_expose_other_users_requests(): void
    {
        $user = User::factory()->create();
        $pet = $this->pet();
        $own = $this->adoption($user, $pet);
        $other = User::factory()->create();
        $this->adoption($other, $pet);

        $this->actingAs($user)->get('/minhas-solicitacoes?'.http_build_query(['user_id' => $other->id, 'sexo' => 'Fêmea']))->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$own->id]);
    }

    public function test_user_filters_have_clear_empty_result_message(): void
    {
        $user = User::factory()->create();
        $this->adoption($user, $this->pet());

        $this->actingAs($user)->get('/minhas-solicitacoes?sexo=Macho')->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->isEmpty())->assertSee('Nenhuma solicitação encontrada');
    }

    #[TestWith(['/pets'])]
    #[TestWith(['/admin/pets'])]
    #[TestWith(['/admin/adocoes'])]
    #[TestWith(['/admin/historico'])]
    public function test_invalid_sex_is_rejected_without_server_error(string $path): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($path.'?sexo[]=Macho')->assertSessionHasErrors('sexo');
    }

    public function test_personal_filters_reject_invalid_sex_and_date_range(): void
    {
        $this->actingAs(User::factory()->create())->get('/minhas-solicitacoes?sexo=invalid&data_inicio=2026-11-05&data_fim=2026-11-04')->assertSessionHasErrors(['sexo', 'data_fim']);
    }

    public function test_administrator_cannot_submit_adoption_request(): void
    {
        $pet = $this->pet();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('adoptions.store', $pet), ['message' => 'Tenho um lar seguro para receber este pet.'])->assertForbidden();

        $this->assertDatabaseCount('adoptions', 0);
        $this->assertSame('available', $pet->fresh()->status);
    }

    public function test_admin_pet_details_show_management_actions_instead_of_adoption_form(): void
    {
        $pet = $this->pet();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('pets.show', $pet))->assertOk()->assertSee('Gerenciar solicitações')->assertSee('Editar pet')->assertDontSee('Enviar solicitação de adoção')->assertDontSee('name="message"', false);
    }

    public function test_admin_cannot_access_personal_adoptions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/minhas-solicitacoes')->assertForbidden();
    }

    #[TestWith(['reserved'])]
    #[TestWith(['approved'])]
    public function test_existing_administrator_request_cannot_be_approved_or_completed(string $decision): void
    {
        $pet = $this->pet();
        $owner = User::factory()->create(['role' => 'admin']);
        $adoption = $this->adoption($owner, $pet);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch(route('admin.adocoes.update', $adoption), ['status' => $decision, 'terms_signed' => '1', 'pet_delivered' => '1'])->assertSessionHasErrors('adoption');

        $this->assertSame('pending', $adoption->fresh()->status);
        $this->assertSame('available', $pet->fresh()->status);
        $this->get('/admin/adocoes')->assertOk()->assertSee('conta administrativa')->assertDontSee('Aprovar solicitação — reservar por 7 dias');
    }

    public function test_administrator_cannot_use_personal_cancellation_endpoint(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $adoption = $this->adoption($admin, $this->pet());

        $this->actingAs($admin)->patch(route('user.adocoes.cancel', $adoption))->assertForbidden();

        $this->assertSame('pending', $adoption->fresh()->status);
    }

    public function test_gallery_opens_overlay_and_does_not_use_crop_style(): void
    {
        $pet = $this->pet();
        $pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/full-photo.png', 'is_cover' => true]);

        $this->get(route('pets.show', $pet))->assertOk()->assertSee('Ampliar foto de Luna')->assertSee('pet-photo-dialog')->assertDontSee('object-fit:cover')->assertDontSee('target="_blank"', false);
    }
}
