<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\PetMedia;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PetFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function data(): array
    {
        return ['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Uma gata muito carinhosa.', 'city' => 'São Paulo', 'state' => 'SP', 'address_street' => 'Rua das Flores', 'address_number' => '100', 'address_neighborhood' => 'Centro', 'address_complement' => 'Casa 2', 'address_postal_code' => '01234-567'];
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('luna.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_admin_creates_pet_with_photo_and_video(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/pets', $this->data() + ['photos' => [$this->photo()], 'video' => UploadedFile::fake()->create('luna.mp4', 100, 'video/mp4')])
            ->assertRedirectToRoute('admin.pets')->assertSessionHasNoErrors();

        $pet = Pet::firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'pet_created', 'subject_id' => $pet->id, 'subject_label' => $pet->name]);
        $this->assertSame('available', $pet->status);
        $this->assertSame('São Paulo', $pet->city);
        $this->assertSame('SP', $pet->state);
        $this->assertSame('Rua das Flores, 100, Casa 2, Centro, CEP 01234-567', $pet->formattedAddress());
        $this->assertSame('01234-567', $pet->address_postal_code);
        $this->assertSame(1, $pet->photos()->count());
        $this->assertSame(1, $pet->videos()->count());
        foreach ($pet->media as $media) {
            Storage::disk('public')->assertExists($media->path);
        }
        $this->get("/pets/{$pet->id}")->assertOk()->assertSee('Luna')->assertSee('storage/'.$pet->photos->first()->path)
            ->assertSee(rawurlencode('Rua das Flores, 100, Casa 2, Centro, CEP 01234-567, São Paulo, SP, Brasil'));
    }

    public function test_creation_requires_pet_details(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', [])
            ->assertSessionHasErrors(['name', 'species', 'age', 'size', 'sex', 'description', 'address_street', 'address_number', 'address_neighborhood', 'city', 'state']);

        $this->assertDatabaseCount('pets', 0);
    }

    public function test_admin_creates_pet_without_video(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['photos' => [$this->photo()]])
            ->assertRedirectToRoute('admin.pets')->assertSessionHasNoErrors();

        $pet = Pet::firstOrFail();
        $this->assertSame(0, $pet->videos()->count());
        $this->assertSame(1, $pet->photos()->count());
        $this->get(route('pets.show', $pet))->assertOk()->assertSee('Luna')->assertDontSee('<video', false);
    }

    public function test_pet_page_uses_google_maps_shared_link_when_it_is_configured(): void
    {
        $mapUrl = 'https://maps.app.goo.gl/ponto-da-ong';

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['map_url' => $mapUrl])
            ->assertRedirectToRoute('admin.pets')->assertSessionHasNoErrors();

        $pet = Pet::firstOrFail();

        $this->assertSame($mapUrl, $pet->map_url);
        $this->get(route('pets.show', $pet))->assertOk()->assertSee('href="'.$mapUrl.'"', false)->assertDontSee('maps/search');
    }

    public function test_pet_rejects_map_links_outside_google_maps(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['map_url' => 'https://example.com/localizacao'])
            ->assertSessionHasErrors('map_url');

        $this->assertDatabaseCount('pets', 0);
    }

    public function test_creation_rejects_invalid_upload_and_more_than_ten_photos(): void
    {
        Storage::fake('public');
        $photos = array_map(fn () => $this->photo(), range(1, 11));

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['photos' => $photos, 'video' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain')])
            ->assertSessionHasErrors(['photos' => 'Você pode enviar no máximo 10 fotos.', 'video']);

        $this->assertDatabaseCount('pets', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_edits_details_without_replacing_media(): void
    {
        $pet = Pet::create($this->data() + ['status' => 'available']);
        $video = $pet->media()->create(['type' => 'video', 'path' => 'pets/videos/original.mp4']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put("/admin/pets/{$pet->id}", array_replace($this->data(), ['name' => 'Lua', 'status' => 'unavailable']))
            ->assertRedirectToRoute('admin.pets')->assertSessionHasNoErrors();

        $this->assertSame('Lua', $pet->fresh()->name);
        $this->assertSame('unavailable', $pet->fresh()->status);
        $this->assertModelExists($video);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'pet_updated', 'subject_id' => $pet->id, 'subject_label' => 'Lua']);
    }

    public function test_replacement_video_removes_previous_file(): void
    {
        Storage::fake('public');
        $pet = Pet::create($this->data() + ['status' => 'available']);
        Storage::disk('public')->put('pets/videos/old.mp4', 'old');
        $old = $pet->media()->create(['type' => 'video', 'path' => 'pets/videos/old.mp4']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/admin/pets/{$pet->id}", $this->data() + ['status' => 'available', 'video' => UploadedFile::fake()->create('new.mp4', 100, 'video/mp4')])->assertSessionHasNoErrors();

        $this->assertModelMissing($old);
        Storage::disk('public')->assertMissing('pets/videos/old.mp4');
        $this->assertSame(1, $pet->videos()->count());
        Storage::disk('public')->assertExists($pet->videos()->first()->path);
    }

    public function test_total_photo_limit_includes_existing_photos(): void
    {
        Storage::fake('public');
        $pet = Pet::create($this->data() + ['status' => 'available']);
        foreach (range(1, 10) as $number) {
            $pet->media()->create(['type' => 'photo', 'path' => "pets/fotos/{$number}.png"]);
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/admin/pets/{$pet->id}", $this->data() + ['status' => 'available', 'photos' => [$this->photo()]])->assertSessionHasErrors('photos');

        $this->assertSame(10, $pet->photos()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_edit_page_has_separate_save_and_photo_removal_forms(): void
    {
        $pet = Pet::create($this->data() + ['status' => 'available']);
        $photo = $pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/luna.png']);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get("/admin/pets/{$pet->id}/editar")->assertOk();

        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $save = $xpath->query('//form[@action="'.route('admin.pets.update', $pet).'"]')->item(0);
        $this->assertNotNull($save);
        $this->assertSame(1, $xpath->query('.//input[@name="video"]', $save)->length);
        $this->assertSame(0, $xpath->query('.//input[@value="DELETE"]', $save)->length);
        $this->assertSame(1, $xpath->query('//form[@action="'.route('admin.media.destroy', $photo).'"]')->length);
    }

    public function test_admin_removes_photo_and_its_file(): void
    {
        Storage::fake('public');
        $pet = Pet::create($this->data() + ['status' => 'available']);
        Storage::disk('public')->put('pets/fotos/luna.png', 'photo');
        $photo = $pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/luna.png']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete("/admin/midia/{$photo->id}")->assertSessionHasNoErrors();

        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing('pets/fotos/luna.png');
        $this->assertModelExists($pet);
    }

    public function test_archiving_pet_preserves_media_history_and_files(): void
    {
        Storage::fake('public');
        $pet = Pet::create($this->data() + ['status' => 'available']);
        $user = User::factory()->create();
        $adoption = $pet->adoptions()->create(['user_id' => $user->id, 'message' => 'Quero adotar e cuidar muito bem.', 'status' => 'pending']);
        Storage::disk('public')->put('pets/fotos/luna.png', 'photo');
        $photo = $pet->media()->create(['type' => 'photo', 'path' => 'pets/fotos/luna.png']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/pets/{$pet->id}/inativar", ['inactivation_reason' => 'Indisponibilidade temporária'])->assertRedirectToRoute('admin.pets');

        $this->assertModelExists($pet);
        $this->assertNotNull($pet->fresh()->archived_at);
        $this->assertModelExists($photo);
        $this->assertModelExists($adoption);
        $this->assertSame('cancelled', $adoption->fresh()->status);
        Storage::disk('public')->assertExists('pets/fotos/luna.png');
    }

    #[TestWith(['POST', '/admin/pets'])]
    #[TestWith(['PUT', '/admin/pets/1'])]
    #[TestWith(['DELETE', '/admin/pets/1'])]
    #[TestWith(['DELETE', '/admin/midia/1'])]
    public function test_regular_users_cannot_manage_pets(string $method, string $url): void
    {
        $this->actingAs(User::factory()->create())->call($method, $url)->assertForbidden();

        $this->assertDatabaseCount('pets', 0);
    }

    public function test_failed_upload_does_not_create_a_pet_without_video(): void
    {
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['video' => UploadedFile::fake()->create('luna.mp4', 100, 'video/mp4')])->assertSessionHasErrors('media');

        $this->assertDatabaseCount('pets', 0);
        $this->assertDatabaseCount('pet_media', 0);
    }

    public function test_failed_replacement_preserves_the_original_video_and_details(): void
    {
        $pet = Pet::create($this->data() + ['status' => 'available']);
        $video = $pet->media()->create(['type' => 'video', 'path' => 'pets/videos/original.mp4']);
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/admin/pets/{$pet->id}", array_replace($this->data(), ['name' => 'Lua', 'status' => 'available', 'video' => UploadedFile::fake()->create('luna.mp4', 100, 'video/mp4')]))->assertSessionHasErrors('media');

        $this->assertSame('Luna', $pet->fresh()->name);
        $this->assertModelExists($video);
        $this->assertSame('pets/videos/original.mp4', $pet->videos()->first()->path);
    }

    public function test_database_failure_removes_new_uploads_and_rolls_back_pet(): void
    {
        Storage::fake('public');
        Event::listen('eloquent.creating: '.PetMedia::class, function (): void {
            throw new \PDOException('Simulated media database failure');
        });

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['photos' => [$this->photo()], 'video' => UploadedFile::fake()->create('luna.mp4', 100, 'video/mp4')])->assertSessionHas('erro_banco');

        $this->assertDatabaseCount('pets', 0);
        $this->assertDatabaseCount('pet_media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[TestWith(['GET', '/admin/pets/99999/editar'])]
    #[TestWith(['PUT', '/admin/pets/99999'])]
    #[TestWith(['DELETE', '/admin/pets/99999'])]
    #[TestWith(['DELETE', '/admin/midia/99999'])]
    public function test_missing_admin_records_return_not_found(string $method, string $url): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->call($method, $url)->assertNotFound();
    }

    public function test_edit_rejects_invalid_status_and_preserves_details(): void
    {
        $pet = Pet::create($this->data() + ['status' => 'available']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/admin/pets/{$pet->id}", array_replace($this->data(), ['name' => 'Lua', 'status' => 'invalid']))->assertSessionHasErrors('status');

        $this->assertSame('Luna', $pet->fresh()->name);
        $this->assertSame('available', $pet->fresh()->status);
    }

    public function test_creation_rejects_non_image_photo_and_oversized_video(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/pets', $this->data() + ['photos' => [UploadedFile::fake()->create('invalid.txt', 10, 'text/plain')], 'video' => UploadedFile::fake()->create('large.mp4', 512001, 'video/mp4')])->assertSessionHasErrors(['photos.0', 'video']);

        $this->assertDatabaseCount('pets', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
