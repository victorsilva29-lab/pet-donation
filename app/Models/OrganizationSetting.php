<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationSetting extends Model
{
    public const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

    protected $fillable = ['name', 'email', 'phone', 'address', 'address_street', 'address_number', 'address_neighborhood', 'address_complement', 'address_city', 'address_state', 'address_postal_code', 'map_url', 'opening_hours'];

    public function hasAddress(): bool
    {
        if (filled($this->map_url)) {
            return true;
        }

        $hasStructuredAddress = filled($this->address_street) || filled($this->address_number) || filled($this->address_city) || filled($this->address_state);

        if ($hasStructuredAddress) {
            return filled($this->address_street) && filled($this->address_city) && filled($this->address_state);
        }

        return filled($this->address);
    }

    public function formattedAddress(): string
    {
        $street = implode(', ', array_filter([$this->address_street, $this->address_number], fn ($part): bool => filled($part)));
        $parts = array_filter([$street, $this->address_complement, $this->address_neighborhood, $this->address_city, $this->address_state, $this->address_postal_code], fn ($part): bool => filled($part));

        return $parts ? implode(', ', $parts) : (string) ($this->address ?? '');
    }

    public function addressFormValues(): array
    {
        $values = [
            'address_street' => $this->address_street,
            'address_number' => $this->address_number,
            'address_neighborhood' => $this->address_neighborhood,
            'address_complement' => $this->address_complement,
            'address_city' => $this->address_city,
            'address_state' => $this->address_state,
            'address_postal_code' => $this->address_postal_code,
        ];

        if (blank($this->address) || collect($values)->filter()->isNotEmpty()) {
            return $values;
        }

        $patterns = [
            'address_street' => '/^endereço\s*:?[ ]*(.+)$/iu',
            'address_number' => '/^(?:n(?:úmero|umero|º)?|número)\s*:?[ ]*(.+)$/iu',
            'address_neighborhood' => '/^bairro\s*:?[ ]*(.+)$/iu',
            'address_complement' => '/^complemento\s*:?[ ]*(.+)$/iu',
            'address_city' => '/^cidade\s*:?[ ]*(.+)$/iu',
            'address_state' => '/^(?:estado|uf)\s*:?[ ]*([A-Z]{2})$/iu',
            'address_postal_code' => '/^cep\s*:?[ ]*([\d-]+)$/iu',
        ];

        $recognized = false;
        foreach (explode(',', $this->address) as $part) {
            $part = trim($part);
            foreach ($patterns as $field => $pattern) {
                if (preg_match($pattern, $part, $matches)) {
                    $values[$field] = trim($matches[1]);
                    $recognized = true;
                    break;
                }
            }
        }

        if (! $recognized) {
            $values['address_street'] = $this->address;
        }

        return $values;
    }

    public function mapQuery(): string
    {
        return implode(', ', array_filter([$this->formattedAddress(), 'Brasil'], fn ($part): bool => filled($part)));
    }

    public function mapUrl(): ?string
    {
        if (filled($this->map_url)) {
            return $this->map_url;
        }

        return $this->hasAddress() ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->mapQuery()) : null;
    }

    public function locationLabel(): string
    {
        return $this->formattedAddress() ?: 'Localização compartilhada pela ONG.';
    }

    public function whatsappUrl(string $message): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $this->phone) ?? '';
        $length = strlen($number);

        if (in_array($length, [10, 11], true)) {
            $number = '55'.$number;
        } elseif (! in_array($length, [12, 13], true) || ! str_starts_with($number, '55')) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    public static function current(): self
    {
        return self::find(1) ?? new self;
    }
}
