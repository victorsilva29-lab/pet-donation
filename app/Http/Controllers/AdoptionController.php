<?php

namespace App\Http\Controllers;

use App\Models\Adoption;
use App\Models\AuditLog;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Services\AdoptionStatusNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdoptionController extends Controller
{
    public function store(Request $request, string $petId): RedirectResponse
    {
        abort_unless($request->user()->role === 'user', 403, 'Administradores não podem solicitar adoções.');
        try {
            $data = $request->validate(['message' => 'required|string|min:20|max:2000']);
            $adoption = DB::transaction(function () use ($petId, $data): Adoption {
                $pet = Pet::lockForUpdate()->findOrFail($petId);
                if ($pet->archived_at || $pet->status !== 'available') {
                    throw ValidationException::withMessages(['pet' => 'Este pet não está disponível para novas solicitações.']);
                }
                if (Adoption::where('user_id', auth()->id())->where('pet_id', $pet->id)->whereIn('status', Adoption::ACTIVE_STATUSES)->exists()) {
                    throw ValidationException::withMessages(['pet' => 'Você já possui uma solicitação em andamento para este pet.']);
                }

                return Adoption::create(['user_id' => auth()->id(), 'pet_id' => $pet->id, 'message' => $data['message'], 'status' => 'pending']);
            });
            app(AdoptionStatusNotificationService::class)->send($adoption);

            return redirect()->route('user.adocoes')->with('mensagem', 'Sua solicitação foi enviada! Se aprovada pelo administrador, você terá 7 dias para comparecer à ONG e retirar o pet, durante o horário de atendimento.');
        } catch (\PDOException $e) {
            report($e);

            return back()->with('erro_banco', $this->databaseMessage());
        }
    }

    public function mine(Request $request): View
    {
        abort_unless($request->user()->role === 'user', 403, 'Esta área é exclusiva dos adotantes.');
        $adocoes = $this->filteredAdoptions($request, userId: $request->user()->id);
        $organization = OrganizationSetting::current();

        return view('user.adocoes', compact('adocoes', 'organization'));
    }

    public function adminIndex(Request $request): View
    {
        $this->checkAdmin();
        $isPrint = $request->boolean('imprimir');
        try {
            $query = $this->adoptionQuery($request);
            $adoptionStatusCounts = $this->adoptionStatusCounts(clone $query);
            $totalAdocoes = array_sum($adoptionStatusCounts);
            $adocoes = $isPrint ? $query->get() : $query->paginate(12)->withQueryString();
        } catch (\PDOException $e) {
            report($e);
            $adocoes = new LengthAwarePaginator([], 0, 12);
            $adoptionStatusCounts = array_fill_keys(array_keys(Adoption::STATUS_LABELS), 0);
            $totalAdocoes = 0;
        }
        $organization = OrganizationSetting::current();
        $reportFilters = $this->adoptionReportFilters($request, false);

        return view('admin.adocoes', compact('adocoes', 'organization', 'isPrint', 'adoptionStatusCounts', 'totalAdocoes', 'reportFilters'));
    }

    public function update(Request $request, string $adoptionId): RedirectResponse
    {
        $this->checkAdmin();
        try {
            $data = $request->validate([
                'status' => 'required|in:reserved,approved,rejected,cancelled',
                'admin_note' => 'nullable|string|max:1000',
            ]);
            $changedAdoptions = DB::transaction(function () use ($request, $adoptionId, $data): array {
                $changedAdoptions = [];
                $adoption = Adoption::findOrFail($adoptionId);
                $pet = Pet::lockForUpdate()->findOrFail($adoption->pet_id);
                $adoption = Adoption::lockForUpdate()->findOrFail($adoptionId);
                if (! $adoption->isActive()) {
                    throw ValidationException::withMessages(['adoption' => 'Esta solicitação já foi finalizada.']);
                }
                if (in_array($data['status'], ['reserved', 'approved'], true) && $adoption->user->role !== 'user') {
                    throw ValidationException::withMessages(['adoption' => 'Administradores não podem ser adotantes. Recuse ou cancele esta solicitação.']);
                }
                $changes = ['status' => $data['status']];
                if (array_key_exists('admin_note', $data)) {
                    $changes['admin_note'] = $data['admin_note'];
                }
                if ($data['status'] === 'reserved') {
                    $organization = OrganizationSetting::current();
                    if ($adoption->status !== 'pending' || ($pet->archived_at || $pet->status !== 'available') || Adoption::where('pet_id', $pet->id)->where('status', 'reserved')->exists()) {
                        throw ValidationException::withMessages(['adoption' => 'Este pet já está reservado ou não está disponível para aprovação.']);
                    }
                    if (! $organization->hasAddress()) {
                        throw ValidationException::withMessages(['adoption' => 'Complete o endereço ou o link do mapa no cadastro da ONG antes de aprovar a solicitação.']);
                    }
                    $pet->update(['status' => 'reserved']);
                    $changes['reserved_at'] = now();
                    $changes['reservation_expires_at'] = now()->addDays(7);
                    $changes['pickup_location'] = $organization->locationLabel();
                } elseif ($data['status'] === 'approved') {
                    if ($adoption->status !== 'reserved' || $pet->status !== 'reserved' || ! $adoption->reservation_expires_at || $adoption->reservation_expires_at->lessThanOrEqualTo(now())) {
                        throw ValidationException::withMessages(['adoption' => 'A retirada exige uma reserva aprovada e dentro do prazo de 7 dias.']);
                    }
                    $request->validate(['terms_signed' => 'accepted', 'pet_delivered' => 'accepted'], [
                        'terms_signed.accepted' => 'Confirme que o termo de adoção foi assinado.',
                        'pet_delivered.accepted' => 'Confirme que o pet foi entregue ao adotante.',
                    ]);
                    $changes['terms_signed_at'] = now();
                    $changes['delivered_at'] = now();
                    $pet->update(['status' => 'adopted']);
                    $otherAdoptions = Adoption::where('pet_id', $pet->id)->where('id', '!=', $adoption->id)->whereIn('status', Adoption::ACTIVE_STATUSES)->get();
                    foreach ($otherAdoptions as $otherAdoption) {
                        $otherAdoption->update([
                            'status' => 'cancelled',
                            'admin_note' => 'Esta solicitação foi cancelada porque outra pessoa adotou este pet. Acesse os pets disponíveis e encontre outro companheiro.',
                            'finalized_at' => now(),
                        ]);
                        $changedAdoptions[] = $otherAdoption;
                    }
                }
                if (in_array($data['status'], Adoption::FINAL_STATUSES, true)) {
                    $changes['finalized_at'] = now();
                }
                $adoption->update($changes);
                $action = match ($data['status']) {
                    'reserved' => 'reservation_approved', 'approved' => 'adoption_completed',
                    'rejected' => 'adoption_rejected', default => 'adoption_cancelled',
                };
                AuditLog::record($action, 'adoption', $adoption->id, $pet->name, ['status' => $data['status']]);
                if (in_array($data['status'], ['rejected', 'cancelled'], true)) {
                    Adoption::releasePet($pet);
                }
                $changedAdoptions[] = $adoption;

                return $changedAdoptions;
            });
            foreach ($changedAdoptions as $changedAdoption) {
                app(AdoptionStatusNotificationService::class)->send($changedAdoption);
            }

            return back()->with('mensagem', $data['status'] === 'reserved' ? 'Solicitação aprovada! O pet ficará reservado por 7 dias para a retirada.' : 'Solicitação atualizada.');
        } catch (\PDOException $e) {
            report($e);

            return back()->with('erro_banco', $this->databaseMessage());
        }
    }

    public function cancel(Request $request, string $adoptionId): RedirectResponse
    {
        abort_unless($request->user()->role === 'user', 403, 'Esta área é exclusiva dos adotantes.');
        try {
            $adoption = DB::transaction(function () use ($request, $adoptionId): Adoption {
                $adoption = Adoption::where('user_id', $request->user()->id)->findOrFail($adoptionId);
                $pet = Pet::lockForUpdate()->findOrFail($adoption->pet_id);
                $adoption = Adoption::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($adoptionId);
                if (! $adoption->isActive()) {
                    throw ValidationException::withMessages(['adoption' => 'Esta solicitação já foi finalizada.']);
                }
                $adoption->update(['status' => 'cancelled', 'admin_note' => 'Desistência solicitada pelo usuário.', 'finalized_at' => now()]);
                Adoption::releasePet($pet);

                return $adoption;
            });
            app(AdoptionStatusNotificationService::class)->send($adoption);

            return back()->with('mensagem', 'Sua desistência foi registrada.');
        } catch (\PDOException $e) {
            report($e);

            return back()->with('erro_banco', $this->databaseMessage());
        }
    }

    public function history(Request $request): View
    {
        $this->checkAdmin();
        $isPrint = $request->boolean('imprimir');
        try {
            $query = $this->adoptionQuery($request, true);
            $adoptionStatusCounts = $this->adoptionStatusCounts(clone $query);
            $totalAdocoes = array_sum($adoptionStatusCounts);
            $adocoes = $isPrint ? $query->get() : $query->paginate(12)->withQueryString();
        } catch (\PDOException $e) {
            report($e);
            $adocoes = new LengthAwarePaginator([], 0, 12);
            $adoptionStatusCounts = array_fill_keys(array_keys(Adoption::STATUS_LABELS), 0);
            $totalAdocoes = 0;
        }

        $reportFilters = $this->adoptionReportFilters($request, true);

        return view('admin.historico', compact('adocoes', 'isPrint', 'adoptionStatusCounts', 'totalAdocoes', 'reportFilters'));
    }

    private function filteredAdoptions(Request $request, bool $history = false, ?int $userId = null): LengthAwarePaginator
    {
        try {
            return $this->adoptionQuery($request, $history, $userId)->paginate(12)->withQueryString();
        } catch (\PDOException $e) {
            report($e);

            return new LengthAwarePaginator([], 0, 12);
        }
    }

    private function adoptionQuery(Request $request, bool $history = false, ?int $userId = null): Builder
    {
        $filters = $request->validate([
            'adotante' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in(array_keys(Adoption::STATUS_LABELS))],
            'tipo' => 'nullable|string|in:Cachorro,Gato,Outro',
            'nome' => 'nullable|string|max:120',
            'sexo' => 'nullable|string|in:Macho,Fêmea',
            'porte' => 'nullable|string|in:Pequeno,Médio,Grande',
            'prazo' => 'nullable|string|in:soon',
            'data_inicio' => 'nullable|date_format:Y-m-d',
            'data_fim' => 'nullable|date_format:Y-m-d'.($request->filled('data_inicio') ? '|after_or_equal:data_inicio' : ''),
            'imprimir' => 'nullable|boolean',
        ], ['data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.']);
        $dateColumn = $history ? 'finalized_at' : 'created_at';
        $query = Adoption::with(['pet.photos' => fn (HasMany $photos) => $photos->orderByDesc('is_cover')->orderBy('id'), 'user'])
            ->when($userId !== null, fn (Builder $query) => $query->where('user_id', $userId))
            ->when(($filters['prazo'] ?? null) === 'soon', fn (Builder $query) => $query->where('status', 'reserved')->where('reservation_expires_at', '>', now())->where('reservation_expires_at', '<=', now()->addDays(2)))
            ->when($history, fn (Builder $query) => $query->whereIn('status', Adoption::FINAL_STATUSES))
            ->when($filters['adotante'] ?? null, fn (Builder $query, string $name) => $query->whereHas('user', fn (Builder $users) => $users->where('name', 'like', "%{$name}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['tipo'] ?? null, fn (Builder $query, string $species) => $query->whereHas('pet', fn (Builder $pets) => $pets->where('species', $species)))
            ->when($filters['nome'] ?? null, fn (Builder $query, string $name) => $query->whereHas('pet', fn (Builder $pets) => $pets->where('name', 'like', "%{$name}%")))
            ->when($filters['sexo'] ?? null, fn (Builder $query, string $sex) => $query->whereHas('pet', fn (Builder $pets) => $pets->where('sex', $sex)))
            ->when($filters['porte'] ?? null, fn (Builder $query, string $size) => $query->whereHas('pet', fn (Builder $pets) => $pets->where('size', $size)));
        if (! empty($filters['data_inicio'])) {
            $query->where($dateColumn, '>=', Carbon::parse($filters['data_inicio'], Adoption::DISPLAY_TIMEZONE)->startOfDay()->utc());
        }
        if (! empty($filters['data_fim'])) {
            $query->where($dateColumn, '<', Carbon::parse($filters['data_fim'], Adoption::DISPLAY_TIMEZONE)->startOfDay()->addDay()->utc());
        }

        return $query->orderByDesc($dateColumn)->orderByDesc('id');
    }

    private function adoptionStatusCounts(Builder $query): array
    {
        $counts = array_fill_keys(array_keys(Adoption::STATUS_LABELS), 0);
        foreach ((clone $query)->reorder()->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $total) {
            $counts[$status] = (int) $total;
        }

        return $counts;
    }

    private function adoptionReportFilters(Request $request, bool $history): array
    {
        $filters = [];
        foreach ([
            'adotante' => 'Nome do adotante', 'nome' => 'Nome do pet', 'tipo' => 'Tipo de animal',
            'sexo' => 'Sexo do animal', 'porte' => 'Porte',
        ] as $field => $label) {
            if ($request->filled($field)) {
                $filters[$label] = $request->string($field)->toString();
            }
        }
        if ($request->filled('status')) {
            $filters['Situação'] = Adoption::STATUS_LABELS[$request->input('status')] ?? $request->input('status');
        }
        if ($request->filled('data_inicio') || $request->filled('data_fim')) {
            $start = $request->filled('data_inicio') ? Carbon::parse($request->input('data_inicio'))->format('d/m/Y') : 'início';
            $end = $request->filled('data_fim') ? Carbon::parse($request->input('data_fim'))->format('d/m/Y') : 'hoje';
            $filters[$history ? 'Período de finalização' : 'Período de envio'] = $start.' até '.$end.' (Brasília)';
        }

        return $filters;
    }

    private function databaseMessage(): string
    {
        return 'O banco de dados está desconectado ou indisponível. Não foi possível concluir a operação. Tente novamente mais tarde.';
    }

    private function checkAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin', 403, 'Acesso permitido somente ao administrador.');
    }
}
