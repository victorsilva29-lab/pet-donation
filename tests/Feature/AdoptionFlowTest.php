<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdoptionFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(string $status = 'available'): Pet
    {
        return Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Uma gata muito carinhosa.', 'status' => $status]);
    }

    private function adoption(Pet $pet, string $status = 'pending'): Adoption
    {
        if ($status === 'reserved') {
            $pet->update(['status' => 'reserved']);
        }

        return Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Tenho espaço e disponibilidade para cuidar.', 'status' => $status, 'reserved_at' => $status === 'reserved' ? now() : null, 'reservation_expires_at' => $status === 'reserved' ? now()->addDays(7) : null]);
    }

    public function test_guest_cannot_request_adoption(): void
    {
        $pet = $this->pet();

        $this->post("/pets/{$pet->id}/adotar", ['message' => str_repeat('a', 25)])->assertRedirectToRoute('login');

        $this->assertDatabaseCount('adoptions', 0);
    }

    public function test_user_submits_request_and_only_sees_their_requests(): void
    {
        $pet = $this->pet();
        $other = $this->adoption($pet);
        $user = User::factory()->create();

        $this->actingAs($user)->post("/pets/{$pet->id}/adotar", ['message' => 'Quero dar um lar seguro para Luna.'])->assertRedirectToRoute('user.adocoes');

        $this->assertDatabaseHas('adoptions', ['user_id' => $user->id, 'pet_id' => $pet->id, 'status' => 'pending']);
        $this->get('/minhas-solicitacoes')->assertOk()->assertSee('Quero dar um lar seguro para Luna.')->assertDontSee($other->message);
    }

    public function test_duplicate_pending_request_is_rejected(): void
    {
        $pet = $this->pet();
        $adoption = $this->adoption($pet);

        $this->actingAs($adoption->user)->post("/pets/{$pet->id}/adotar", ['message' => str_repeat('a', 25)])->assertSessionHasErrors('pet');

        $this->assertDatabaseCount('adoptions', 1);
    }

    #[TestWith(['adopted'])]
    #[TestWith(['unavailable'])]
    public function test_unavailable_pet_cannot_receive_requests(string $status): void
    {
        $pet = $this->pet($status);

        $this->actingAs(User::factory()->create())->post("/pets/{$pet->id}/adotar", ['message' => str_repeat('a', 25)])->assertSessionHasErrors('pet');

        $this->assertDatabaseCount('adoptions', 0);
    }

    public function test_short_message_is_rejected(): void
    {
        $pet = $this->pet();

        $this->actingAs(User::factory()->create())->post("/pets/{$pet->id}/adotar", ['message' => 'Quero'])->assertSessionHasErrors('message');

        $this->assertDatabaseCount('adoptions', 0);
    }

    public function test_approval_marks_pet_adopted_and_rejects_competing_requests(): void
    {
        OrganizationSetting::create(['phone' => '(63) 99999-0000', 'map_url' => 'https://maps.app.goo.gl/ong']);
        $pet = $this->pet();
        $chosen = $this->adoption($pet, 'reserved');
        $other = $this->adoption($pet);
        $unrelated = $this->adoption($this->pet());

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/adocoes/{$chosen->id}", ['status' => 'approved', 'terms_signed' => '1', 'pet_delivered' => '1', 'admin_note' => 'Adoção aprovada.'])->assertSessionHasNoErrors();

        $this->assertSame('adopted', $pet->fresh()->status);
        $this->assertSame('approved', $chosen->fresh()->status);
        $this->assertSame('Adoção aprovada.', $chosen->fresh()->admin_note);
        $this->assertSame('cancelled', $other->fresh()->status);
        $this->assertSame('Esta solicitação foi cancelada porque outra pessoa adotou este pet. Acesse os pets disponíveis e encontre outro companheiro.', $other->fresh()->admin_note);
        $this->assertSame('pending', $unrelated->fresh()->status);
        $this->get('/admin/historico')->assertOk()->assertSee('Adoção concluída')->assertSee('Recusada')->assertSee($chosen->user->email);
        $this->actingAs($chosen->user)->get('/minhas-solicitacoes')->assertOk()->assertSee('href="https://wa.me/5563999990000?', false)->assertSee('href="https://maps.app.goo.gl/ong"', false);
        $this->actingAs($other->user)->get('/minhas-solicitacoes')->assertOk()->assertSee('outra pessoa adotou este pet')->assertSee(route('pets.index'))->assertSee('Encontre outro companheiro');
    }

    public function test_rejection_keeps_pet_available(): void
    {
        $pet = $this->pet();
        $adoption = $this->adoption($pet);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/adocoes/{$adoption->id}", ['status' => 'rejected'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $adoption->fresh()->status);
        $this->assertSame('available', $pet->fresh()->status);
    }

    #[TestWith(['approved', 'rejected'])]
    #[TestWith(['rejected', 'approved'])]
    public function test_completed_decision_cannot_be_reversed(string $initial, string $requested): void
    {
        $pet = $this->pet($initial === 'approved' ? 'adopted' : 'available');
        $adoption = $this->adoption($pet, $initial);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/adocoes/{$adoption->id}", ['status' => $requested])->assertSessionHasErrors('adoption');

        $this->assertSame($initial, $adoption->fresh()->status);
        $this->assertSame($initial === 'approved' ? 'adopted' : 'available', $pet->fresh()->status);
    }

    public function test_regular_user_cannot_approve_adoption(): void
    {
        $adoption = $this->adoption($this->pet());

        $this->actingAs($adoption->user)->patch("/admin/adocoes/{$adoption->id}", ['status' => 'approved'])->assertForbidden();

        $this->assertSame('pending', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
    }

    public function test_database_failure_rolls_back_the_entire_approval(): void
    {
        $pet = $this->pet();
        $chosen = $this->adoption($pet, 'reserved');
        $other = $this->adoption($pet);
        Event::listen('eloquent.updating: '.Adoption::class, function (): void {
            throw new \PDOException('Simulated database failure');
        });

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/adocoes/{$chosen->id}", ['status' => 'approved', 'terms_signed' => '1', 'pet_delivered' => '1'])->assertSessionHas('erro_banco');

        $this->assertSame('reserved', $pet->fresh()->status);
        $this->assertSame('reserved', $chosen->fresh()->status);
        $this->assertSame('pending', $other->fresh()->status);
    }

    public function test_admin_cannot_approve_request_for_unavailable_pet(): void
    {
        $pet = $this->pet('unavailable');
        $adoption = $this->adoption($pet);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/adocoes/{$adoption->id}", ['status' => 'approved'])->assertSessionHasErrors('adoption');

        $this->assertSame('pending', $adoption->fresh()->status);
        $this->assertSame('unavailable', $pet->fresh()->status);
    }

    public function test_invalid_decision_does_not_change_request_or_pet(): void
    {
        $adoption = $this->adoption($this->pet());

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/adocoes/{$adoption->id}", ['status' => 'invalid'])->assertSessionHasErrors('status');

        $this->assertSame('pending', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
    }

    public function test_missing_pet_cannot_receive_request(): void
    {
        $this->actingAs(User::factory()->create())->post('/pets/99999/adotar', ['message' => str_repeat('a', 25)])->assertNotFound();

        $this->assertDatabaseCount('adoptions', 0);
    }

    public function test_missing_adoption_cannot_be_approved(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch('/admin/adocoes/99999', ['status' => 'approved'])->assertNotFound();
    }
}
