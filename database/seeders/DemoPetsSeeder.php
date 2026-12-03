<?php

namespace Database\Seeders;

use App\Models\Pet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoPetsSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'cat' => ['species' => 'Gato', 'names' => ['Mia', 'Simba', 'Nina', 'Oliver', 'Luna', 'Mel', 'Nala', 'Tom', 'Mingau', 'Amora']],
            'dog' => ['species' => 'Cachorro', 'names' => ['Thor', 'Bob', 'Max', 'Chico', 'Lola', 'Pipoca', 'Buddy', 'Bento', 'Rex', 'Bela']],
        ];
        $ages = ['2 anos', '1 ano', '3 anos', '10 meses', '4 anos', '8 meses', '2 anos', '1 ano', '5 anos', '6 meses'];
        $dogSizes = ['Médio', 'Grande', 'Médio', 'Pequeno', 'Pequeno', 'Pequeno', 'Grande', 'Grande', 'Médio', 'Pequeno'];
        $description = 'Cadastro de demonstração para testar o sistema; não representa um animal real disponível para adoção. Foto de referência do Unsplash. Vídeo curto de apresentação criado a partir da foto. Localização fictícia.';
        $disk = Storage::disk('public');
        foreach ($groups as $prefix => $group) {
            foreach (range(1, 10) as $number) {
                $key = $prefix.'-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
                foreach (['jpg', 'mp4'] as $extension) {
                    $path = "pets/demo/{$key}.{$extension}";
                    if (! $disk->exists($path) || $disk->size($path) === 0) {
                        throw new RuntimeException("Mídia de demonstração ausente: {$path}");
                    }
                }
            }
        }

        DB::transaction(function () use ($groups, $ages, $dogSizes, $description): void {
            foreach ($groups as $prefix => $group) {
                foreach ($group['names'] as $index => $name) {
                    $key = $prefix.'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    $pet = Pet::firstOrCreate([
                        'name' => $name.' (Demo)', 'species' => $group['species'], 'description' => $description,
                    ], [
                        'age' => $ages[$index],
                        'size' => $prefix === 'cat' ? 'Pequeno' : $dogSizes[$index],
                        'sex' => in_array($name, ['Mia', 'Nina', 'Luna', 'Mel', 'Nala', 'Amora', 'Lola', 'Pipoca', 'Bela'], true) ? 'Fêmea' : 'Macho',
                        'status' => 'available', 'city' => 'Palmas', 'state' => 'TO', 'address' => 'Endereço fictício de demonstração, 100, Centro',
                    ]);
                    $pet->media()->firstOrCreate(['type' => 'photo', 'path' => "pets/demo/{$key}.jpg"], ['is_cover' => true]);
                    $pet->media()->firstOrCreate(['type' => 'video', 'path' => "pets/demo/{$key}.mp4"], ['is_cover' => false]);
                }
            }
        });
    }
}
