<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Renderização de views PHP com layout.
 */
final class View
{
    /**
     * Renderiza uma view dentro do layout principal.
     *
     * @param array<string, mixed> $data
     */
    public function render(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        $content = $this->partial($view, $data);
        $data['content'] = $content;
        echo $this->partial($layout, $data);
    }

    /**
     * Renderiza uma view sem layout e retorna a string.
     *
     * @param array<string, mixed> $data
     */
    public function partial(string $view, array $data = []): string
    {
        $file = Path::views(str_replace('.', '/', $view) . '.php');
        if (!is_file($file)) {
            Logger::error("View não encontrada: {$view}");
            throw new \RuntimeException("View não encontrada: {$view}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    public function renderError(int $code, string $title): string
    {
        $data = ['code' => $code, 'title' => $title];
        try {
            return $this->partial('errors/error', $data + ['content' => '']);
        } catch (\Throwable) {
            return "<!doctype html><html lang='pt-br'><meta charset='utf-8'><title>{$code}</title>"
                . "<body style='font-family:sans-serif;text-align:center;padding:60px'>"
                . "<h1 style='font-size:64px;margin:0'>{$code}</h1><p>{$title}</p></body></html>";
        }
    }

    /** Escapa saída para HTML. */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
