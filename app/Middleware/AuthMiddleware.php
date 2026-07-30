<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Garante que o usuário esteja autenticado.
 */
final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (Auth::check()) {
            return;
        }

        if ($request->isAjax()) {
            Response::error('Não autenticado.', 401);
        }

        Session::set('_intended', $request->uri());
        Session::flash('error', 'Faça login para continuar.');
        Response::redirect('/login');
    }
}
