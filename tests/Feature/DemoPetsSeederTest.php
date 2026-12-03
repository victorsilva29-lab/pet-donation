<?php

namespace Tests\Feature;

use App\Models\Pet;
use Database\Seeders\DemoPetsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoPetsSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function prepareMedia(): void
    {
        Storage::fake('public');
        foreach (['cat', 'dog'] as $prefix) {
            foreach (range(1, 10) as $number) {
                $key = $prefix.'-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
                Storage::disk('public')->put("pets/demo/{$key}.jpg", 'photo fixture');
                Storage::disk('public')->put("pets/demo/{$key}.mp4", 'video fixture');
            }
        }
    }

    public function test_creates_ten_cats_and_ten_dogs_with_photo_video_and_location(): void
    {
        $this->prepareMedia();

        $this->seed(DemoPetsSeeder::class);

        $this->assertDatabaseCount('pets', 20);
        $this->assertSame(10, Pet::where('species', 'Gato')->count());
        $this->assertSame(10, Pet::where('species', 'Cachorro')->count());
        foreach (Pet::with(['photos', 'videos'])->get() as $pet) {
            $this->assertSame('available', $pet->status);
            $this->assertTrue($pet->hasLocation());
            $this->assertStringContainsString('(Demo)', $pet->name);
            $this->assertCount(1, $pet->photos);
            $this->assertCount(1, $pet->videos);
            Storage::disk('public')->assertExists($pet->photos->first()->path);
            Storage::disk('public')->assertExists($pet->videos->first()->path);
        }
    }

    public function test_rerunning_does_not_duplicate_pets_or_reset_their_status(): void
    {
        $this->prepareMedia();
        $this->seed(DemoPetsSeeder::class);
        $pet = Pet::firstOrFail();
        $pet->update(['status' => 'adopted']);

        $this->seed(DemoPetsSeeder::class);

        $this->assertDatabaseCount('pets', 20);
        $this->assertDatabaseCount('pet_media', 40);
        $this->assertSame('adopted', $pet->fresh()->status);
    }

    public function test_missing_media_prevents_partial_pet_registration(): void
    {
        $this->prepareMedia();
        Storage::disk('public')->delete('pets/demo/dog-10.mp4');

        try {
            $this->seed(DemoPetsSeeder::class);
            $this->fail('Seeder should reject missing media.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('dog-10.mp4', $exception->getMessage());
        }

        $this->assertDatabaseCount('pets', 0);
        $this->assertDatabaseCount('pet_media', 0);
    }
}
