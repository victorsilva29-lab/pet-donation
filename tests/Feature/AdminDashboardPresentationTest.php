<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\AuditLog;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminDashboardPresentationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(string $status = 'available'): Pet
    {
        return Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa', 'status' => $status]);
    }

    public function test_status_distribution_excludes_inactive_pets_and_keeps_adopted_and_unavailable_counts(): void
    {
        foreach (['available', 'available', 'reserved', 'adopted', 'unavailable'] as $status) {
            $this->pet($status);
        }
        $this->pet()->forceFill(['archived_at' => now()])->save();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
            ->assertViewHas('totalPets', 5)
            ->assertViewHas('statusCounts', ['available' => 2, 'reserved' => 1, 'adopted' => 1, 'unavailable' => 1])
            ->assertSee('Indisponíveis')->assertSee('Ações rápidas');
    }

    public function test_chart_counts_completed_adoptions_by_brasilia_month_and_supports_legacy_dates(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-26 15:00:00', 'UTC'));
        $user = User::factory()->create();
        $pet = $this->pet('adopted');
        $base = ['pet_id' => $pet->id, 'user_id' => $user->id, 'message' => 'Pedido de adoção.'];
        Adoption::create($base + ['status' => 'approved', 'delivered_at' => '2026-11-01 02:00:00']);
        Adoption::create($base + ['status' => 'approved', 'delivered_at' => '2026-11-01 03:00:00']);
        Adoption::create($base + ['status' => 'approved', 'finalized_at' => '2026-11-10 12:00:00']);
        Adoption::create($base + ['status' => 'cancelled', 'finalized_at' => '2026-11-12 12:00:00']);
        Adoption::create($base + ['status' => 'approved', 'delivered_at' => '2026-05-20 12:00:00']);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin?meses=6')->assertOk()->assertViewHas('chartTotal', 3);

        $chart = collect($response->viewData('chartData'))->keyBy('key');
        $this->assertCount(6, $chart);
        $this->assertSame(1, $chart['2026-10']['count']);
        $this->assertSame(2, $chart['2026-11']['count']);
        $this->assertSame(0, $chart['2026-06']['count']);
    }

    public function test_empty_dashboard_renders_without_percent_division_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
            ->assertViewHas('totalPets', 0)->assertViewHas('chartTotal', 0)
            ->assertSee('Nenhuma adoção concluída neste período');
    }

    public function test_period_filter_accepts_supported_values_and_rejects_unbounded_input(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin?meses=12')->assertOk()
            ->assertViewHas('chartData', fn (array $data): bool => count($data) === 12);
        $this->get('/admin?meses=1200')->assertSessionHasErrors('meses');
    }

    public function test_dashboard_displays_only_the_latest_four_real_audit_events_and_escapes_labels(): void
    {
        foreach (range(1, 5) as $number) {
            AuditLog::create(['actor_name' => 'Administrador', 'action' => 'organization_updated', 'subject_type' => 'organization', 'subject_id' => 1, 'subject_label' => $number === 5 ? '<script>alert(1)</script>' : 'Evento '.$number]);
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
            ->assertViewHas('latestActivities', fn ($activities): bool => $activities->count() === 4)
            ->assertDontSee('Evento 1')->assertSee('Evento 2')->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
