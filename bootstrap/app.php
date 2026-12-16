<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\PreventStaleGuestPages::class]);
        $middleware->alias(['admin' => \App\Http\Middleware\AdminOnly::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419 (sessão expirada) em página: volta ao login/formulário com token novo em vez da tela de erro
        $exceptions->render(fn (\Throwable $e, \Illuminate\Http\Request $request) => \App\Support\ExpiredSessionResponse::render($e, $request));
        $exceptions->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Registro não encontrado.'], 404);
            }
            return redirect()->route('inspections.index')->with('erro', 'Registro não encontrado.');
        });
        $exceptions->renderable(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Registro não encontrado.'], 404);
            }
            return redirect()->route('inspections.index')->with('erro', 'Registro não encontrado.');
        });
    })->create();
