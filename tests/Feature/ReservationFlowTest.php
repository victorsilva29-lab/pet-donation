<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(string $status = 'available'): Pet
    {
        return Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Médio', 'sex' => 'Fêmea', 'description' => 'Gata carinhosa.', 'status' => $status]);
    }

    private function requestForPet(?Pet $pet = null): Adoption
    {
        return Adoption::create(['user_id' => User::factory()->create()->id, 'pet_id' => ($pet ?? $this->pet())->id, 'message' => 'Tenho um lar seguro para receber este pet.', 'status' => 'pending']);
    }

    private function reservation(): Adoption
    {
        OrganizationSetting::firstOrCreate(['id' => 1], ['address_street' => 'Rua da ONG', 'address_number' => '100', 'address_neighborhood' => 'Centro', 'address_city' => 'Palmas', 'address_state' => 'TO', 'phone' => '(63) 99999-0000', 'map_url' => 'https://maps.app.goo.gl/ong']);
        $adoption = $this->requestForPet($this->pet('reserved'));
        $adoption->update(['status' => 'reserved', 'reserved_at' => now(), 'reservation_expires_at' => now()->addDays(7), 'pickup_location' => 'Rua da ONG, 100 — Palmas/TO']);

        return $adoption;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_approval_reserves_pet_for_seven_days_and_shows_pickup_deadline(): void
    {
        OrganizationSetting::create(['address_street' => 'Rua da ONG', 'address_number' => '100', 'address_neighborhood' => 'Centro', 'address_city' => 'Palmas', 'address_state' => 'TO', 'phone' => '(63) 99999-0000', 'map_url' => 'https://maps.app.goo.gl/ong']);
        $this->travelTo(Carbon::parse('2026-11-04 15:00:00', 'UTC'));
        $adoption = $this->requestForPet();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'reserved'])->assertSessionHasNoErrors();

        $this->assertSame('reserved', $adoption->fresh()->status);
        $this->assertSame('reserved', $adoption->pet->fresh()->status);
        $this->assertSame('2026-11-04 15:00:00', $adoption->fresh()->reserved_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-11 15:00:00', $adoption->fresh()->reservation_expires_at->format('Y-m-d H:i:s'));
        $this->assertNull($adoption->fresh()->finalized_at);
        $this->actingAs($adoption->user)->get('/minhas-solicitacoes')->assertOk()->assertSee('Sua solicitação foi aprovada!')->assertSee('11/11/2026 12:00')->assertSee('Rua da ONG, 100')->assertSee('href="https://wa.me/5563999990000?', false)->assertSee('href="https://maps.app.goo.gl/ong"', false)->assertDontSee('datetime-local');
    }

    public function test_pending_request_has_no_expiration_before_approval(): void
    {
        $adoption = $this->requestForPet();
        $this->travel(10)->days();

        $this->artisan('adoptions:expire-reservations')->assertSuccessful();

        $this->assertSame('pending', $adoption->fresh()->status);
        $this->assertNull($adoption->fresh()->reservation_expires_at);
    }

    public function test_scheduler_expires_reservation_and_releases_pet_at_exact_deadline(): void
    {
        $this->freezeTime();
        $adoption = $this->reservation();
        $deadline = $adoption->reservation_expires_at;
        $this->travelTo($deadline);

        $this->artisan('adoptions:expire-reservations')->assertSuccessful();

        $this->assertSame('expired', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
        $this->assertSame($deadline->format('Y-m-d H:i:s'), $adoption->fresh()->finalized_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, Adoption::expireReservations());
    }

    public function test_reservation_does_not_expire_one_second_before_deadline(): void
    {
        $adoption = $this->reservation();
        $this->travelTo($adoption->reservation_expires_at->subSecond());

        $this->artisan('adoptions:expire-reservations')->assertSuccessful();

        $this->assertSame('reserved', $adoption->fresh()->status);
        $this->assertSame('reserved', $adoption->pet->fresh()->status);
    }

    public function test_page_access_also_cleans_expired_reservations(): void
    {
        $adoption = $this->reservation();
        $this->travel(8)->days();

        $this->get('/pets')->assertOk()->assertSee('Luna');

        $this->assertSame('expired', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
        $this->actingAs($adoption->user)->get('/minhas-solicitacoes')->assertOk()->assertSee('cancelada automaticamente');
    }

    public function test_reserved_pet_blocks_second_approval_and_new_requests(): void
    {
        $adoption = $this->reservation();
        $other = $this->requestForPet($adoption->pet);

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $other), ['status' => 'reserved'])->assertSessionHasErrors('adoption');

        $this->assertSame('pending', $other->fresh()->status);
        $this->actingAs($other->user)->post(route('adoptions.store', $adoption->pet), ['message' => 'Quero dar um lar seguro para este pet.'])->assertSessionHasErrors('pet');
        $this->assertSame('reserved', $adoption->fresh()->status);
        $this->assertDatabaseCount('adoptions', 2);
    }

    public function test_duplicate_approval_does_not_extend_reservation(): void
    {
        $adoption = $this->reservation();
        $deadline = $adoption->reservation_expires_at->format('Y-m-d H:i:s');
        $this->travel(2)->days();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'reserved'])->assertSessionHasErrors('adoption');

        $this->assertSame($deadline, $adoption->fresh()->reservation_expires_at->format('Y-m-d H:i:s'));
    }

    public function test_owner_can_withdraw_and_release_reserved_pet(): void
    {
        $adoption = $this->reservation();

        $this->actingAs($adoption->user)->patch(route('user.adocoes.cancel', $adoption))->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
    }

    public function test_user_cannot_cancel_someone_elses_reservation(): void
    {
        $adoption = $this->reservation();

        $this->actingAs(User::factory()->create())->patch(route('user.adocoes.cancel', $adoption))->assertNotFound();

        $this->assertSame('reserved', $adoption->fresh()->status);
    }

    public function test_admin_rejection_releases_reserved_pet(): void
    {
        $adoption = $this->reservation();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'rejected'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
    }

    public function test_cancelling_competing_pending_request_does_not_release_someone_elses_reservation(): void
    {
        $adoption = $this->reservation();
        $other = $this->requestForPet($adoption->pet);

        $this->actingAs($other->user)->patch(route('user.adocoes.cancel', $other))->assertSessionHasNoErrors();

        $this->assertSame('reserved', $adoption->pet->fresh()->status);
        $this->assertSame('reserved', $adoption->fresh()->status);
    }

    public function test_confirming_pickup_completes_adoption_and_survives_expiration_job(): void
    {
        $adoption = $this->reservation();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'approved', 'terms_signed' => '1', 'pet_delivered' => '1'])->assertSessionHasNoErrors();

        $this->assertSame('approved', $adoption->fresh()->status);
        $this->assertSame('adopted', $adoption->pet->fresh()->status);
        $this->assertNotNull($adoption->fresh()->delivered_at);
        $this->travel(8)->days();
        $this->artisan('adoptions:expire-reservations')->assertSuccessful();
        $this->assertSame('adopted', $adoption->pet->fresh()->status);
    }

    public function test_pickup_requires_terms_and_delivery_confirmation(): void
    {
        $adoption = $this->reservation();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'approved'])->assertSessionHasErrors(['terms_signed', 'pet_delivered']);

        $this->assertSame('reserved', $adoption->fresh()->status);
        $this->assertSame('reserved', $adoption->pet->fresh()->status);
    }

    public function test_expired_reservation_cannot_be_completed(): void
    {
        $adoption = $this->reservation();
        $this->travel(8)->days();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'approved', 'terms_signed' => '1', 'pet_delivered' => '1'])->assertSessionHasErrors('adoption');

        $this->assertSame('expired', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
    }

    public function test_pending_request_cannot_be_completed_without_approval(): void
    {
        $adoption = $this->requestForPet();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'approved', 'terms_signed' => '1', 'pet_delivered' => '1'])->assertSessionHasErrors('adoption');

        $this->assertSame('pending', $adoption->fresh()->status);
    }

    public function test_owner_can_send_new_request_after_reservation_expires(): void
    {
        $adoption = $this->reservation();
        $this->travel(8)->days();

        $this->actingAs($adoption->user)->post(route('adoptions.store', $adoption->pet), ['message' => 'Ainda tenho interesse em adotar este pet.'])->assertRedirectToRoute('user.adocoes');

        $this->assertSame('expired', $adoption->fresh()->status);
        $this->assertDatabaseHas('adoptions', ['user_id' => $adoption->user_id, 'status' => 'pending']);
        $this->assertDatabaseCount('adoptions', 2);
    }

    public function test_reserved_pet_is_visible_with_reserved_label_and_no_request_form(): void
    {
        $adoption = $this->reservation();

        $this->get('/pets')->assertOk()->assertSee('Reservado');
        $this->actingAs($adoption->user)->get(route('pets.show', $adoption->pet))->assertOk()->assertSee('Reservado')->assertDontSee('Enviar solicitação de adoção');
    }

    public function test_admin_cannot_overwrite_reservation_via_pet_form(): void
    {
        $adoption = $this->reservation();
        $pet = $adoption->pet;

        $this->actingAs($this->admin())->put(route('admin.pets.update', $pet), array_replace($pet->only(['name', 'species', 'age', 'size', 'sex', 'description']), ['status' => 'available']))->assertSessionHasErrors('status');

        $this->assertSame('reserved', $pet->fresh()->status);
    }

    public function test_approval_uses_organization_address_and_ignores_pet_location_fields(): void
    {
        OrganizationSetting::create(['address_street' => 'Rua da ONG', 'address_number' => '100', 'address_neighborhood' => 'Centro', 'address_city' => 'Palmas', 'address_state' => 'TO']);
        $adoption = $this->requestForPet();

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'reserved', 'city' => 'Outro local', 'state' => 'SP', 'address' => 'Endereço alterado indevidamente'])->assertSessionHasNoErrors();

        $this->assertSame('Rua da ONG, 100, Centro, Palmas, TO', $adoption->fresh()->pickup_location);
        $this->assertNull($adoption->pet->fresh()->city);
        $this->assertNull($adoption->pet->fresh()->address);
    }

    public function test_approval_rejects_missing_pickup_location(): void
    {
        $adoption = $this->requestForPet();
        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'reserved'])->assertSessionHasErrors('adoption');

        $this->assertSame('pending', $adoption->fresh()->status);
        $this->assertSame('available', $adoption->pet->fresh()->status);
        $this->get('/admin/adocoes')->assertOk()->assertSee('Completar cadastro da ONG')->assertDontSee('Aprovar solicitação — reservar por 7 dias');
    }

    public function test_admin_request_card_shows_cover_photo_and_read_only_registered_address(): void
    {
        OrganizationSetting::create(['address_street' => 'Rua da ONG', 'address_number' => '100', 'address_neighborhood' => 'Centro', 'address_city' => 'Palmas', 'address_state' => 'TO']);
        $adoption = $this->requestForPet();
        $adoption->pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/other.png', 'is_cover' => false]);
        $adoption->pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/cover.png', 'is_cover' => true]);

        $this->actingAs($this->admin())->get('/admin/adocoes')->assertOk()
            ->assertSee('storage/pets/fotos/cover.png')->assertSee('alt="Foto de Luna"', false)
            ->assertDontSee('storage/pets/fotos/other.png')->assertSee('Rua da ONG, 100')->assertSee('Palmas, TO')
            ->assertDontSee('name="city"', false)->assertDontSee('name="state"', false)->assertDontSee('name="address"', false);
    }

    public function test_admin_request_card_shows_placeholder_when_pet_has_no_photo(): void
    {
        $adoption = $this->requestForPet();

        $this->actingAs($this->admin())->get('/admin/adocoes')->assertOk()->assertSee('Sem foto')->assertSee('Luna')->assertSee($adoption->user->name);
    }

    public function test_regular_user_cannot_approve_reservation(): void
    {
        $adoption = $this->requestForPet();

        $this->actingAs($adoption->user)->patch(route('admin.adocoes.update', $adoption), ['status' => 'reserved'])->assertForbidden();

        $this->assertSame('pending', $adoption->fresh()->status);
    }

    public function test_guest_cannot_cancel_reservation(): void
    {
        $adoption = $this->reservation();

        $this->patch(route('user.adocoes.cancel', $adoption))->assertRedirectToRoute('login');

        $this->assertSame('reserved', $adoption->fresh()->status);
    }

    public function test_old_suggestion_endpoint_was_removed(): void
    {
        $adoption = $this->requestForPet();

        $this->actingAs($adoption->user)->patch('/minhas-solicitacoes/'.$adoption->id.'/sugerir-visita')->assertNotFound();
    }

    #[TestWith(['pending'])]
    #[TestWith(['reserved'])]
    public function test_adoption_pages_have_no_scheduling_controls(string $status): void
    {
        $adoption = $status === 'reserved' ? $this->reservation() : $this->requestForPet();

        $this->actingAs($this->admin())->get('/admin/adocoes')->assertOk()->assertDontSee('datetime-local')->assertDontSee('Agendar visita')->assertDontSee('Sugestão');
        $this->actingAs($adoption->user)->get('/minhas-solicitacoes')->assertOk()->assertDontSee('datetime-local')->assertDontSee('Enviar sugestão');
    }
}
