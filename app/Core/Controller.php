<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Controller base.
 */
abstract class Controller
{
    protected View $view;
    protected Database $db;

    public function __construct()
    {
        $this->view = new View();
        $this->db = Database::instance();
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = []): void
    {
        // Dados globais disponíveis a todas as views.
        $data['_auth'] = Auth::user();
        $data['_flash'] = Session::pullFlash();
        $data['_title'] = $data['_title'] ?? Config::get('app.name');
        $this->view->render($view, $data);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function success(string $message, array $data = []): never
    {
        Response::success($message, $data);
    }

    protected function fail(string $message, int $status = 400, array $extra = []): never
    {
        Response::error($message, $status, $extra);
    }

    protected function redirect(string $path): never
    {
        Response::redirect($path);
    }

    /**
     * Valida CSRF em requisições que alteram estado. Encerra em caso de falha.
     */
    protected function requireCsrf(Request $request): void
    {
        if (!Csrf::check()) {
            Logger::warning('Falha na verificação CSRF de ' . $request->ip());
            if ($request->isAjax()) {
                Response::error('Token de segurança inválido. Recarregue a página.', 419);
            }
            Session::flash('error', 'Sessão expirada. Tente novamente.');
            Response::redirect('/');
        }
    }

    protected function old(Request $request, string $key, string $default = ''): string
    {
        return View::e($request->string($key, $default));
    }
}
