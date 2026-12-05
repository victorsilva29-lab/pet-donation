<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    public const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

    protected $fillable = ['name', 'species', 'age', 'size', 'sex', 'description', 'status', 'city', 'state', 'address', 'address_street', 'address_number', 'address_neighborhood', 'address_complement', 'address_postal_code', 'map_url'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function hasLocation(): bool
    {
        return filled($this->map_url) || (filled($this->city) && filled($this->state) && filled($this->formattedAddress()));
    }

    public function formattedAddress(): string
    {
        $street = implode(', ', array_filter([$this->address_street, $this->address_number], fn ($part): bool => filled($part)));
        $parts = array_filter([$street, $this->address_complement, $this->address_neighborhood], fn ($part): bool => filled($part));

        if (filled($this->address_postal_code)) {
            $parts[] = 'CEP '.$this->address_postal_code;
        }

        return $parts ? implode(', ', $parts) : (string) ($this->address ?? '');
    }

    public function mapQuery(): string
    {
        return implode(', ', array_filter([$this->formattedAddress(), $this->city, $this->state, 'Brasil'], fn ($part): bool => filled($part)));
    }

    public function mapUrl(): ?string
    {
        if (filled($this->map_url)) {
            return $this->map_url;
        }

        return $this->hasLocation() ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->mapQuery()) : null;
    }

    public function locationLabel(): string
    {
        return $this->formattedAddress().' — '.$this->city.'/'.$this->state;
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
