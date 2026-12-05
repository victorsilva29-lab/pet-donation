<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    protected $fillable = ['name', 'species', 'age', 'size', 'sex', 'description', 'status'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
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
