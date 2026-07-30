<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Roteador próprio com suporte a métodos HTTP, parâmetros de rota,
 * middlewares, respostas HTML/JSON e páginas de erro.
 */
final class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:mixed,middleware:array<int,string>}> */
    private array $routes = [];

    /** @var array<int, string> */
    private array $groupMiddleware = [];

    public function get(string $pattern, mixed $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, mixed $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, mixed $handler, array $middleware = []): void
    {
        $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, mixed $handler, array $middleware = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middleware);
    }

    /**
     * Agrupa rotas sob middlewares comuns.
     */
    public function group(array $middleware, callable $callback): void
    {
        $previous = $this->groupMiddleware;
        $this->groupMiddleware = array_merge($previous, $middleware);
        $callback($this);
        $this->groupMiddleware = $previous;
    }

    private function add(string $method, string $pattern, mixed $handler, array $middleware): void
    {
        $this->routes[] = [
            'method'     => $method,
            'pattern'    => $pattern,
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $uri = $request->uri();

        $matchedPathButNotMethod = false;

        foreach ($this->routes as $route) {
            $regex = $this->compile($route['pattern']);
            if (!preg_match($regex, $uri, $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $matchedPathButNotMethod = true;
                continue;
            }

            // Extrai parâmetros nomeados.
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $request->params[$key] = $value;
                }
            }

            // Executa middlewares.
            foreach ($route['middleware'] as $mw) {
                $this->runMiddleware($mw, $request);
            }

            $this->invoke($route['handler'], $request);
            return;
        }

        if ($matchedPathButNotMethod) {
            $this->abort(405, $request);
        }
        $this->abort(404, $request);
    }

    private function compile(string $pattern): string
    {
        $pattern = '/' . trim($pattern, '/');
        // {id} -> named capture; {id:\d+} -> com restrição.
        $regex = preg_replace_callback(
            '#\{([a-zA-Z_]\w*)(?::([^}]+))?\}#',
            static function (array $m): string {
                $name = $m[1];
                $constraint = $m[2] ?? '[^/]+';
                return '(?P<' . $name . '>' . $constraint . ')';
            },
            $pattern
        );
        return '#^' . $regex . '$#';
    }

    private function runMiddleware(string $name, Request $request): void
    {
        $class = 'App\\Middleware\\' . $name;
        if (!class_exists($class)) {
            Logger::error("Middleware não encontrado: {$class}");
            $this->abort(500, $request);
        }
        /** @var object{handle: callable} $instance */
        $instance = new $class();
        $instance->handle($request);
    }

    private function invoke(mixed $handler, Request $request): void
    {
        if (is_callable($handler)) {
            $handler($request);
            return;
        }

        // Formato "Controller@method".
        [$controller, $action] = explode('@', (string) $handler);
        $class = 'App\\Controllers\\' . $controller;

        if (!class_exists($class) || !method_exists($class, $action)) {
            Logger::error("Handler inválido: {$class}@{$action}");
            $this->abort(500, $request);
        }

        $instance = new $class();
        $instance->$action($request);
    }

    public function abort(int $code, Request $request): never
    {
        http_response_code($code);

        if ($request->isAjax()) {
            $messages = [403 => 'Acesso negado.', 404 => 'Não encontrado.', 405 => 'Método não permitido.', 500 => 'Erro interno.'];
            Response::json(['ok' => false, 'message' => $messages[$code] ?? 'Erro.'], $code);
        }

        $view = new View();
        $titles = [403 => 'Acesso negado', 404 => 'Página não encontrada', 405 => 'Método não permitido', 500 => 'Erro interno'];
        echo $view->renderError($code, $titles[$code] ?? 'Erro');
        exit;
    }
}
