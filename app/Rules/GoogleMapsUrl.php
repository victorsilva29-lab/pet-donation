<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class GoogleMapsUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = parse_url((string) $value);

        if (! is_array($parts)) {
            $fail('Informe um link HTTPS compartilhado do Google Maps.');

            return;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        $path = $parts['path'] ?? '/';

        $isGoogleMapsLink = match ($host) {
            'google.com', 'www.google.com' => $path === '/maps' || str_starts_with($path, '/maps/'),
            'maps.google.com', 'maps.app.goo.gl' => true,
            'goo.gl' => str_starts_with($path, '/maps/'),
            default => false,
        };

        if ($scheme !== 'https' || ! $isGoogleMapsLink) {
            $fail('Informe um link HTTPS compartilhado do Google Maps.');
        }
    }
}
