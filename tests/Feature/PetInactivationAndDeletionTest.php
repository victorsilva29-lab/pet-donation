<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PetInactivationAndDeletionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(): Pet
    {
        return Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa', 'status' => 'available']);
    }

    public function test_inactivation_requires_reason_and_keeps_pet_active_on_invalid_input(): void
    {
        $pet = $this->pet();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch(route('admin.pets.deactivate', $pet))->assertSessionHasErrors('inactivation_reason');
        $this->assertNull($pet->fresh()->archived_at);
    }

    public function test_regular_users_cannot_inactivate_or_delete(): void
    {
        $pet = $this->pet();
        $this->actingAs(User::factory()->create())->patch(route('admin.pets.deactivate', $pet), ['inactivation_reason' => 'Falecimento'])->assertForbidden();
        $this->delete(route('admin.pets.destroy', $pet), ['confirmation_name' => 'Luna'])->assertForbidden();
        $this->assertModelExists($pet);
    }

    #[TestWith(['reserved'])]
    #[TestWith(['adopted'])]
    #[TestWith(['unavailable'])]
    public function test_only_available_pets_can_be_inactivated(string $status): void
    {
        $pet = $this->pet();
        $pet->update(['status' => $status]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.pets.deactivate', $pet), ['inactivation_reason' => 'Não está mais disponível'])
            ->assertSessionHasErrors('pet');

        $this->assertNull($pet->fresh()->archived_at);
        $this->assertSame($status, $pet->fresh()->status);
    }

    #[TestWith(['reserved'])]
    #[TestWith(['adopted'])]
    #[TestWith(['unavailable'])]
    public function test_only_available_pets_can_be_deleted(string $status): void
    {
        $pet = $this->pet();
        $pet->update(['status' => $status]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('admin.pets.destroy', $pet), ['confirmation_name' => 'Luna'])
            ->assertSessionHasErrors('pet');

        $this->assertModelExists($pet);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_management_list_hides_inactivation_and_deletion_for_non_available_pets(): void
    {
        $available = $this->pet();
        $adopted = $this->pet();
        $adopted->update(['name' => 'Toby', 'status' => 'adopted']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.pets', ['arquivo' => 'active']))
            ->assertSee('Inativar pet')
            ->assertSee('Excluir definitivamente')
            ->assertSee('Luna')
            ->assertSee('Toby')
            ->assertDontSee('reason-'.$adopted->id)
            ->assertDontSee('delete-'.$adopted->id);

        $this->assertSame('available', $available->fresh()->status);
    }

    public function test_archived_available_pet_cannot_be_deleted(): void
    {
        $pet = $this->pet();
        $pet->forceFill(['archived_at' => now(), 'inactivation_reason' => 'Inativado anteriormente'])->save();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.pets.destroy', $pet), ['confirmation_name' => 'Luna'])
            ->assertSessionHasErrors('pet');

        $this->assertModelExists($pet);
        $this->assertNotNull($pet->fresh()->archived_at);
    }

    public function test_non_available_archived_pet_cannot_be_restored(): void
    {
        $pet = $this->pet();
        $pet->forceFill(['archived_at' => now(), 'inactivation_reason' => 'Registro legado', 'status' => 'adopted'])->save();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.pets.restore', $pet))
            ->assertSessionHasErrors('pet');

        $this->assertNotNull($pet->fresh()->archived_at);
    }

    public function test_pet_with_any_request_history_cannot_be_deleted(): void
    {
        $pet = $this->pet();
        $request = Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Pedido anterior que deve continuar no histórico.', 'status' => 'rejected']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('admin.pets.destroy', $pet), ['confirmation_name' => 'Luna'])
            ->assertSessionHasErrors('pet');

        $this->assertModelExists($pet);
        $this->assertModelExists($request);
    }

    public function test_management_list_hides_delete_for_archived_pets_and_pets_with_history(): void
    {
        $archived = $this->pet();
        $archived->forceFill(['archived_at' => now(), 'inactivation_reason' => 'Indisponível'])->save();
        $withHistory = $this->pet();
        $withHistory->update(['name' => 'Toby']);
        Adoption::create(['pet_id' => $withHistory->id, 'user_id' => User::factory()->create()->id, 'message' => 'Pedido anterior que não deve sumir.', 'status' => 'cancelled']);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.pets'));

        $response->assertOk()
            ->assertDontSee('delete-'.$archived->id)
            ->assertDontSee('delete-'.$withHistory->id);
    }

    public function test_wrong_confirmation_does_not_delete_pet(): void
    {
        $pet = $this->pet();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete(route('admin.pets.destroy', $pet), ['confirmation_name' => 'Outro'])->assertSessionHasErrors('confirmation_name');
        $this->assertModelExists($pet);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_permanent_deletion_removes_pet_requests_and_files_and_preserves_audit(): void
    {
        Storage::fake('public');
        $pet = $this->pet();
        Storage::disk('public')->put('pets/photo.jpg', 'photo');
        Storage::disk('public')->put('pets/video.mp4', 'video');
        $pet->media()->create(['type' => 'photo', 'path' => 'pets/photo.jpg']);
        $pet->media()->create(['type' => 'video', 'path' => 'pets/video.mp4']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->delete(route('admin.pets.destroy', $pet), ['confirmation_name' => 'Luna'])->assertRedirectToRoute('admin.pets');
        $this->assertModelMissing($pet);
        $this->assertDatabaseCount('adoptions', 0);
        $this->assertDatabaseCount('pet_media', 0);
        Storage::disk('public')->assertMissing(['pets/photo.jpg', 'pets/video.mp4']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pet_deleted', 'actor_id' => $admin->id, 'subject_label' => 'Luna']);
    }

    public function test_inactivation_reason_is_not_exposed_publicly(): void
    {
        $pet = $this->pet();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch(route('admin.pets.deactivate', $pet), ['inactivation_reason' => 'Informação interna da ONG'])->assertSessionHasNoErrors();
        $this->get(route('pets.show', $pet))->assertDontSee('Informação interna da ONG');
        $this->patch(route('admin.pets.restore', $pet))->assertSessionHasNoErrors();
        $this->assertNull($pet->fresh()->inactivation_reason);
    }
}
