<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Restringe o acesso ao perfil administrador.
 */
final class AdminMiddleware
{
    public function handle(Request $request): void
    {
        if (Auth::is('admin')) {
            return;
        }
        $this->deny($request);
    }

    private function deny(Request $request): never
    {
        if ($request->isAjax()) {
            Response::error('Acesso negado.', 403);
        }
        http_response_code(403);
        echo (new View())->renderError(403, 'Acesso negado');
        exit;
    }
}
