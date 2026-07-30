<?php

declare(strict_types=1);

/**
 * Configurações gerais da aplicação.
 *
 * A base_url é detectada automaticamente, permitindo que o sistema
 * funcione tanto na raiz do domínio quanto dentro de uma subpasta
 * (ex.: https://dominio.com.br/pdv/).
 */

return [
    'name'        => 'PDV — Ponto de Venda',
    'version'     => '1.0.0',
    'timezone'    => 'America/Sao_Paulo',
    'locale'      => 'pt_BR',

    // 'auto' detecta automaticamente. Defina manualmente se necessário,
    // por exemplo: 'https://dominio.com.br/pdv'
    'base_url'    => 'auto',

    // Ambiente: 'production' oculta detalhes técnicos de erro.
    'environment' => 'production',

    // Segurança de sessão / login.
    'session_name'          => 'PDVSESSID',
    'session_lifetime'      => 60 * 60 * 4, // 4 horas
    'login_max_attempts'    => 5,
    'login_lockout_minutes' => 15,

    // Limite máximo de desconto percentual permitido em uma venda
    // sem autorização de gerente.
    'max_discount_percent'  => 20.0,

    // Uploads
    'upload_max_bytes'      => 3 * 1024 * 1024, // 3 MB
    'upload_image_types'    => ['jpg', 'jpeg', 'png', 'webp'],
    'upload_image_mimes'    => ['image/jpeg', 'image/png', 'image/webp'],
];
