<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validador simples baseado em regras por campo.
 */
final class Validator
{
    /** @var array<string, array<int, string>> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function make(array $data): self
    {
        return new self($data);
    }

    /**
     * @param array<string, string> $rules Ex.: ['nome' => 'required|max:100']
     * @param array<string, string> $labels Rótulos amigáveis.
     */
    public function validate(array $rules, array $labels = []): bool
    {
        foreach ($rules as $field => $ruleset) {
            $value = $this->data[$field] ?? null;
            $label = $labels[$field] ?? $field;

            foreach (explode('|', $ruleset) as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $this->applyRule($field, $label, $value, $name, $param);
            }
        }
        return $this->errors === [];
    }

    private function applyRule(string $field, string $label, mixed $value, string $rule, ?string $param): void
    {
        $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);

        switch ($rule) {
            case 'required':
                if ($isEmpty) {
                    $this->add($field, "O campo {$label} é obrigatório.");
                }
                break;

            case 'numeric':
                if (!$isEmpty && !is_numeric($value)) {
                    $this->add($field, "O campo {$label} deve ser numérico.");
                }
                break;

            case 'integer':
                if (!$isEmpty && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->add($field, "O campo {$label} deve ser um número inteiro.");
                }
                break;

            case 'min':
                if (!$isEmpty && mb_strlen((string) $value) < (int) $param) {
                    $this->add($field, "O campo {$label} deve ter ao menos {$param} caracteres.");
                }
                break;

            case 'max':
                if (!$isEmpty && mb_strlen((string) $value) > (int) $param) {
                    $this->add($field, "O campo {$label} deve ter no máximo {$param} caracteres.");
                }
                break;

            case 'minval':
                if (!$isEmpty && (float) $value < (float) $param) {
                    $this->add($field, "O campo {$label} deve ser maior ou igual a {$param}.");
                }
                break;

            case 'email':
                if (!$isEmpty && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $this->add($field, "O campo {$label} deve ser um e-mail válido.");
                }
                break;

            case 'in':
                $options = explode(',', (string) $param);
                if (!$isEmpty && !in_array((string) $value, $options, true)) {
                    $this->add($field, "O campo {$label} contém um valor inválido.");
                }
                break;

            case 'cpf':
                if (!$isEmpty && !Validator::validCpf((string) $value)) {
                    $this->add($field, "CPF inválido.");
                }
                break;

            case 'cnpj':
                if (!$isEmpty && !Validator::validCnpj((string) $value)) {
                    $this->add($field, "CNPJ inválido.");
                }
                break;

            case 'cpfcnpj':
                if (!$isEmpty) {
                    $digits = preg_replace('/\D/', '', (string) $value) ?? '';
                    $ok = strlen($digits) === 11 ? self::validCpf($digits) : self::validCnpj($digits);
                    if (!$ok) {
                        $this->add($field, "CPF/CNPJ inválido.");
                    }
                }
                break;
        }
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        foreach ($this->errors as $messages) {
            return $messages[0];
        }
        return 'Dados inválidos.';
    }

    // -------- Validação de documentos brasileiros --------

    public static function validCpf(string $cpf): bool
    {
        $cpf = preg_replace('/\D/', '', $cpf) ?? '';
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }
        return true;
    }

    public static function validCnpj(string $cnpj): bool
    {
        $cnpj = preg_replace('/\D/', '', $cnpj) ?? '';
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }
        $lengths = [12, 13];
        $weights = [
            12 => [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            13 => [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        ];
        foreach ($lengths as $len) {
            $sum = 0;
            for ($i = 0; $i < $len; $i++) {
                $sum += (int) $cnpj[$i] * $weights[$len][$i];
            }
            $mod = $sum % 11;
            $digit = $mod < 2 ? 0 : 11 - $mod;
            if ((int) $cnpj[$len] !== $digit) {
                return false;
            }
        }
        return true;
    }
}
