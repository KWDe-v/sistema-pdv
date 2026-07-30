# PDV — Ponto de Venda

Sistema completo de Ponto de Venda em **PHP puro** (sem frameworks, sem Composer,
sem Node.js), pensado para **hospedagem compartilhada**. Basta enviar os arquivos,
importar o banco e configurar a conexão.

- PHP 8.1+ · POO · MySQLi + Prepared Statements
- HTML5 · CSS utilitário próprio (inspirado no Tailwind) · JavaScript puro + Fetch API
- Modo claro e escuro
- Funciona na raiz do domínio **ou** em subpasta (`/pdv/`)
- Funciona **com ou sem** `mod_rewrite`

---

## 1. Requisitos

- PHP **8.1 ou superior**
- MySQL 5.7+ / MariaDB 10.3+
- Extensões: `mysqli`, `mbstring`, `json`, `session`, `fileinfo`
- Servidor Apache (cPanel, DirectAdmin, Hostinger, Locaweb, HostGator, XAMPP, Laragon…)

Não é necessário SSH, Composer, NPM, workers, cron ou serviços em segundo plano.

---

## 2. Instalação

### Opção A — Instalador Web (recomendado)

1. Envie todos os arquivos para `public_html/` (ou subpasta, ex.: `public_html/pdv/`).
2. Crie um banco de dados MySQL no painel da hospedagem.
3. Acesse `https://seudominio.com.br/install/` no navegador.
4. O instalador verifica os requisitos, testa a conexão, **importa o banco**,
   grava a configuração e cria o administrador.
5. **Remova a pasta `install/`** ao terminar.
6. Acesse o domínio e faça login.

### Opção B — Instalação Manual (phpMyAdmin)

1. Envie os arquivos para `public_html/`.
2. Crie o banco de dados no painel.
3. No **phpMyAdmin**, selecione o banco e importe `database/pdv.sql`.
4. Edite `config/database.php` com host, banco, usuário e senha.
5. Acesse o domínio e faça login.

> O arquivo `database/pdv.sql` **não** contém `CREATE DATABASE` — crie o banco pelo painel.

### Acesso padrão (instalação manual)

| Perfil        | E-mail             | Senha       |
|---------------|--------------------|-------------|
| Administrador | `admin@pdv.local`  | `admin123`  |
| Gerente       | `gerente@pdv.local`| `admin123`  |
| Caixa         | `caixa@pdv.local`  | `admin123`  |

> **Altere as senhas imediatamente** em *Usuários* / *Meu Perfil*.
> O instalador web remove os usuários de exemplo automaticamente.

---

## 3. Estrutura

```
pdv/
├── index.php            Front controller
├── .htaccess            URLs amigáveis + segurança
├── config/              app.php, database.php  (bloqueado ao público)
├── app/
│   ├── Core/            Autoload, Database, Router, Auth, Csrf, Session, ...
│   ├── Controllers/
│   ├── Models/
│   ├── Services/        SaleService (venda), CashService, ReportService, ...
│   ├── Middleware/
│   ├── Helpers/
│   └── Views/
├── routes/              web.php (HTML) e ajax.php (JSON)
├── assets/              css/ (tailwind.min.css próprio, app.css, print.css), js/
├── uploads/             imagens (execução de PHP bloqueada)
├── database/pdv.sql
├── storage/             logs, cache, sessions, installed.lock
└── install/             instalador web (remover após instalar)
```

---

## 4. URL base (raiz ou subpasta)

Detectada automaticamente. Para fixar manualmente, edite `config/app.php`:

```php
'base_url' => 'https://seudominio.com.br/pdv',
```

Sem `mod_rewrite`, o sistema funciona com URLs no formato `index.php?route=produtos`.

---

## 5. Funcionalidades

- **Dashboard**: vendas do dia, ticket médio, lucro, caixa, gráfico de 7 dias, estoque.
- **PDV**: busca por nome/código/SKU/código de barras, leitor de código de barras,
  favoritos, carrinho, desconto/acréscimo, cliente, pagamento dividido, troco,
  suspender/recuperar venda, atalhos de teclado, comprovante.
- **Caixa**: abertura, sangria, suprimento, reforço, retirada, fechamento com
  conferência (esperado × informado), histórico e relatório.
- **Produtos**: CRUD, imagem, favoritos, importar/exportar CSV, ajuste de estoque, histórico.
- **Clientes**: CRUD, validação de CPF/CNPJ, consulta de CEP (opcional).
- **Fornecedores, Categorias, Estoque** (10 tipos de movimentação).
- **Relatórios**: vendas, pagamentos, descontos, cancelamentos, caixa, estoque,
  contas a pagar/receber — com impressão e exportação CSV.
- **Comprovante**: 58 mm, 80 mm e A4 (`@media print`).
- **Usuários e permissões** (admin, gerente, caixa) validadas no backend.
- **Auditoria** de ações e **modo dark**.

### Atalhos do PDV

| Tecla | Ação            | Tecla | Ação            |
|-------|-----------------|-------|-----------------|
| F2    | Buscar produto  | F9    | Suspender venda |
| F4    | Selecionar cliente | F10 | Finalizar venda |
| F7    | Aplicar desconto | ESC  | Fechar modal    |
| F8    | Pagamento       |       |                 |

---

## 6. Segurança

- **Prepared statements** em todas as consultas com dados variáveis.
- **CSRF** em todos os formulários e requisições Fetch.
- Senhas com `password_hash()` / `password_verify()`.
- `session_regenerate_id(true)`, cookies `HttpOnly`/`SameSite`.
- Proteção contra XSS (`htmlspecialchars`), força bruta (bloqueio de login),
  mass assignment (whitelist `$fillable`), directory traversal e upload malicioso
  (validação de MIME real + nome aleatório + PHP desabilitado em `uploads/`).
- **Todos os cálculos financeiros e o estoque são recalculados no servidor.**
  O preço, subtotal, desconto e total enviados pelo navegador **nunca** são confiáveis.
- Venda finalizada dentro de **transação MySQL** (`begin`/`commit`/`rollback`).
- Pastas `config/`, `app/`, `database/`, `storage/` bloqueadas ao acesso direto.

---

## 7. Manutenção

- Logs em `storage/logs/`.
- Para redefinir a senha de um usuário: *Usuários → Editar*.
- Backup: exporte o banco pelo phpMyAdmin e guarde a pasta `uploads/`.

---

Desenvolvido em PHP puro, sem dependências externas obrigatórias.
