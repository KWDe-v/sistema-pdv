<?php

declare(strict_types=1);

/**
 * Rotas web (respostas HTML).
 *
 * @var \App\Core\Router $router
 */

use App\Core\App;

/** @var App $app */
$router = $app->router();

// ---- Público / autenticação ----
$router->get('/', 'AuthController@redirectRoot');
$router->get('/login', 'AuthController@showLogin', ['GuestMiddleware']);
$router->post('/login', 'AuthController@login', ['GuestMiddleware']);
$router->post('/logout', 'AuthController@logout', ['AuthMiddleware']);
$router->get('/forgot', 'AuthController@showForgot', ['GuestMiddleware']);
$router->post('/forgot', 'AuthController@forgot', ['GuestMiddleware']);

// ---- Área autenticada ----
$router->group(['AuthMiddleware'], function ($router): void {

    $router->get('/dashboard', 'DashboardController@index');

    // Perfil / senha
    $router->get('/perfil', 'ProfileController@edit');
    $router->post('/perfil/senha', 'ProfileController@changePassword');

    // PDV
    $router->get('/pdv', 'PdvController@index');

    // Vendas
    $router->get('/vendas', 'SaleController@index');
    $router->get('/vendas/{id:\d+}', 'SaleController@show');
    $router->get('/vendas/{id:\d+}/comprovante', 'SaleController@receipt');

    // Caixa
    $router->get('/caixa', 'CashController@index');
    $router->get('/caixa/{id:\d+}/relatorio', 'CashController@report');

    // Produtos
    $router->group(['ManagerMiddleware'], function ($router): void {
        $router->get('/produtos', 'ProductController@index');
        $router->get('/produtos/novo', 'ProductController@create');
        $router->post('/produtos', 'ProductController@store');
        $router->get('/produtos/{id:\d+}/editar', 'ProductController@edit');
        $router->post('/produtos/{id:\d+}', 'ProductController@update');
        $router->post('/produtos/{id:\d+}/excluir', 'ProductController@destroy');
        $router->get('/produtos/exportar', 'ProductController@exportCsv');
        $router->post('/produtos/importar', 'ProductController@importCsv');

        // Categorias
        $router->get('/categorias', 'CategoryController@index');
        $router->post('/categorias', 'CategoryController@store');
        $router->post('/categorias/{id:\d+}', 'CategoryController@update');
        $router->post('/categorias/{id:\d+}/excluir', 'CategoryController@destroy');

        // Fornecedores
        $router->get('/fornecedores', 'SupplierController@index');
        $router->get('/fornecedores/novo', 'SupplierController@create');
        $router->post('/fornecedores', 'SupplierController@store');
        $router->get('/fornecedores/{id:\d+}/editar', 'SupplierController@edit');
        $router->post('/fornecedores/{id:\d+}', 'SupplierController@update');
        $router->post('/fornecedores/{id:\d+}/excluir', 'SupplierController@destroy');

        // Estoque
        $router->get('/estoque', 'StockController@index');
        $router->post('/estoque/ajuste', 'StockController@adjust');
        $router->get('/estoque/{id:\d+}/historico', 'StockController@history');

        // Relatórios
        $router->get('/relatorios', 'ReportController@index');
        $router->get('/relatorios/{tipo}', 'ReportController@show');
        $router->get('/relatorios/{tipo}/csv', 'ReportController@exportCsv');
    });

    // Clientes (caixa também acessa)
    $router->get('/clientes', 'CustomerController@index');
    $router->get('/clientes/novo', 'CustomerController@create');
    $router->post('/clientes', 'CustomerController@store');
    $router->get('/clientes/{id:\d+}/editar', 'CustomerController@edit');
    $router->post('/clientes/{id:\d+}', 'CustomerController@update');
    $router->post('/clientes/{id:\d+}/excluir', 'CustomerController@destroy');

    // Usuários (somente admin)
    $router->group(['AdminMiddleware'], function ($router): void {
        $router->get('/usuarios', 'UserController@index');
        $router->get('/usuarios/novo', 'UserController@create');
        $router->post('/usuarios', 'UserController@store');
        $router->get('/usuarios/{id:\d+}/editar', 'UserController@edit');
        $router->post('/usuarios/{id:\d+}', 'UserController@update');
        $router->post('/usuarios/{id:\d+}/excluir', 'UserController@destroy');
        $router->get('/configuracoes', 'SettingController@index');
        $router->post('/configuracoes', 'SettingController@update');
        $router->get('/auditoria', 'AuditController@index');
    });
});
