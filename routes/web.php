<?php

use App\Http\Controllers\AdminActivityController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdoptionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PetController;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

Route::get('/', function () {
    try {
        $pets = Pet::with('photos')->whereNull('archived_at')->where('status', 'available')->latest()->take(3)->get();
    } catch (PDOException $e) {
        report($e);
        $pets = collect();
    }

    return view('home', compact('pets'));
})->name('home');
Route::view('/sobre', 'sobre')->name('sobre');
Route::get('/contato', [OrganizationController::class, 'contact'])->name('contact');
Route::view('/perguntas-frequentes', 'faq')->name('faq');
Route::view('/adocao-responsavel', 'responsible-adoption')->name('responsible-adoption');
Route::view('/privacidade', 'privacy')->name('privacy');

Route::get('/pets', [PetController::class, 'index'])->name('pets.index');
Route::get('/pets/{pet}', [PetController::class, 'show'])->name('pets.show');

Route::get('/admin', [AuthController::class, 'adminEntry'])->name('admin.dashboard');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1')->name('admin.login.store');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::get('/cadastro', [AuthController::class, 'showRegister'])->name('register');
Route::post('/cadastro', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/recuperar-senha', function () {
    return view('auth.forgot-password');
})->name('password.request');
Route::post('/recuperar-senha', function (Request $request) {
    try {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Informe seu e-mail cadastrado.',
            'email.email' => 'Informe um e-mail válido.',
        ]);
        $status = Password::sendResetLink($request->only('email') + ['is_active' => true]);
        Log::info('Recuperação de senha processada.', ['status' => $status, 'mailer' => config('mail.default')]);

        return in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)
            ? back()->withInput($request->only('email'))->with('mensagem', 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir a senha.')->with('recuperacao_aviso', 'Confira a caixa de entrada e o spam. Se já pediu um link, aguarde 60 segundos antes de solicitar outro; o link anterior continua válido por até 60 minutos.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'Não foi possível enviar as instruções agora. Tente novamente mais tarde.']);
    } catch (TransportExceptionInterface $e) {
        report($e);
        $user = User::where('email', $request->input('email'))->first();
        if ($user) {
            Password::deleteToken($user);
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => 'Não foi possível enviar o e-mail de recuperação agora. Tente novamente mais tarde.']);
    } catch (PDOException $e) {
        report($e);

        return back()->with('erro_banco', 'O banco de dados está desconectado ou indisponível. Tente novamente mais tarde.');
    }
})->middleware('throttle:10,1')->name('password.email');
Route::get('/redefinir-senha/{token}', function (string $token) {
    return view('auth.reset-password', compact('token'));
})->name('password.reset');
Route::post('/redefinir-senha', function (Request $request) {
    try {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:8|confirmed'], [
            'token.required' => 'O link é inválido ou expirou. Solicite um novo link de recuperação.',
            'email.required' => 'Informe seu e-mail cadastrado.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe a nova senha.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token') + ['is_active' => true], function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('mensagem', 'Senha alterada com sucesso!')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'O link é inválido ou expirou. Solicite um novo link de recuperação.']);
    } catch (PDOException $e) {
        report($e);

        return back()->with('erro_banco', 'O banco de dados está desconectado ou indisponível. Tente novamente mais tarde.');
    }
})->middleware('throttle:10,1')->name('password.update');

Route::middleware('auth')->group(function () {
    Route::post('/pets/{pet}/adotar', [AdoptionController::class, 'store'])->name('adoptions.store');
    Route::get('/minhas-solicitacoes', [AdoptionController::class, 'mine'])->name('user.adocoes');
    Route::patch('/minhas-solicitacoes/{adoption}/cancelar', [AdoptionController::class, 'cancel'])->name('user.adocoes.cancel');
});

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('/pets', [PetController::class, 'adminIndex'])->name('pets');
    Route::get('/pets/novo', [PetController::class, 'create'])->name('pets.create');
    Route::post('/pets', [PetController::class, 'store'])->name('pets.store');
    Route::get('/pets/{pet}/editar', [PetController::class, 'edit'])->name('pets.edit');
    Route::put('/pets/{pet}', [PetController::class, 'update'])->name('pets.update');
    Route::patch('/pets/{pet}/inativar', [PetController::class, 'deactivate'])->name('pets.deactivate');
    Route::delete('/pets/{pet}', [PetController::class, 'destroy'])->name('pets.destroy');
    Route::patch('/pets/{pet}/restaurar', [PetController::class, 'restore'])->name('pets.restore');
    Route::delete('/midia/{media}', [PetController::class, 'deleteMedia'])->name('media.destroy');
    Route::get('/adocoes', [AdoptionController::class, 'adminIndex'])->name('adocoes');
    Route::patch('/adocoes/{adoption}', [AdoptionController::class, 'update'])->name('adocoes.update');
    Route::get('/historico', [AdoptionController::class, 'history'])->name('historico');
    Route::get('/usuarios', [AdminUserController::class, 'index'])->name('usuarios');
    Route::get('/atividades', [AdminActivityController::class, 'index'])->name('activities');
    Route::get('/ong', [OrganizationController::class, 'edit'])->name('organization.edit');
    Route::put('/ong', [OrganizationController::class, 'update'])->name('organization.update');
    Route::get('/usuarios/novo-administrador', [AdminUserController::class, 'create'])->name('usuarios.create');
    Route::post('/usuarios/administradores', [AdminUserController::class, 'store'])->name('usuarios.store');
    Route::patch('/usuarios/{user}/status', [AdminUserController::class, 'updateStatus'])->name('usuarios.status');
});
