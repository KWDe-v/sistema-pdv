<?php

declare(strict_types=1);

/**
 * Rotas AJAX (respostas JSON, consumidas via Fetch API).
 *
 * @var \App\Core\App $app
 */

use App\Core\App;

/** @var App $app */
$router = $app->router();

$router->group(['AuthMiddleware'], function ($router): void {

    // Dashboard
    $router->get('/ajax/dashboard', 'DashboardController@data');

    // PDV
    $router->get('/ajax/produtos/buscar', 'PdvController@search');
    $router->get('/ajax/clientes/buscar', 'PdvController@searchCustomer');
    $router->post('/ajax/venda/finalizar', 'PdvController@finalize');
    $router->post('/ajax/venda/suspender', 'PdvController@suspend');
    $router->get('/ajax/venda/suspensas', 'PdvController@suspendedList');
    $router->get('/ajax/venda/{id:\d+}/recuperar', 'PdvController@resume');
    $router->post('/ajax/venda/{id:\d+}/cancelar', 'PdvController@cancel', ['ManagerMiddleware']);

    // Caixa
    $router->post('/ajax/caixa/abrir', 'CashController@open');
    $router->post('/ajax/caixa/movimentar', 'CashController@move');
    $router->post('/ajax/caixa/fechar', 'CashController@close');
    $router->get('/ajax/caixa/status', 'CashController@status');

    // Consulta de CEP (proxy opcional — o formulário funciona sem ele)
    $router->get('/ajax/cep/{cep:\d{8}}', 'CustomerController@lookupCep');
});
