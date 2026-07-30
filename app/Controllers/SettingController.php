<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Setting;

final class SettingController extends Controller
{
    private const KEYS = [
        'company_name', 'company_document', 'company_phone',
        'company_address', 'company_city', 'company_state',
        'receipt_message', 'max_discount_percent',
    ];

    public function index(Request $request): void
    {
        $this->render('settings/index', [
            '_title'   => 'Configurações',
            'settings' => (new Setting())->all(),
        ]);
    }

    public function update(Request $request): void
    {
        $this->requireCsrf($request);
        $setting = new Setting();
        foreach (self::KEYS as $key) {
            $value = $request->string($key);
            if ($key === 'max_discount_percent') {
                $value = (string) max(0, min(100, (float) str_replace(',', '.', $value)));
            }
            $setting->set($key, mb_substr($value, 0, 255));
        }
        Session::flash('success', 'Configurações salvas.');
        $this->redirect('/configuracoes');
    }
}
