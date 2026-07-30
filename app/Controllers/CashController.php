<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Models\CashSession;
use App\Services\CashService;

final class CashController extends Controller
{
    public function index(Request $request): void
    {
        if (!Auth::can('cash.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $sessions = new CashSession();
        $current = $sessions->openForUser((int) Auth::id());
        $expected = $current ? $sessions->computeExpected((int) $current['id']) : 0.0;

        $this->render('cash/index', [
            '_title'    => 'Controle de Caixa',
            'current'   => $current,
            'expected'  => $expected,
            'movements' => $current ? $sessions->movements((int) $current['id']) : [],
            'history'   => $sessions->history(30),
        ]);
    }

    public function report(Request $request): void
    {
        $id = (int) $request->param('id');
        $sessions = new CashSession();
        $session = $sessions->find($id);
        if ($session === null) {
            $this->fail('Sessão de caixa não encontrada.', 404);
        }
        $this->render('cash/report', [
            '_title'    => 'Relatório de Caixa',
            '_bare'     => true,
            'session'   => $session,
            'movements' => $sessions->movements($id),
            'expected'  => $sessions->computeExpected($id),
            'company'   => (new \App\Models\Setting())->all(),
        ]);
    }

    public function open(Request $request): void
    {
        if (!Csrf::check()) {
            $this->fail('Token inválido.', 419);
        }
        if (!Auth::can('cash.manage')) {
            $this->fail('Acesso negado.', 403);
        }
        $data = $request->json();
        $amount = (float) ($data['opening_amount'] ?? 0);
        $notes = isset($data['notes']) ? (string) $data['notes'] : null;
        $result = (new CashService())->open((int) Auth::id(), $amount, $notes);
        $this->json($result, $result['ok'] ? 200 : 400);
    }

    public function move(Request $request): void
    {
        if (!Csrf::check()) {
            $this->fail('Token inválido.', 419);
        }
        if (!Auth::can('cash.manage')) {
            $this->fail('Acesso negado.', 403);
        }
        $data = $request->json();
        $result = (new CashService())->movement(
            (int) Auth::id(),
            (string) ($data['type'] ?? ''),
            (float) ($data['amount'] ?? 0),
            isset($data['description']) ? (string) $data['description'] : null
        );
        $this->json($result, $result['ok'] ? 200 : 400);
    }

    public function close(Request $request): void
    {
        if (!Csrf::check()) {
            $this->fail('Token inválido.', 419);
        }
        if (!Auth::can('cash.manage')) {
            $this->fail('Acesso negado.', 403);
        }
        $data = $request->json();
        $result = (new CashService())->close(
            (int) Auth::id(),
            (float) ($data['counted_amount'] ?? 0),
            isset($data['notes']) ? (string) $data['notes'] : null
        );
        $this->json($result, $result['ok'] ? 200 : 400);
    }

    public function status(Request $request): void
    {
        $sessions = new CashSession();
        $current = $sessions->openForUser((int) Auth::id());
        $this->json([
            'ok'       => true,
            'open'     => $current !== null,
            'expected' => $current ? $sessions->computeExpected((int) $current['id']) : 0.0,
            'session'  => $current,
        ]);
    }
}
