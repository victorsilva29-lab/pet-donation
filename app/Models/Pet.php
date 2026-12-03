<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    public const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

    protected $fillable = ['name', 'species', 'age', 'size', 'sex', 'description', 'status', 'city', 'state', 'address'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function hasLocation(): bool
    {
        return filled($this->city) && filled($this->state) && filled($this->address);
    }

    public function statusLabel(): string
    {
        if ($this->archived_at) {
            return 'Inativo';
        }

        return match ($this->status) {
            'available' => 'Disponível',
            'reserved' => 'Reservado',
            'adopted' => 'Adotado',
            default => 'Indisponível',
        };
    }

    public function media()
    {
        return $this->hasMany(PetMedia::class);
    }

    public function adoptions()
    {
        return $this->hasMany(Adoption::class);
    }

    public function photos()
    {
        return $this->media()->where('type', 'photo');
    }

    public function videos()
    {
        return $this->media()->where('type', 'video');
    }
}
