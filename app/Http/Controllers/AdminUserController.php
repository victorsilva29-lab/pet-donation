<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $this->checkAdmin();
        $filters = $request->validate(['perfil' => 'nullable|string|in:user,admin,all']);
        $perfil = $filters['perfil'] ?? 'user';
        try {
            $totalRegularUsers = User::where('role', 'user')->count();
            $totalAdmins = User::where('role', 'admin')->count();
            $totalUsers = User::count();
            $usuarios = User::query()->when($perfil !== 'all', fn ($query) => $query->where('role', $perfil))->latest('id')->paginate(15)->withQueryString();
        } catch (\PDOException $e) {
            report($e);
            $usuarios = new LengthAwarePaginator([], 0, 15);
            $totalRegularUsers = $totalAdmins = $totalUsers = 0;
        }

        return view('admin.usuarios', compact('usuarios', 'perfil', 'totalRegularUsers', 'totalAdmins', 'totalUsers'));
    }

    public function create(): View
    {
        $this->checkAdmin();

        return view('admin.users-create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdmin();
        try {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
            ], [
                'name.required' => 'Informe o nome do administrador.',
                'email.unique' => 'Este e-mail já está cadastrado.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'password.confirmed' => 'A confirmação da senha não confere.',
            ]);
            DB::transaction(function () use ($data): void {
                $admin = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'role' => 'admin']);
                AuditLog::record('admin_created', 'user', $admin->id, $admin->name);
            });

            return redirect()->route('admin.usuarios', ['perfil' => 'admin'])->with('mensagem', 'Administrador cadastrado com sucesso.');
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput($request->only('name', 'email'))->with('erro_banco', 'O banco de dados está indisponível. Não foi possível cadastrar o administrador.');
        }
    }

    private function checkAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function updateStatus(Request $request, string $user): RedirectResponse
    {
        $this->checkAdmin();
        $data = $request->validate(['is_active' => 'required|boolean']);
        try {
            DB::transaction(function () use ($request, $user, $data): void {
                $activeAdmins = User::where('role', 'admin')->where('is_active', true)->lockForUpdate()->get();
                $target = User::where('role', 'admin')->lockForUpdate()->findOrFail($user);
                if (! $data['is_active'] && $target->id === $request->user()->id) {
                    throw ValidationException::withMessages(['user' => 'Você não pode desativar sua própria conta.']);
                }
                if (! $data['is_active'] && $target->is_active && $activeAdmins->count() <= 1) {
                    throw ValidationException::withMessages(['user' => 'O sistema precisa manter pelo menos um administrador ativo.']);
                }
                $target->forceFill(['is_active' => (bool) $data['is_active'], 'remember_token' => Str::random(60)])->save();
                AuditLog::record($data['is_active'] ? 'admin_reactivated' : 'admin_deactivated', 'user', $target->id, $target->name);
                if (! $data['is_active']) {
                    if (config('session.driver') === 'database') {
                        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
                    }
                    DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $target->email)->delete();
                }
            });

            return back()->with('mensagem', $data['is_active'] ? 'Administrador reativado.' : 'Administrador desativado. O acesso e as sessões foram bloqueados.');
        } catch (\PDOException $e) {
            report($e);

            return back()->with('erro_banco', 'Não foi possível alterar o acesso do administrador. Tente novamente mais tarde.');
        }
    }
}
