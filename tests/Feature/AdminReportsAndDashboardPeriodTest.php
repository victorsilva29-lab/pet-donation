<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminReportsAndDashboardPeriodTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function pet(string $name, string $status = 'available'): Pet
    {
        return Pet::create([
            'name' => $name,
            'species' => 'Cachorro',
            'age' => '2 anos',
            'size' => 'Médio',
            'sex' => 'Fêmea',
            'description' => 'Animal de teste para relatório.',
            'status' => $status,
        ]);
    }

    private function adoption(string $name, string $status = 'pending', string $date = '2026-11-04 15:00:00'): Adoption
    {
        $pet = $this->pet($name, $status === 'approved' ? 'adopted' : ($status === 'reserved' ? 'reserved' : 'available'));
        $adoption = Adoption::create([
            'user_id' => User::factory()->create(['name' => 'Adotante '.$name])->id,
            'pet_id' => $pet->id,
            'message' => 'Tenho condições para cuidar deste animal.',
            'status' => $status,
        ]);
        $adoption->forceFill([
            'created_at' => $date,
            'updated_at' => $date,
            'finalized_at' => in_array($status, Adoption::FINAL_STATUSES, true) ? $date : null,
        ])->save();

        return $adoption;
    }

    public function test_pet_report_and_totals_use_all_filtered_records_not_only_current_page(): void
    {
        foreach (range(1, 13) as $number) {
            $this->pet('Disponível '.$number);
        }
        $this->pet('Reservado 1', 'reserved');
        $this->pet('Reservado 2', 'reserved');
        $this->pet('Adotado 1', 'adopted');
        $inactive = $this->pet('Inativo');
        $inactive->forceFill(['archived_at' => now(), 'inactivation_reason' => 'Motivo de teste'])->save();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/pets?arquivo=all')
            ->assertOk()
            ->assertViewHas('pets', fn ($pets) => $pets->count() === 12 && $pets->total() === 17)
            ->assertViewHas('petTotals', ['total' => 17, 'available' => 13, 'reserved' => 2, 'adopted' => 1, 'unavailable' => 1])
            ->assertSee('Imprimir relatório')
            ->assertSee('Total de animais: 17');

        $this->get('/admin/pets?arquivo=all&tipo=Cachorro&imprimir=1')
            ->assertOk()
            ->assertViewHas('isPrint', true)
            ->assertViewHas('pets', fn ($pets) => $pets instanceof Collection && $pets->count() === 17)
            ->assertSee('Disponível 13')
            ->assertSee('Relatório de pets')
            ->assertSee('pd-print-mode')
            ->assertSee('Voltar para listagem')
            ->assertSee('Indisponíveis: 1');
    }

    public function test_adoption_report_obeys_filters_and_prints_all_pages_without_email_or_internal_notes(): void
    {
        foreach (range(1, 13) as $number) {
            $this->adoption('Pedido '.$number);
        }
        $this->adoption('Pedido reservado', 'reserved');
        $admin = $this->admin();
        $firstPage = $this->actingAs($admin)->get('/admin/adocoes?status=pending')
            ->assertOk()
            ->assertViewHas('adocoes', fn ($rows) => $rows->count() === 12 && $rows->total() === 13)
            ->assertViewHas('totalAdocoes', 13)
            ->assertViewHas('adoptionStatusCounts.pending', 13)
            ->assertSee('Imprimir relatório');

        $record = $firstPage->viewData('adocoes')->first();
        $print = $this->get('/admin/adocoes?status=pending&imprimir=1')
            ->assertOk()
            ->assertViewHas('adocoes', fn ($rows) => $rows instanceof Collection && $rows->count() === 13)
            ->assertViewHas('totalAdocoes', 13)
            ->assertSee('Pedido 13')
            ->assertSee('Solicitante')
            ->assertSee('pd-print-mode')
            ->assertSee('Imprimir novamente')
            ->assertSee('Voltar para listagem')
            ->assertDontSee($record->user->email)
            ->assertDontSee('Mensagem do interessado')
            ->assertDontSee('Observações da equipe');
        $this->assertSame(13, $print->viewData('adoptionStatusCounts')['pending']);
        $this->assertSame(0, $print->viewData('adoptionStatusCounts')['reserved']);
    }

    public function test_history_report_totals_all_filtered_final_statuses(): void
    {
        foreach (range(1, 11) as $number) {
            $this->adoption('Conclusão '.$number, 'approved');
        }
        $this->adoption('Recusada 1', 'rejected');
        $this->adoption('Cancelada 1', 'cancelled');
        $this->adoption('Expirada 1', 'expired');

        $this->actingAs($this->admin())->get('/admin/historico?imprimir=1')
            ->assertOk()
            ->assertViewHas('adocoes', fn ($rows) => $rows instanceof Collection && $rows->count() === 14)
            ->assertViewHas('totalAdocoes', 14)
            ->assertSee('Relatório do histórico de adoções')
            ->assertSee('pd-print-mode')
            ->assertSee('Voltar para listagem')
            ->assertSee('Conclusão 11')
            ->assertSee('Total de registros encontrados: 14');
    }

    #[TestWith(['/admin/pets?imprimir=1'])]
    #[TestWith(['/admin/adocoes?imprimir=1'])]
    #[TestWith(['/admin/historico?imprimir=1'])]
    public function test_reports_remain_restricted_to_administrators(string $path): void
    {
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    }

    public function test_dashboard_date_filter_updates_time_based_counts_and_keeps_current_status_cards(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00:00', 'UTC'));
        $matchingPet = $this->pet('Pet no período');
        $matchingPet->forceFill(['created_at' => '2026-11-15 15:00:00'])->save();
        $outsidePet = $this->pet('Pet fora do período');
        $matchingUser = User::factory()->create(['name' => 'Usuário no período']);
        $matchingUser->forceFill(['created_at' => '2026-11-20 15:00:00'])->save();
        User::factory()->create(['name' => 'Usuário fora do período']);
        $applicant = User::factory()->create();
        $requestInPeriod = Adoption::create([
            'user_id' => $applicant->id,
            'pet_id' => $matchingPet->id,
            'message' => 'Pedido de adoção dentro do período.',
            'status' => 'pending',
        ]);
        $requestInPeriod->forceFill(['created_at' => '2026-11-20 15:00:00'])->save();
        $requestOutsidePeriod = Adoption::create([
            'user_id' => $applicant->id,
            'pet_id' => $outsidePet->id,
            'message' => 'Pedido de adoção fora do período.',
            'status' => 'pending',
        ]);
        $requestOutsidePeriod->forceFill(['created_at' => '2026-12-01 15:00:00'])->save();
        $user = User::factory()->create();
        $pet = $this->pet('Adoção na data final', 'adopted');
        Adoption::create([
            'user_id' => $user->id,
            'pet_id' => $pet->id,
            'message' => 'Pedido de adoção válido.',
            'status' => 'approved',
            'delivered_at' => '2026-12-01 02:59:59',
        ]);
        $petOutside = $this->pet('Adoção depois da data final', 'adopted');
        Adoption::create([
            'user_id' => $user->id,
            'pet_id' => $petOutside->id,
            'message' => 'Pedido de adoção válido.',
            'status' => 'approved',
            'delivered_at' => '2026-12-01 03:00:00',
        ]);

        $this->actingAs($this->admin())->get('/admin?data_inicio=2026-11-01&data_fim=2026-11-30')
            ->assertOk()
            ->assertViewHas('newPetsThisMonth', 1)
            ->assertViewHas('newUsersThisMonth', 1)
            ->assertViewHas('chartTotal', 1)
            ->assertViewHas('pendingAdoptions', 1)
            ->assertViewHas('pendingCount', 1)
            ->assertViewHas('totalPets', 4)
            ->assertViewHas('adoptedPets', 1)
            ->assertViewHas('statusCounts.adopted', 2)
            ->assertSee('Data inicial')
            ->assertSee('Pets adotados')
            ->assertSee('Adoções no período');
    }

    public function test_dashboard_rejects_invalid_and_reversed_date_ranges(): void
    {
        $this->actingAs($this->admin())->get('/admin?data_inicio=2026-11-31')->assertSessionHasErrors('data_inicio');
        $this->get('/admin?data_inicio=2026-11-20&data_fim=2026-11-19')
            ->assertSessionHasErrors(['data_fim' => 'A data final deve ser igual ou posterior à data inicial.']);
    }
}
