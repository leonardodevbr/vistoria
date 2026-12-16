<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Resposta para o erro 419 (sessão expirada / token CSRF vencido) em requisições de página.
 * Em vez da tela "Página expirada", leva o usuário de volta com um token novo:
 * - sem sessão autenticada: tela de login com aviso;
 * - ainda autenticado (ex.: formulário aberto há muito tempo): volta à página com os dados digitados.
 * Requisições AJAX/JSON mantêm a resposta 419 padrão.
 */
final class ExpiredSessionResponse
{
    public const MESSAGE = 'Sua sessão expirou. Entre novamente.';

    public static function render(\Throwable $e, Request $request): ?Response
    {
        if (! $e instanceof HttpExceptionInterface || $e->getStatusCode() !== 419) {
            return null;
        }
        if ($request->expectsJson()) {
            return null;
        }

        if (! $request->user() && Route::has('login')) {
            return redirect()->guest(route('login'))->with('status', self::MESSAGE);
        }

        return redirect()->back()
            ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
            ->with('error', 'A página ficou aberta por muito tempo. Confira os dados e envie novamente.');
    }
}
