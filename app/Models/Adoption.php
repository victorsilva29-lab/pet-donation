<?php

namespace App\Models;

use App\Services\AdoptionStatusNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Adoption extends Model
{
    public const ACTIVE_STATUSES = ['pending', 'reserved'];

    public const FINAL_STATUSES = ['approved', 'rejected', 'cancelled', 'expired'];

    public const STATUS_LABELS = [
        'pending' => 'Em análise',
        'reserved' => 'Aprovada — aguardando retirada',
        'approved' => 'Adoção concluída',
        'rejected' => 'Recusada',
        'cancelled' => 'Cancelada',
        'expired' => 'Cancelada por prazo encerrado',
    ];

    public const DISPLAY_TIMEZONE = 'America/Sao_Paulo';

    protected $fillable = ['user_id', 'pet_id', 'message', 'status', 'admin_note', 'reserved_at', 'reservation_expires_at', 'pickup_location', 'terms_signed_at', 'delivered_at', 'finalized_at'];

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'reservation_expires_at' => 'datetime',
            'terms_signed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function statusLabel(): string
    {
        if ($this->status === 'cancelled') {
            $note = mb_strtolower((string) $this->admin_note);

            if (str_contains($note, 'outra pessoa adotou este pet')) {
                return 'Cancelada: pet adotado';
            }

            if (str_contains($note, 'pela ong')) {
                return 'Cancelada pela ONG';
            }

            if (str_contains($note, 'desistência solicitada pelo usuário')) {
                return 'Desistência';
            }

            return self::STATUS_LABELS['cancelled'];
        }

        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public static function expireReservations(): int
    {
        $expired = 0;
        self::where('status', 'reserved')->where('reservation_expires_at', '<=', now())
            ->chunkById(100, function ($reservations) use (&$expired): void {
                foreach ($reservations as $candidate) {
                    $expiredAdoption = DB::transaction(function () use ($candidate): ?self {
                        $pet = Pet::lockForUpdate()->find($candidate->pet_id);
                        $reservation = self::lockForUpdate()->find($candidate->id);
                        if (! $pet || ! $reservation || $reservation->status !== 'reserved' || ! $reservation->reservation_expires_at || $reservation->reservation_expires_at->isFuture()) {
                            return null;
                        }
                        $reservation->update(['status' => 'expired', 'finalized_at' => $reservation->reservation_expires_at, 'admin_note' => 'Reserva cancelada automaticamente: prazo de 7 dias encerrado sem a retirada do pet.']);
                        self::releasePet($pet);

                        return $reservation;
                    }, 3);
                    if ($expiredAdoption) {
                        app(AdoptionStatusNotificationService::class)->send($expiredAdoption);
                        $expired++;
                    }
                }
            });

        return $expired;
    }

    public static function releasePet(Pet $pet): void
    {
        if (! $pet->archived_at && $pet->status === 'reserved' && ! self::where('pet_id', $pet->id)->where('status', 'reserved')->where('reservation_expires_at', '>', now())->exists()) {
            $pet->update(['status' => 'available']);
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
