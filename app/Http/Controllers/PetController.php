<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Pet;
use App\Models\PetMedia;
use App\Rules\GoogleMapsUrl;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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

        return view('pets.show', compact('pet'));
    }

    public function adminIndex(Request $request): View
    {
        $this->checkAdmin();
        $filters = $request->validate([
            'nome' => 'nullable|string|max:120',
            'tipo' => 'nullable|string|in:Cachorro,Gato,Outro',
            'porte' => 'nullable|string|in:Pequeno,Médio,Grande',
            'sexo' => 'nullable|string|in:Macho,Fêmea',
            'arquivo' => 'nullable|string|in:active,archived,all',
        ]);
        try {
            $pets = Pet::with(['photos', 'videos'])
                ->when(($filters['arquivo'] ?? 'active') === 'active', fn ($query) => $query->whereNull('archived_at'))
                ->when(($filters['arquivo'] ?? 'active') === 'archived', fn ($query) => $query->whereNotNull('archived_at'))
                ->when($filters['nome'] ?? null, fn ($query, $value) => $query->where('name', 'like', "%{$value}%"))
                ->when($filters['tipo'] ?? null, fn ($query, $value) => $query->where('species', $value))
                ->when($filters['porte'] ?? null, fn ($query, $value) => $query->where('size', $value))
                ->when($filters['sexo'] ?? null, fn ($query, $value) => $query->where('sex', $value))
                ->latest('id')->paginate(12)->withQueryString();
        } catch (\PDOException $e) {
            report($e);
            $pets = new LengthAwarePaginator([], 0, 12);
        }

        return view('admin.pets.index', compact('pets'));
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
                'photos' => 'nullable|array|max:10', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:20480',
                'video' => 'nullable|file|mimes:mp4,mov,webm|max:512000',
                'city' => 'required|string|max:120',
                'state' => ['required', 'string', Rule::in(Pet::STATES)],
                'address_street' => 'required|string|max:180',
                'address_number' => 'required|string|max:30',
                'address_neighborhood' => 'required|string|max:120',
                'address_complement' => 'nullable|string|max:120',
                'address_postal_code' => ['nullable', 'string', 'max:9', 'regex:/^\\d{5}-?\\d{3}$/'],
                'map_url' => ['nullable', 'url', 'max:2048', new GoogleMapsUrl],
            ], [
                'photos.max' => 'Você pode enviar no máximo 10 fotos.',
                'city.required' => 'Informe a cidade da ONG.',
                'state.required' => 'Selecione o estado da ONG.',
                'state.in' => 'Selecione um estado brasileiro válido.',
                'address_street.required' => 'Informe o nome da rua ou avenida da ONG.',
                'address_number.required' => 'Informe o número ou indique que o local não tem número.',
                'address_neighborhood.required' => 'Informe o bairro da ONG.',
                'address_postal_code.regex' => 'Informe um CEP válido.',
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
                'city' => 'required|string|max:120',
                'state' => ['required', 'string', Rule::in(Pet::STATES)],
                'address_street' => 'required|string|max:180',
                'address_number' => 'required|string|max:30',
                'address_neighborhood' => 'required|string|max:120',
                'address_complement' => 'nullable|string|max:120',
                'address_postal_code' => ['nullable', 'string', 'max:9', 'regex:/^\\d{5}-?\\d{3}$/'],
                'map_url' => ['nullable', 'url', 'max:2048', new GoogleMapsUrl],
            ], [
                'city.required' => 'Informe a cidade da ONG.',
                'state.required' => 'Selecione o estado da ONG.',
                'state.in' => 'Selecione um estado brasileiro válido.',
                'address_street.required' => 'Informe o nome da rua ou avenida da ONG.',
                'address_number.required' => 'Informe o número ou indique que o local não tem número.',
                'address_neighborhood.required' => 'Informe o bairro da ONG.',
                'address_postal_code.regex' => 'Informe um CEP válido.',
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
        DB::transaction(function () use ($petId, $data): void {
            $pet = Pet::lockForUpdate()->findOrFail($petId);
            if ($pet->archived_at) {
                return;
            }
            if ($pet->adoptions()->where('status', 'reserved')->exists()) {
                throw ValidationException::withMessages(['pet' => 'Resolva a reserva aprovada antes de inativar este pet.']);
            }
            $pet->forceFill(['archived_at' => now(), 'inactivation_reason' => $data['inactivation_reason']])->save();
            $pet->adoptions()->where('status', 'pending')->update(['status' => 'cancelled', 'finalized_at' => now(), 'admin_note' => 'Solicitação cancelada porque o pet foi inativado pela ONG.', 'updated_at' => now()]);
            AuditLog::record('pet_deactivated', 'pet', $pet->id, $pet->name);
        });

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
            $paths = $pet->media()->pluck('path')->all();
            AuditLog::record('pet_deleted', 'pet', $pet->id, $pet->name);
            $pet->adoptions()->delete();
            $pet->media()->delete();
            $pet->delete();

            return $paths;
        });
        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.pets')->with('mensagem', 'Pet, mídias e pedidos vinculados excluídos definitivamente.');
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
            DB::transaction(function () use ($pet, $data, $request, &$newPaths, &$oldPaths): void {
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
