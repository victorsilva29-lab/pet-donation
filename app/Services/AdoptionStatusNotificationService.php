<?php

namespace App\Services;

use App\Models\Adoption;
use App\Notifications\AdoptionStatusChanged;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdoptionStatusNotificationService
{
    public function send(Adoption $adoption): void
    {
        try {
            $adoption->loadMissing('user');

            if (! $adoption->user || blank($adoption->user->email)) {
                return;
            }

            $adoption->user->notify(new AdoptionStatusChanged($adoption));
        } catch (Throwable $exception) {
            Log::warning('Não foi possível enviar o aviso de mudança de status da adoção.', [
                'adoption_id' => $adoption->id,
                'status' => $adoption->status,
                'exception' => $exception::class,
            ]);
        }
    }
}
