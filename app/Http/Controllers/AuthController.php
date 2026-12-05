<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function adminEntry(Request $request): View|RedirectResponse
    {
        if (! $request->user()) {
            return view('auth.admin-login');
        }

        abort_unless($request->user()->role === 'admin' && $request->user()->is_active, 403, 'Esta área é exclusiva dos administradores ativos.');

        return app(AdminDashboardController::class)->index($request);
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        if ($request->user()) {
            abort_unless($request->user()->role === 'admin' && $request->user()->is_active, 403, 'Esta área é exclusiva dos administradores ativos.');

            return redirect()->route('admin.dashboard');
        }

        try {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
            $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string'], [
                'email.required' => 'Informe seu e-mail administrativo.',
                'email.email' => 'Informe um e-mail válido.',
                'password.required' => 'Informe sua senha.',
                'password.string' => 'Informe uma senha válida.',
            ]);

            if (! Auth::attempt($credentials + ['role' => 'admin', 'is_active' => true])) {
                return back()->withErrors(['email' => 'E-mail ou senha administrativos incorretos.'])->onlyInput('email');
            }

            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput($request->only('email'))->with('erro_banco', $this->databaseMessage());
        }
    }

    public function showLogin(Request $request)
    {
        $data = $request->validate(['pet' => 'nullable|integer|min:1']);
        if (! $request->user() && ! empty($data['pet'])) {
            $pet = Pet::whereNull('archived_at')->where('status', 'available')->find($data['pet']);
            if ($pet) {
                $request->session()->put('url.intended', route('pets.show', $pet).'#adoption-request');
            }
        }

        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        try {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
            ], [
                'name.required' => 'Informe seu nome completo.',
                'name.string' => 'Informe um nome válido.',
                'name.max' => 'O nome deve ter no máximo 255 caracteres.',
                'email.required' => 'Informe seu e-mail.',
                'email.email' => 'Informe um e-mail válido.',
                'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
                'email.unique' => 'Este e-mail já está cadastrado. Entre na sua conta ou redefina a senha.',
                'password.required' => 'Informe uma senha.',
                'password.string' => 'Informe uma senha válida.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'password.confirmed' => 'A confirmação da senha não confere.',
            ]);
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'user',
            ]);
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended(route('pets.index'))->with('mensagem', 'Cadastro realizado! Agora você pode solicitar uma adoção.');
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput($request->except('password', 'password_confirmation'))->with('erro_banco', $this->databaseMessage());
        }
    }

    public function login(Request $request)
    {
        try {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
            $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string'], [
                'email.required' => 'Informe seu e-mail.',
                'email.email' => 'Informe um e-mail válido.',
                'password.required' => 'Informe sua senha.',
                'password.string' => 'Informe uma senha válida.',
            ]);
            if (! Auth::attempt($credentials + ['is_active' => true])) {
                return back()->withErrors(['email' => 'E-mail ou senha incorretos.'])->onlyInput('email');
            }
            $request->session()->regenerate();
            if (Auth::user()->role === 'admin') {
                $request->session()->forget('url.intended');

                return redirect()->route('admin.dashboard');
            }

            return redirect()->intended(route('pets.index'));
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput($request->only('email'))->with('erro_banco', $this->databaseMessage());
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('mensagem', 'Você saiu da sua conta.');
    }

    private function databaseMessage()
    {
        return 'O banco de dados está desconectado ou indisponível. Não foi possível concluir a operação. Tente novamente mais tarde.';
    }
}
