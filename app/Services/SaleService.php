<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Helpers\Money;
use App\Models\AuditLog;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\StockMovement;

/**
 * Regras de negócio da venda. TODOS os valores são recalculados no
 * servidor — nada vindo do navegador é confiável.
 */
final class SaleService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /**
     * Finaliza uma venda de forma atômica e segura.
     *
     * @param array{
     *   items: array<int, array{product_id:int, quantity:float, discount?:float, note?:string}>,
     *   customer_id?: int|null,
     *   discount?: float,
     *   addition?: float,
     *   payments: array<int, array{method_id:int, amount:float}>,
     *   note?: string,
     *   suspend?: bool
     * } $input
     *
     * @return array{ok:bool, message:string, sale_id?:int, change?:float}
     */
    public function finalize(array $input, int $userId, ?int $cashSessionId): array
    {
        $items = $input['items'] ?? [];
        if (!is_array($items) || $items === []) {
            return ['ok' => false, 'message' => 'A venda não possui itens.'];
        }

        $suspend = !empty($input['suspend']);

        // Caixa obrigatório para vendas efetivadas.
        if (!$suspend && $cashSessionId === null) {
            return ['ok' => false, 'message' => 'Nenhum caixa aberto. Abra o caixa antes de vender.'];
        }

        $maxDiscountPercent = (float) (new Setting())->get(
            'max_discount_percent',
            (string) Config::get('app.max_discount_percent', 20)
        );

        try {
            $this->db->begin();

            $subtotal = 0.0;
            $costTotal = 0.0;
            $resolvedItems = [];

            foreach ($items as $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $quantity  = (float) ($line['quantity'] ?? 0);
                $itemDiscount = max(0.0, (float) ($line['discount'] ?? 0));
                $note = isset($line['note']) ? mb_substr((string) $line['note'], 0, 200) : null;

                if ($productId <= 0 || $quantity <= 0) {
                    throw new SaleException('Item inválido na venda.');
                }

                // Rebusca o produto e trava a linha para consistência de estoque.
                $product = $this->db->fetch(
                    "SELECT id, name, price, cost_price, stock, unit, allow_discount, control_stock, active, deleted_at
                     FROM products WHERE id = ? FOR UPDATE",
                    [$productId]
                );

                if ($product === null || $product['deleted_at'] !== null || (int) $product['active'] !== 1) {
                    throw new SaleException('Produto indisponível na venda.');
                }

                // Preço SEMPRE do banco.
                $unitPrice = (float) $product['price'];
                $costPrice = (float) $product['cost_price'];

                if ($itemDiscount > 0 && (int) $product['allow_discount'] !== 1) {
                    throw new SaleException("O produto \"{$product['name']}\" não permite desconto.");
                }

                $lineGross = Money::mul($unitPrice, $quantity);
                if ($itemDiscount > $lineGross) {
                    throw new SaleException('Desconto de item maior que o valor do item.');
                }
                $lineTotal = Money::sub($lineGross, $itemDiscount);

                // Verifica estoque (apenas quando controla e não é suspensão).
                if (!$suspend && (int) $product['control_stock'] === 1) {
                    if ((float) $product['stock'] < $quantity) {
                        throw new SaleException("Estoque insuficiente para \"{$product['name']}\".");
                    }
                }

                $subtotal = Money::add($subtotal, $lineTotal);
                $costTotal = Money::add($costTotal, Money::mul($costPrice, $quantity));

                $resolvedItems[] = [
                    'product_id'   => $productId,
                    'description'  => (string) $product['name'],
                    'quantity'     => $quantity,
                    'unit_price'   => $unitPrice,
                    'cost_price'   => $costPrice,
                    'discount'     => $itemDiscount,
                    'total'        => $lineTotal,
                    'control_stock'=> (int) $product['control_stock'] === 1,
                    'note'         => $note,
                ];
            }

            // Desconto e acréscimo gerais (validados no servidor).
            $discount = max(0.0, (float) ($input['discount'] ?? 0));
            $addition = max(0.0, (float) ($input['addition'] ?? 0));

            if ($discount > $subtotal) {
                throw new SaleException('Desconto maior que o subtotal.');
            }

            $discountPercent = $subtotal > 0 ? ($discount / $subtotal) * 100 : 0;
            if ($discountPercent > $maxDiscountPercent + 0.001) {
                throw new SaleException(sprintf(
                    'Desconto de %.1f%% excede o limite permitido de %.1f%%.',
                    $discountPercent,
                    $maxDiscountPercent
                ));
            }

            $total = Money::add(Money::sub($subtotal, $discount), $addition);
            $profit = Money::sub(Money::sub($total, $addition), $costTotal);

            $customerId = isset($input['customer_id']) && (int) $input['customer_id'] > 0
                ? (int) $input['customer_id']
                : null;
            if ($customerId !== null) {
                $exists = $this->db->scalar(
                    "SELECT id FROM customers WHERE id = ? AND deleted_at IS NULL",
                    [$customerId]
                );
                if ($exists === null) {
                    $customerId = null;
                }
            }

            // ---- Pagamentos ----
            $paid = 0.0;
            $changeAmount = 0.0;
            $validPayments = [];

            if (!$suspend) {
                $payments = $input['payments'] ?? [];
                if (!is_array($payments) || $payments === []) {
                    throw new SaleException('Informe ao menos uma forma de pagamento.');
                }

                $methods = [];
                foreach ((new PaymentMethod())->active() as $m) {
                    $methods[(int) $m['id']] = $m;
                }

                foreach ($payments as $pay) {
                    $methodId = (int) ($pay['method_id'] ?? 0);
                    $amount   = Money::round((float) ($pay['amount'] ?? 0));
                    if (!isset($methods[$methodId]) || $amount <= 0) {
                        throw new SaleException('Forma de pagamento inválida.');
                    }
                    $paid = Money::add($paid, $amount);
                    $validPayments[] = ['method_id' => $methodId, 'amount' => $amount, 'method' => $methods[$methodId]];
                }

                if ($paid + 0.005 < $total) {
                    throw new SaleException('Valor pago inferior ao total da venda.');
                }

                $changeAmount = Money::sub($paid, $total);
            }

            // ---- Persistência ----
            $status = $suspend ? 'suspended' : 'completed';
            $this->db->execute(
                "INSERT INTO sales
                    (cash_session_id, user_id, customer_id, subtotal, discount, addition, total,
                     cost_total, profit, paid, change_amount, status, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $suspend ? null : $cashSessionId, $userId, $customerId,
                    $subtotal, $discount, $addition, $total,
                    $costTotal, $profit, $paid, $changeAmount, $status,
                    isset($input['note']) ? mb_substr((string) $input['note'], 0, 255) : null,
                ]
            );
            $saleId = $this->db->insertId();

            $stock = new StockMovement();

            foreach ($resolvedItems as $item) {
                $this->db->execute(
                    "INSERT INTO sale_items
                        (sale_id, product_id, description, quantity, unit_price, cost_price, discount, total, note)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $saleId, $item['product_id'], $item['description'], $item['quantity'],
                        $item['unit_price'], $item['cost_price'], $item['discount'], $item['total'], $item['note'],
                    ]
                );

                // Baixa de estoque somente em venda efetivada.
                if (!$suspend && $item['control_stock']) {
                    $stock->move(
                        $item['product_id'],
                        'venda',
                        -$item['quantity'],
                        $userId,
                        'Venda #' . $saleId,
                        'sale',
                        $saleId
                    );
                }
            }

            if (!$suspend) {
                foreach ($validPayments as $pay) {
                    $this->db->execute(
                        "INSERT INTO sale_payments (sale_id, payment_method_id, amount) VALUES (?, ?, ?)",
                        [$saleId, $pay['method_id'], $pay['amount']]
                    );

                    // Movimentação de caixa (apenas dinheiro entra fisicamente no caixa).
                    if (($pay['method']['code'] ?? '') === 'cash') {
                        $this->db->execute(
                            "INSERT INTO cash_movements
                                (cash_session_id, user_id, type, amount, direction, description, sale_id)
                             VALUES (?, ?, 'sale', ?, 'in', ?, ?)",
                            [$cashSessionId, $userId, $pay['amount'], 'Venda #' . $saleId, $saleId]
                        );
                    }
                }

                // Movimentação financeira (receita).
                $this->db->execute(
                    "INSERT INTO financial_movements
                        (type, description, category, amount, paid_at, status, sale_id, user_id)
                     VALUES ('receita', ?, 'Venda', ?, NOW(), 'paid', ?, ?)",
                    ['Venda #' . $saleId, $total, $saleId, $userId]
                );
            }

            // Auditoria.
            (new AuditLog())->log(
                $userId,
                $suspend ? 'sale.suspend' : 'sale.create',
                'sale',
                $saleId,
                sprintf('total=%.2f desconto=%.2f itens=%d', $total, $discount, count($resolvedItems)),
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)
            );

            $this->db->commit();

            return [
                'ok'      => true,
                'message' => $suspend ? 'Venda suspensa com sucesso.' : 'Venda finalizada com sucesso.',
                'sale_id' => $saleId,
                'change'  => $changeAmount,
            ];
        } catch (SaleException $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            $this->db->rollback();
            Logger::error('SaleService.finalize: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Erro ao processar a venda. Tente novamente.'];
        }
    }

    /**
     * Cancela uma venda, estornando estoque e financeiro.
     *
     * @return array{ok:bool, message:string}
     */
    public function cancel(int $saleId, int $userId): array
    {
        try {
            $this->db->begin();

            $sale = $this->db->fetch("SELECT * FROM sales WHERE id = ? FOR UPDATE", [$saleId]);
            if ($sale === null) {
                throw new SaleException('Venda não encontrada.');
            }
            if ($sale['status'] !== 'completed') {
                throw new SaleException('Somente vendas concluídas podem ser canceladas.');
            }

            $items = $this->db->fetchAll("SELECT * FROM sale_items WHERE sale_id = ?", [$saleId]);
            $stock = new StockMovement();

            foreach ($items as $item) {
                if ($item['product_id'] === null) {
                    continue;
                }
                $product = $this->db->fetch(
                    "SELECT control_stock FROM products WHERE id = ?",
                    [(int) $item['product_id']]
                );
                if ($product !== null && (int) $product['control_stock'] === 1) {
                    $stock->move(
                        (int) $item['product_id'],
                        'cancelamento',
                        (float) $item['quantity'],
                        $userId,
                        'Cancelamento da venda #' . $saleId,
                        'sale_cancel',
                        $saleId
                    );
                }
            }

            $this->db->execute(
                "UPDATE sales SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = ? WHERE id = ?",
                [$userId, $saleId]
            );

            // Estorna financeiro.
            $this->db->execute(
                "UPDATE financial_movements SET status = 'cancelled' WHERE sale_id = ?",
                [$saleId]
            );

            // Registra saída de caixa referente ao dinheiro devolvido.
            if ($sale['cash_session_id'] !== null) {
                $cashPaid = (float) $this->db->scalar(
                    "SELECT COALESCE(SUM(sp.amount),0) FROM sale_payments sp
                     JOIN payment_methods pm ON pm.id = sp.payment_method_id
                     WHERE sp.sale_id = ? AND pm.code = 'cash'",
                    [$saleId]
                );
                if ($cashPaid > 0) {
                    $this->db->execute(
                        "INSERT INTO cash_movements
                            (cash_session_id, user_id, type, amount, direction, description, sale_id)
                         VALUES (?, ?, 'adjust', ?, 'out', ?, ?)",
                        [(int) $sale['cash_session_id'], $userId, $cashPaid, 'Estorno venda #' . $saleId, $saleId]
                    );
                }
            }

            (new AuditLog())->log(
                $userId,
                'sale.cancel',
                'sale',
                $saleId,
                'Venda cancelada',
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)
            );

            $this->db->commit();
            return ['ok' => true, 'message' => 'Venda cancelada com sucesso.'];
        } catch (SaleException $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            $this->db->rollback();
            Logger::error('SaleService.cancel: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Erro ao cancelar a venda.'];
        }
    }
}
