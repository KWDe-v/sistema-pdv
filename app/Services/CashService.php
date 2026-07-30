<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Helpers\Money;
use App\Models\AuditLog;
use App\Models\CashSession;

/**
 * Controle de caixa: abertura, movimentações e fechamento.
 */
final class CashService
{
    private Database $db;
    private CashSession $sessions;

    public function __construct()
    {
        $this->db = Database::instance();
        $this->sessions = new CashSession();
    }

    /**
     * @return array{ok:bool, message:string, session_id?:int}
     */
    public function open(int $userId, float $openingAmount, ?string $notes): array
    {
        if ($this->sessions->openForUser($userId) !== null) {
            return ['ok' => false, 'message' => 'Já existe um caixa aberto para este operador.'];
        }
        $openingAmount = max(0.0, Money::round($openingAmount));

        try {
            $this->db->begin();
            $this->db->execute(
                "INSERT INTO cash_sessions (user_id, opening_amount, status, notes) VALUES (?, ?, 'open', ?)",
                [$userId, $openingAmount, $notes]
            );
            $sessionId = $this->db->insertId();

            $this->db->execute(
                "INSERT INTO cash_movements
                    (cash_session_id, user_id, type, amount, direction, description)
                 VALUES (?, ?, 'opening', ?, 'in', 'Abertura de caixa')",
                [$sessionId, $userId, $openingAmount]
            );

            (new AuditLog())->log($userId, 'cash.open', 'cash_session', $sessionId, sprintf('abertura=%.2f', $openingAmount));
            $this->db->commit();
            return ['ok' => true, 'message' => 'Caixa aberto com sucesso.', 'session_id' => $sessionId];
        } catch (\Throwable $e) {
            $this->db->rollback();
            Logger::error('CashService.open: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Erro ao abrir o caixa.'];
        }
    }

    /**
     * Registra sangria, suprimento, reforço ou retirada.
     *
     * @return array{ok:bool, message:string}
     */
    public function movement(int $userId, string $type, float $amount, ?string $description): array
    {
        $directions = [
            'sangria'    => 'out',
            'retirada'   => 'out',
            'suprimento' => 'in',
            'reforco'    => 'in',
        ];
        if (!isset($directions[$type])) {
            return ['ok' => false, 'message' => 'Tipo de movimentação inválido.'];
        }
        $amount = Money::round($amount);
        if ($amount <= 0) {
            return ['ok' => false, 'message' => 'Informe um valor válido.'];
        }

        $session = $this->sessions->openForUser($userId);
        if ($session === null) {
            return ['ok' => false, 'message' => 'Nenhum caixa aberto.'];
        }

        $direction = $directions[$type];

        // Não permite sangria/retirada maior que o disponível em caixa.
        if ($direction === 'out') {
            $available = $this->sessions->computeExpected((int) $session['id']);
            if ($amount > $available + 0.005) {
                return ['ok' => false, 'message' => 'Valor superior ao disponível em caixa.'];
            }
        }

        $this->db->execute(
            "INSERT INTO cash_movements
                (cash_session_id, user_id, type, amount, direction, description)
             VALUES (?, ?, ?, ?, ?, ?)",
            [(int) $session['id'], $userId, $type, $amount, $direction, $description]
        );

        (new AuditLog())->log($userId, 'cash.movement', 'cash_session', (int) $session['id'], sprintf('%s %.2f', $type, $amount));

        return ['ok' => true, 'message' => 'Movimentação registrada.'];
    }

    /**
     * Fecha o caixa comparando esperado x informado.
     *
     * @return array{ok:bool, message:string, difference?:float, expected?:float}
     */
    public function close(int $userId, float $countedAmount, ?string $notes): array
    {
        $session = $this->sessions->openForUser($userId);
        if ($session === null) {
            return ['ok' => false, 'message' => 'Nenhum caixa aberto.'];
        }

        $expected = Money::round($this->sessions->computeExpected((int) $session['id']));
        $counted = Money::round($countedAmount);
        $difference = Money::sub($counted, $expected);

        try {
            $this->db->begin();
            $this->db->execute(
                "UPDATE cash_sessions
                 SET status = 'closed', closed_at = NOW(), expected_amount = ?, closing_amount = ?,
                     difference = ?, notes = CONCAT(COALESCE(notes,''), ?)
                 WHERE id = ?",
                [$expected, $counted, $difference, $notes ? "\n" . $notes : '', (int) $session['id']]
            );
            (new AuditLog())->log(
                $userId,
                'cash.close',
                'cash_session',
                (int) $session['id'],
                sprintf('esperado=%.2f informado=%.2f diferenca=%.2f', $expected, $counted, $difference)
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            Logger::error('CashService.close: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Erro ao fechar o caixa.'];
        }

        return [
            'ok'         => true,
            'message'    => 'Caixa fechado com sucesso.',
            'difference' => $difference,
            'expected'   => $expected,
        ];
    }
}
