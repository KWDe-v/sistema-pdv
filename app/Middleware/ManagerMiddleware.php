<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Restringe o acesso aos perfis administrador e gerente.
 */
final class ManagerMiddleware
{
    public function handle(Request $request): void
    {
        if (Auth::hasRole('admin', 'manager')) {
            return;
        }
        if ($request->isAjax()) {
            Response::error('Acesso negado.', 403);
        }
        http_response_code(403);
        echo (new View())->renderError(403, 'Acesso negado');
        exit;
    }
}
