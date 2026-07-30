<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Inicializa e executa a aplicação.
 */
final class App
{
    private Router $router;

    public function __construct(private string $rootPath)
    {
        Path::boot($rootPath);
        Config::boot(Path::config());
        Logger::boot(Path::storage('logs'));

        date_default_timezone_set((string) Config::get('app.timezone', 'America/Sao_Paulo'));

        $this->configureErrorHandling();
        $this->router = new Router();
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function boot(): void
    {
        // Redireciona para o instalador se ainda não foi instalado.
        if (!is_file(Path::storage('installed.lock')) && !is_file(Path::config('database.php'))) {
            Response::redirectUrl(Url::base() . '/install/');
        }

        Session::start();
        $this->sendSecurityHeaders();

        // Carrega as rotas. $app fica disponível dentro dos arquivos de rota.
        $app = $this;
        require Path::root('routes/web.php');
        require Path::root('routes/ajax.php');
    }

    public function run(): void
    {
        $request = new Request();
        try {
            $this->router->dispatch($request);
        } catch (\Throwable $e) {
            Logger::error('Unhandled: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $this->router->abort(500, $request);
        }
    }

    private function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 1; mode=block');
    }

    private function configureErrorHandling(): void
    {
        $isProd = Config::get('app.environment', 'production') === 'production';
        error_reporting(E_ALL);
        ini_set('display_errors', $isProd ? '0' : '1');
        ini_set('log_errors', '1');

        set_exception_handler(static function (\Throwable $e): void {
            Logger::error('Exception: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            http_response_code(500);
            echo (new View())->renderError(500, 'Erro interno');
        });
    }
}
