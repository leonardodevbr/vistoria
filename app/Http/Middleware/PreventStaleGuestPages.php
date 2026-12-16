<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impede que o navegador reaproveite páginas de visitante (login, recuperar senha) do cache ou do
 * botão "voltar". Uma cópia antiga carrega um token CSRF de sessão já expirada e o envio cai em 419.
 */
class PreventStaleGuestPages
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Páginas HTML (o Content-Type de uma view ainda pode estar vazio aqui; é definido no envio)
        $contentType = (string) $response->headers->get('Content-Type');
        $isHtmlPage = $response instanceof \Illuminate\Http\Response
            && ($contentType === '' || str_contains($contentType, 'text/html'));

        if ($request->isMethod('GET') && ! $request->user() && $isHtmlPage) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
