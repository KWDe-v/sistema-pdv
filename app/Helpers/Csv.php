<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Geração e leitura de CSV sem dependências externas.
 */
final class Csv
{
    /**
     * Envia um CSV para download e encerra a execução.
     *
     * @param array<int, string> $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function download(string $filename, array $headers, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');

        $out = fopen('php://output', 'w');
        // BOM para compatibilidade com Excel (acentos).
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    /**
     * Lê um arquivo CSV enviado e retorna as linhas.
     *
     * @return array<int, array<int, string>>
     */
    public static function read(string $tmpPath, string $delimiter = ';'): array
    {
        $rows = [];
        if (($handle = fopen($tmpPath, 'r')) !== false) {
            // Remove BOM se existir.
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = array_map(static fn ($v): string => trim((string) $v), $data);
            }
            fclose($handle);
        }
        return $rows;
    }
}
