<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Models\PetMedia;
use App\Services\AdoptionStatusNotificationService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use League\Flysystem\FilesystemException;
use League\Flysystem\UnableToWriteFile;
use Throwable;

class PetController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'nome' => 'nullable|string|max:120',
            'tipo' => 'nullable|string|in:Cachorro,Gato,Outro',
            'porte' => 'nullable|string|in:Pequeno,Médio,Grande',
            'sexo' => 'nullable|string|in:Macho,Fêmea',
            'ordem' => 'nullable|string|in:recentes,antigos,nome',
        ]);
        $speciesCounts = collect();
        try {
            $speciesCounts = Pet::whereNull('archived_at')->whereIn('status', ['available', 'reserved'])
                ->select('species')->selectRaw('COUNT(*) as total')->groupBy('species')->pluck('total', 'species');
            $pets = Pet::with('photos')->whereNull('archived_at')->whereIn('status', ['available', 'reserved'])
                ->when($filters['nome'] ?? null, fn ($q, $v) => $q->where('name', 'like', "%$v%"))
                ->when($filters['tipo'] ?? null, fn ($q, $v) => $q->where('species', $v))
                ->when($filters['porte'] ?? null, fn ($q, $v) => $q->where('size', $v))
                ->when($filters['sexo'] ?? null, fn ($q, $v) => $q->where('sex', $v))
                ->when(($filters['ordem'] ?? 'recentes') === 'nome', fn ($query) => $query->orderBy('name')->orderBy('id'))
                ->when(($filters['ordem'] ?? 'recentes') === 'antigos', fn ($query) => $query->oldest('id'))
                ->when(($filters['ordem'] ?? 'recentes') === 'recentes', fn ($query) => $query->latest('id'))
                ->paginate(12)->withQueryString();
        } catch (\PDOException $e) {
            report($e);
            $pets = new LengthAwarePaginator([], 0, 12);
        }

        return view('pets.index', compact('pets', 'speciesCounts'));
    }

    // Recebe o ID sem vinculação automática para tratar falhas no banco neste controlador.
    public function show(string $petId): View|RedirectResponse
    {
        try {
            $pet = Pet::with(['photos' => fn (HasMany $photos) => $photos->orderByDesc('is_cover')->orderBy('id'), 'videos'])->findOrFail($petId);
        } catch (\PDOException $e) {
            report($e);

            return redirect()->route('pets.index');
        }

        $organization = OrganizationSetting::current();

        return view('pets.show', compact('pet', 'organization'));
    }

    public function adminIndex(Request $request): View
    {
        $this->checkAdmin();
        $filters = $request->validate([
            'nome' => 'nullable|string|max:120',
            'tipo' => 'nullable|string|in:Cachorro,Gato,Outro',
            'porte' => 'nullable|string|in:Pequeno,Médio,Grande',
            'sexo' => 'nullable|string|in:Macho,Fêmea',
            'arquivo' => 'nullable|string|in:available,adopted,active,archived,all',
            'imprimir' => 'nullable|boolean',
        ]);
        $isPrint = (bool) ($filters['imprimir'] ?? false);
        try {
            $query = Pet::with(['photos', 'videos'])->withCount('adoptions')
                ->when(($filters['arquivo'] ?? 'available') === 'available', fn ($query) => $query->whereNull('archived_at')->where('status', 'available'))
                ->when(($filters['arquivo'] ?? 'available') === 'adopted', fn ($query) => $query->whereNull('archived_at')->where('status', 'adopted'))
                ->when(($filters['arquivo'] ?? 'available') === 'active', fn ($query) => $query->whereNull('archived_at'))
                ->when(($filters['arquivo'] ?? 'available') === 'archived', fn ($query) => $query->whereNotNull('archived_at'))
                ->when($filters['nome'] ?? null, fn ($query, $value) => $query->where('name', 'like', "%{$value}%"))
                ->when($filters['tipo'] ?? null, fn ($query, $value) => $query->where('species', $value))
                ->when($filters['porte'] ?? null, fn ($query, $value) => $query->where('size', $value))
                ->when($filters['sexo'] ?? null, fn ($query, $value) => $query->where('sex', $value))
                ->latest('id');
            $totals = (clone $query)->reorder()->selectRaw(
                "COUNT(*) as total, SUM(CASE WHEN archived_at IS NULL AND status = 'available' THEN 1 ELSE 0 END) as available, SUM(CASE WHEN archived_at IS NULL AND status = 'reserved' THEN 1 ELSE 0 END) as reserved, SUM(CASE WHEN archived_at IS NULL AND status = 'adopted' THEN 1 ELSE 0 END) as adopted, SUM(CASE WHEN archived_at IS NOT NULL OR status = 'unavailable' THEN 1 ELSE 0 END) as unavailable"
            )->first();
            $petTotals = [
                'total' => (int) ($totals->total ?? 0),
                'available' => (int) ($totals->available ?? 0),
                'reserved' => (int) ($totals->reserved ?? 0),
                'adopted' => (int) ($totals->adopted ?? 0),
                'unavailable' => (int) ($totals->unavailable ?? 0),
            ];
            $pets = $isPrint ? $query->get() : (clone $query)->paginate(12)->withQueryString();
        } catch (\PDOException $e) {
            report($e);
            $pets = new LengthAwarePaginator([], 0, 12);
            $petTotals = ['total' => 0, 'available' => 0, 'reserved' => 0, 'adopted' => 0, 'unavailable' => 0];
        }

        $reportFilters = array_filter([
            'Exibição' => match ($filters['arquivo'] ?? 'available') {
                'available' => 'Pets disponíveis', 'adopted' => 'Pets adotados', 'active' => 'Todos os pets ativos',
                'archived' => 'Somente inativos', 'all' => 'Todos os pets', default => null,
            },
            'Nome' => $filters['nome'] ?? null,
            'Tipo de animal' => $filters['tipo'] ?? null,
            'Porte' => $filters['porte'] ?? null,
            'Sexo' => $filters['sexo'] ?? null,
        ]);

        return view('admin.pets.index', compact('pets', 'petTotals', 'isPrint', 'reportFilters'));
    }

    public function create(): View
    {
        $this->checkAdmin();

        return view('admin.pets.form', ['pet' => new Pet]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdmin();
        try {
            $data = $request->validate([
                'name' => 'required|string|max:120', 'species' => 'required|string|max:50',
                'age' => 'required|string|max:50', 'size' => 'required|in:Pequeno,Médio,Grande',
                'sex' => 'required|in:Macho,Fêmea,Não informado', 'description' => 'required|string|max:3000',
                'photos' => 'required|array|min:1|max:10', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:20480',
                'video' => 'nullable|file|mimes:mp4,mov,webm|max:512000',
            ], [
                'photos.max' => 'Você pode enviar no máximo 10 fotos.',
                'photos.required' => 'Envie ao menos uma foto do pet.',
                'photos.min' => 'Envie ao menos uma foto do pet.',
            ]);
            $this->savePet(new Pet, collect($data)->except(['photos', 'video'])->all() + ['status' => 'available'], $request);

            return redirect()->route('admin.pets')->with('mensagem', 'Pet cadastrado com sucesso!');
        } catch (FilesystemException $e) {
            report($e);

            return back()->withInput()->withErrors(['media' => 'Não foi possível salvar os arquivos. Tente novamente.']);
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput()->with('erro_banco', $this->databaseMessage());
        }
    }

    public function edit(string $petId): View|RedirectResponse
    {
        $this->checkAdmin();
        try {
            $pet = Pet::with(['photos', 'videos'])->findOrFail($petId);
        } catch (\PDOException $e) {
            report($e);

            return back()->with('erro_banco', $this->databaseMessage());
        }

        return view('admin.pets.form', compact('pet'));
    }

    public function update(Request $request, string $petId): RedirectResponse
    {
        $this->checkAdmin();
        try {
            $pet = Pet::findOrFail($petId);
            $data = $request->validate([
                'name' => 'required|string|max:120', 'species' => 'required|string|max:50',
                'age' => 'required|string|max:50', 'size' => 'required|in:Pequeno,Médio,Grande',
                'sex' => 'required|in:Macho,Fêmea,Não informado', 'description' => 'required|string|max:3000',
                'status' => 'required|in:available,reserved,adopted,unavailable',
                'photos' => 'nullable|array|max:10', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:20480',
                'video' => 'nullable|file|mimes:mp4,mov,webm|max:512000',
            ], [
                'photos.required' => 'Envie ao menos uma foto do pet.',
                'photos.min' => 'Envie ao menos uma foto do pet.',
            ]);
            $this->savePet($pet, collect($data)->except(['photos', 'video'])->all(), $request);

            return redirect()->route('admin.pets')->with('mensagem', 'Pet atualizado com sucesso!');
        } catch (FilesystemException $e) {
            report($e);

            return back()->withInput()->withErrors(['media' => 'Não foi possível salvar os arquivos. Tente novamente.']);
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput()->with('erro_banco', $this->databaseMessage());
        }
    }

    public function deactivate(Request $request, string $petId): RedirectResponse
    {
        $this->checkAdmin();
        $data = $request->validate(['inactivation_reason' => 'required|string|min:3|max:1000']);
        $cancelledAdoptions = DB::transaction(function () use ($petId, $data): array {
            $pet = Pet::lockForUpdate()->findOrFail($petId);
            if ($pet->archived_at) {
                return [];
            }
            if ($pet->status !== 'available') {
                throw ValidationException::withMessages(['pet' => 'Somente pets com status disponível podem ser inativados.']);
            }
            $pet->forceFill(['archived_at' => now(), 'inactivation_reason' => $data['inactivation_reason']])->save();
            $cancelled = $pet->adoptions()->where('status', 'pending')->get();
            foreach ($cancelled as $adoption) {
                $adoption->update(['status' => 'cancelled', 'finalized_at' => now(), 'admin_note' => 'Solicitação cancelada porque o pet foi inativado pela ONG.']);
            }
            AuditLog::record('pet_deactivated', 'pet', $pet->id, $pet->name);

            return $cancelled->all();
        });
        foreach ($cancelledAdoptions as $adoption) {
            app(AdoptionStatusNotificationService::class)->send($adoption);
        }

        return redirect()->route('admin.pets')->with('mensagem', 'Pet inativado. As fotos e o histórico foram preservados.');
    }

    public function restore(string $petId): RedirectResponse
    {
        $this->checkAdmin();
        DB::transaction(function () use ($petId): void {
            $pet = Pet::lockForUpdate()->findOrFail($petId);
            if (! $pet->archived_at) {
                return;
            }
            if ($pet->status !== 'available') {
                throw ValidationException::withMessages(['pet' => 'Somente pets com status disponível podem ser reativados.']);
            }
            $pet->forceFill(['archived_at' => null, 'inactivation_reason' => null])->save();
            AuditLog::record('pet_restored', 'pet', $pet->id, $pet->name);
        });

        return back()->with('mensagem', 'Pet reativado. O histórico de solicitações foi mantido.');
    }

    public function destroy(Request $request, string $petId): RedirectResponse
    {
        $this->checkAdmin();
        Pet::findOrFail($petId);
        $request->validate(['confirmation_name' => 'required|string|max:120']);
        $paths = DB::transaction(function () use ($request, $petId): array {
            $pet = Pet::lockForUpdate()->findOrFail($petId);
            if ($request->input('confirmation_name') !== $pet->name) {
                throw ValidationException::withMessages(['confirmation_name' => 'Digite exatamente o nome do pet para confirmar a exclusão.']);
            }
            if ($pet->archived_at || $pet->status !== 'available') {
                throw ValidationException::withMessages(['pet' => 'Somente pets ativos com status disponível podem ser excluídos.']);
            }
            if ($pet->adoptions()->exists()) {
                throw ValidationException::withMessages(['pet' => 'Este pet possui histórico de solicitações. Inative-o para preservar os registros.']);
            }
            $paths = $pet->media()->pluck('path')->all();
            AuditLog::record('pet_deleted', 'pet', $pet->id, $pet->name);
            $pet->media()->delete();
            $pet->delete();

            return $paths;
        });
        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.pets')->with('mensagem', 'Pet e mídias excluídos definitivamente.');
    }

    public function deleteMedia(string $mediaId): RedirectResponse
    {
        $this->checkAdmin();
        try {
            $media = PetMedia::findOrFail($mediaId);
            $path = $media->path;
            $media->delete();
            Storage::disk('public')->delete($path);

            return back()->with('mensagem', 'Arquivo removido.');
        } catch (\PDOException $e) {
            report($e);

            return back()->with('erro_banco', $this->databaseMessage());
        }
    }

    private function savePet(Pet $pet, array $data, Request $request): void
    {
        $newPaths = [];
        $oldPaths = [];
        try {
            $cancelledAdoptions = DB::transaction(function () use ($pet, $data, $request, &$newPaths, &$oldPaths): array {
                $cancelledAdoptions = [];
                $action = $pet->exists ? 'pet_updated' : 'pet_created';
                if ($pet->exists) {
                    $pet = Pet::lockForUpdate()->findOrFail($pet->id);
                    if ($data['status'] === 'adopted' && $pet->status !== 'adopted' && ! $pet->adoptions()->where('status', 'approved')->exists()) {
                        throw ValidationException::withMessages(['status' => 'Confirme a retirada do pet pela tela de solicitações.']);
                    }
                    if ($data['status'] !== 'adopted' && $pet->adoptions()->where('status', 'approved')->exists()) {
                        throw ValidationException::withMessages(['status' => 'Este pet possui uma adoção confirmada e deve permanecer como adotado.']);
                    }
                    $hasReservation = $pet->adoptions()->where('status', 'reserved')->where('reservation_expires_at', '>', now())->exists();
                    if (($hasReservation && $data['status'] !== 'reserved') || ($data['status'] === 'reserved' && ! $hasReservation)) {
                        throw ValidationException::withMessages(['status' => 'A reserva deve ser gerenciada pela tela de solicitações de adoção.']);
                    }
                }
                if ($pet->photos()->count() + count($request->file('photos', [])) > 10) {
                    throw ValidationException::withMessages(['photos' => 'O pet pode ter no máximo 10 fotos no total.']);
                }
                $pet->fill($data)->save();
                if ($pet->status === 'unavailable') {
                    $cancelledAdoptions = $pet->adoptions()->where('status', 'pending')->get()->all();
                    foreach ($cancelledAdoptions as $adoption) {
                        $adoption->update([
                            'status' => 'cancelled',
                            'finalized_at' => now(),
                            'admin_note' => 'Solicitação cancelada porque o pet foi marcado como indisponível pela ONG.',
                        ]);
                    }
                }
                foreach ($request->file('photos', []) as $photo) {
                    $path = $photo->store('pets/fotos', 'public');
                    if ($path === false) {
                        throw UnableToWriteFile::atLocation('pets/fotos');
                    }
                    $newPaths[] = $path;
                    $pet->media()->create(['type' => 'photo', 'path' => $path, 'is_cover' => $pet->photos()->count() === 0]);
                }
                if ($request->hasFile('video')) {
                    $path = $request->file('video')->store('pets/videos', 'public');
                    if ($path === false) {
                        throw UnableToWriteFile::atLocation('pets/videos');
                    }
                    $newPaths[] = $path;
                    $oldPaths = $pet->videos()->pluck('path')->all();
                    $pet->videos()->delete();
                    $pet->media()->create(['type' => 'video', 'path' => $path, 'is_cover' => false]);
                }
                AuditLog::record($action, 'pet', $pet->id, $pet->name);

                return $cancelledAdoptions;
            });
        } catch (Throwable $e) {
            foreach ($newPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
        foreach ($oldPaths as $path) {
            Storage::disk('public')->delete($path);
        }
        foreach ($cancelledAdoptions as $adoption) {
            app(AdoptionStatusNotificationService::class)->send($adoption);
        }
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
