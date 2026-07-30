<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\AuditLog;

final class AuditController extends Controller
{
    public function index(Request $request): void
    {
        $this->render('audit/index', [
            '_title' => 'Auditoria',
            'logs'   => (new AuditLog())->recent(200),
        ]);
    }
}
