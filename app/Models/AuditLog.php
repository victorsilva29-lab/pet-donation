<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const ACTIONS = [
        'reservation_approved' => 'Reserva aprovada', 'adoption_completed' => 'Retirada confirmada',
        'adoption_rejected' => 'Solicitação recusada', 'adoption_cancelled' => 'Desistência registrada',
        'admin_deactivated' => 'Administrador desativado', 'admin_reactivated' => 'Administrador reativado',
        'admin_created' => 'Administrador cadastrado', 'pet_archived' => 'Pet inativado (registro anterior)', 'pet_restored' => 'Pet reativado',
        'pet_deactivated' => 'Pet inativado', 'pet_deleted' => 'Pet excluído definitivamente',
        'pet_created' => 'Pet cadastrado', 'pet_updated' => 'Pet atualizado',
        'organization_updated' => 'Dados da ONG atualizados',
    ];

    protected $fillable = ['actor_id', 'actor_name', 'action', 'subject_type', 'subject_id', 'subject_label', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public static function record(string $action, string $type, int $id, string $label, array $metadata = []): self
    {
        return self::create(['actor_id' => auth()->id(), 'actor_name' => auth()->user()?->name ?? 'Sistema', 'action' => $action, 'subject_type' => $type, 'subject_id' => $id, 'subject_label' => $label, 'metadata' => $metadata]);
    }
}
