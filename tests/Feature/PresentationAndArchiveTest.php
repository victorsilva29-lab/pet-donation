<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PresentationAndArchiveTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_success_feedback_uses_an_accessible_dialog_and_expires_after_display(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirectToRoute('home');
        $this->get('/')->assertOk()->assertSee('id="success-message"', false)->assertSee('aria-describedby="success-message-text"', false)->assertSee('Você saiu da sua conta.')->assertSee('method="dialog"', false);
        $this->get('/')->assertOk()->assertDontSee('id="success-message"', false);
    }

    public function test_success_message_escapes_untrusted_text(): void
    {
        $this->withSession(['mensagem' => '<script>alert(1)</script>'])->get('/')->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    private function pet(array $data = []): Pet
    {
        return Pet::create(array_replace(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa.', 'status' => 'available', 'city' => 'Palmas', 'state' => 'TO', 'address' => 'Rua da ONG, 100'], $data));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_gallery_has_principal_photo_thumbnails_and_same_page_dialog(): void
    {
        $pet = $this->pet();
        $pet->media()->create(['type' => 'photo', 'path' => 'pets/first.png', 'is_cover' => false]);
        $pet->media()->create(['type' => 'photo', 'path' => 'pets/cover.png', 'is_cover' => true]);

        $response = $this->get(route('pets.show', $pet))->assertOk()->assertSee('data-gallery-open', false)->assertSee('<dialog', false)->assertSee('data-gallery-index="1"', false)->assertDontSee('target="_blank"', false);

        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $this->assertStringContainsString('pets/cover.png', $document->getElementById('gallery-main-image')->getAttribute('src'));
    }

    public function test_empty_gallery_renders_without_broken_image(): void
    {
        $pet = $this->pet();

        $this->get(route('pets.show', $pet))->assertOk()->assertSee('Fotos em breve')->assertDontSee('<dialog', false);
    }

    #[TestWith(['/pets'])]
    #[TestWith(['/admin/pets'])]
    public function test_pet_lists_are_paginated_and_preserve_filters(string $path): void
    {
        foreach (range(1, 14) as $number) {
            $this->pet(['name' => 'Luna '.$number]);
        }
        $this->actingAs($this->admin());

        $this->get($path.'?sexo=F%C3%AAmea')->assertOk()->assertViewHas('pets', fn ($pets) => $pets->total() === 14 && $pets->count() === 12)->assertSee('Próxima');
        $this->get($path.'?sexo=F%C3%AAmea&page=2')->assertOk()->assertViewHas('pets', fn ($pets) => $pets->count() === 2 && $pets->currentPage() === 2);
    }

    public function test_archived_pet_disappears_from_public_list_but_keeps_history(): void
    {
        $pet = $this->pet();
        $adoption = Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Quero um lar seguro para este pet.', 'status' => 'pending']);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.pets.deactivate', $pet), ['inactivation_reason' => 'Indisponibilidade temporária'])->assertRedirectToRoute('admin.pets');

        $this->assertNotNull($pet->fresh()->archived_at);
        $this->assertSame('cancelled', $adoption->fresh()->status);
        $this->get('/pets')->assertViewHas('pets', fn ($pets) => $pets->total() === 0);
        $this->assertSame('Indisponibilidade temporária', $pet->fresh()->inactivation_reason);
        $this->get('/admin/pets?arquivo=archived')->assertOk()->assertSee('Luna')->assertSee('Reativar pet')->assertSee('Indisponibilidade temporária');
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'pet_deactivated', 'subject_id' => $pet->id]);
    }

    public function test_archived_pet_cannot_receive_new_requests(): void
    {
        $pet = $this->pet();
        $pet->forceFill(['archived_at' => now()])->save();

        $this->actingAs(User::factory()->create())->post(route('adoptions.store', $pet), ['message' => 'Tenho um lar seguro para este animal.'])->assertSessionHasErrors('pet');

        $this->assertDatabaseCount('adoptions', 0);
    }

    public function test_restoring_pet_returns_to_list_and_keeps_previous_requests(): void
    {
        $pet = $this->pet();
        $pet->forceFill(['archived_at' => now()])->save();
        $request = Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Pedido anterior.', 'status' => 'cancelled']);

        $this->actingAs($this->admin())->patch(route('admin.pets.restore', $pet))->assertSessionHasNoErrors();

        $this->assertNull($pet->fresh()->archived_at);
        $this->assertSame('cancelled', $request->fresh()->status);
        $this->get('/pets')->assertViewHas('pets', fn ($pets) => $pets->total() === 1);
    }

    public function test_reserved_pet_cannot_be_archived_before_resolving_reservation(): void
    {
        $pet = $this->pet(['status' => 'reserved']);
        Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Pedido aprovado.', 'status' => 'reserved', 'reservation_expires_at' => now()->addDays(7)]);

        $this->actingAs($this->admin())->patch(route('admin.pets.deactivate', $pet), ['inactivation_reason' => 'Indisponibilidade temporária'])->assertSessionHasErrors('pet');

        $this->assertNull($pet->fresh()->archived_at);
    }

    public function test_regular_user_cannot_restore_archived_pet(): void
    {
        $pet = $this->pet();
        $pet->forceFill(['archived_at' => now()])->save();

        $this->actingAs(User::factory()->create())->patch(route('admin.pets.restore', $pet))->assertForbidden();

        $this->assertNotNull($pet->fresh()->archived_at);
    }

    public function test_dashboard_highlights_pending_due_soon_and_expired_reservations(): void
    {
        $user = User::factory()->create();
        $pet = $this->pet();
        foreach (['pending', 'reserved', 'expired'] as $status) {
            Adoption::create(['pet_id' => $pet->id, 'user_id' => $user->id, 'message' => 'Pedido de teste.', 'status' => $status, 'reservation_expires_at' => $status === 'reserved' ? now()->addDay() : null]);
        }

        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertViewHas('pendingCount', 1)->assertViewHas('dueSoonCount', 1)->assertViewHas('expiredCount', 1)->assertSee('Retiradas que precisam de atenção')->assertSee('Cadastro da ONG');
    }

    public function test_urgent_filter_excludes_later_pickups(): void
    {
        $user = User::factory()->create();
        $pet = $this->pet();
        $soon = Adoption::create(['pet_id' => $pet->id, 'user_id' => $user->id, 'message' => 'Prazo próximo.', 'status' => 'reserved', 'reservation_expires_at' => now()->addDay()]);
        Adoption::create(['pet_id' => $this->pet()->id, 'user_id' => $user->id, 'message' => 'Prazo distante.', 'status' => 'reserved', 'reservation_expires_at' => now()->addDays(6)]);

        $this->actingAs($this->admin())->get('/admin/adocoes?prazo=soon')->assertOk()->assertViewHas('adocoes', fn ($rows) => $rows->modelKeys() === [$soon->id]);
    }
}
