<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
        Adoption::create(['pet_id' => $pet->id, 'user_id' => User::factory()->create()->id, 'message' => 'Pedido anterior', 'status' => 'approved']);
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
