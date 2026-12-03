<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\ExpireAdoptionReservations;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureActiveAccount::class, ExpireAdoptionReservations::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->routeIs('password.email')) {
                return back()->withInput($request->only('email'))->with('recuperacao_aviso', 'Você fez várias solicitações seguidas. Aguarde 60 segundos e tente novamente. Se já recebeu um link, use-o para redefinir sua senha.');
            }

            return null;
        });
        // Evita que falhas de consulta ao banco exibam a página técnica do Laravel.
        $exceptions->render(function (PDOException $e, Request $request) {
            report($e);

            if (in_array($request->method(), ['GET', 'HEAD'])) {
                return response()->view('errors.database-unavailable', [], 503);
            }

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('erro_banco', 'O banco de dados está desconectado ou indisponível. Não foi possível concluir a operação. Tente novamente mais tarde.');
        });
    })->create();
