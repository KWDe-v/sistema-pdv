-- =====================================================================
--  PDV — Ponto de Venda
--  Estrutura completa do banco de dados + dados iniciais
--
--  Importe este arquivo pelo phpMyAdmin no banco já criado.
--  NÃO contém CREATE DATABASE (crie o banco pelo painel da hospedagem).
--
--  Usuário administrador inicial:
--    E-mail: admin@pdv.local
--    Senha:  admin123   (ALTERE APÓS O PRIMEIRO ACESSO)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ---------------------------------------------------------------------
--  Usuários
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(120) NOT NULL,
  `email`          VARCHAR(150) NOT NULL,
  `password`       VARCHAR(255) NOT NULL,
  `role`           ENUM('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
  `active`         TINYINT(1) NOT NULL DEFAULT 1,
  `avatar`         VARCHAR(255) DEFAULT NULL,
  `login_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until`   DATETIME DEFAULT NULL,
  `reset_token`    VARCHAR(64) DEFAULT NULL,
  `reset_expires`  DATETIME DEFAULT NULL,
  `last_login_at`  DATETIME DEFAULT NULL,
  `last_login_ip`  VARCHAR(45) DEFAULT NULL,
  `last_login_ua`  VARCHAR(255) DEFAULT NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`     DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Configurações da empresa / sistema (chave-valor)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `skey`       VARCHAR(100) NOT NULL,
  `svalue`     TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Categorias
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_categories_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Marcas
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `brands`;
CREATE TABLE `brands` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Fornecedores
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `document`   VARCHAR(20) DEFAULT NULL,
  `email`      VARCHAR(150) DEFAULT NULL,
  `phone`      VARCHAR(20) DEFAULT NULL,
  `contact`    VARCHAR(120) DEFAULT NULL,
  `address`    VARCHAR(180) DEFAULT NULL,
  `city`       VARCHAR(100) DEFAULT NULL,
  `state`      CHAR(2) DEFAULT NULL,
  `notes`      TEXT DEFAULT NULL,
  `active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Produtos
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(150) NOT NULL,
  `description`    TEXT DEFAULT NULL,
  `code`           VARCHAR(50) DEFAULT NULL,
  `sku`            VARCHAR(50) DEFAULT NULL,
  `barcode`        VARCHAR(50) DEFAULT NULL,
  `category_id`    INT UNSIGNED DEFAULT NULL,
  `brand_id`       INT UNSIGNED DEFAULT NULL,
  `supplier_id`    INT UNSIGNED DEFAULT NULL,
  `unit`           VARCHAR(10) NOT NULL DEFAULT 'UN',
  `cost_price`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `price`          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock`          DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `stock_min`      DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `stock_max`      DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `location`       VARCHAR(60) DEFAULT NULL,
  `image`          VARCHAR(255) DEFAULT NULL,
  `favorite`       TINYINT(1) NOT NULL DEFAULT 0,
  `allow_discount` TINYINT(1) NOT NULL DEFAULT 1,
  `control_stock`  TINYINT(1) NOT NULL DEFAULT 1,
  `active`         TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`     DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_barcode` (`barcode`),
  KEY `idx_products_name` (`name`),
  KEY `idx_products_code` (`code`),
  KEY `idx_products_sku` (`sku`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_active` (`active`),
  KEY `idx_products_favorite` (`favorite`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_products_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Clientes
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(150) NOT NULL,
  `document`      VARCHAR(20) DEFAULT NULL,
  `email`         VARCHAR(150) DEFAULT NULL,
  `phone`         VARCHAR(20) DEFAULT NULL,
  `birthdate`     DATE DEFAULT NULL,
  `zipcode`       VARCHAR(9) DEFAULT NULL,
  `address`       VARCHAR(180) DEFAULT NULL,
  `number`        VARCHAR(15) DEFAULT NULL,
  `complement`    VARCHAR(80) DEFAULT NULL,
  `district`      VARCHAR(100) DEFAULT NULL,
  `city`          VARCHAR(100) DEFAULT NULL,
  `state`         CHAR(2) DEFAULT NULL,
  `notes`         TEXT DEFAULT NULL,
  `credit_limit`  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `active`        TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`    DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_customers_name` (`name`),
  KEY `idx_customers_document` (`document`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Formas de pagamento
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `payment_methods`;
CREATE TABLE `payment_methods` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(60) NOT NULL,
  `code`       VARCHAR(30) NOT NULL,
  `change_allowed` TINYINT(1) NOT NULL DEFAULT 0,
  `active`     TINYINT(1) NOT NULL DEFAULT 1,
  `sort`       INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Sessões de caixa
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `cash_sessions`;
CREATE TABLE `cash_sessions` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED NOT NULL,
  `opening_amount`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `expected_amount`  DECIMAL(12,2) DEFAULT NULL,
  `closing_amount`   DECIMAL(12,2) DEFAULT NULL,
  `difference`       DECIMAL(12,2) DEFAULT NULL,
  `status`           ENUM('open','closed') NOT NULL DEFAULT 'open',
  `opened_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at`        DATETIME DEFAULT NULL,
  `notes`            TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cash_user` (`user_id`),
  KEY `idx_cash_status` (`status`),
  CONSTRAINT `fk_cash_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Movimentações de caixa (sangria, suprimento, etc.)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `cash_movements`;
CREATE TABLE `cash_movements` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cash_session_id`  INT UNSIGNED NOT NULL,
  `user_id`          INT UNSIGNED NOT NULL,
  `type`             ENUM('opening','sale','sangria','suprimento','reforco','retirada','adjust') NOT NULL,
  `amount`           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `direction`        ENUM('in','out') NOT NULL DEFAULT 'in',
  `description`      VARCHAR(200) DEFAULT NULL,
  `sale_id`          INT UNSIGNED DEFAULT NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cm_session` (`cash_session_id`),
  KEY `idx_cm_type` (`type`),
  CONSTRAINT `fk_cm_session` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Vendas
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `sales`;
CREATE TABLE `sales` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cash_session_id`  INT UNSIGNED DEFAULT NULL,
  `user_id`          INT UNSIGNED NOT NULL,
  `customer_id`      INT UNSIGNED DEFAULT NULL,
  `subtotal`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `addition`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cost_total`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `profit`           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid`             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `change_amount`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status`           ENUM('completed','suspended','cancelled') NOT NULL DEFAULT 'completed',
  `note`             VARCHAR(255) DEFAULT NULL,
  `payload`          TEXT DEFAULT NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cancelled_at`     DATETIME DEFAULT NULL,
  `cancelled_by`     INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sales_user` (`user_id`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_status` (`status`),
  KEY `idx_sales_created` (`created_at`),
  KEY `idx_sales_session` (`cash_session_id`),
  CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Itens da venda
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `sale_items`;
CREATE TABLE `sale_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id`     INT UNSIGNED NOT NULL,
  `product_id`  INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(150) NOT NULL,
  `quantity`    DECIMAL(12,3) NOT NULL DEFAULT 1.000,
  `unit_price`  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cost_price`  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `note`        VARCHAR(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_items_sale` (`sale_id`),
  KEY `idx_items_product` (`product_id`),
  CONSTRAINT `fk_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Pagamentos da venda
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `sale_payments`;
CREATE TABLE `sale_payments` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id`           INT UNSIGNED NOT NULL,
  `payment_method_id` INT UNSIGNED NOT NULL,
  `amount`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_sale` (`sale_id`),
  KEY `idx_pay_method` (`payment_method_id`),
  CONSTRAINT `fk_pay_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_method` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Movimentações de estoque
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE `stock_movements` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`      INT UNSIGNED NOT NULL,
  `type`            ENUM('entrada','saida','venda','cancelamento','devolucao','perda','avaria','uso_interno','inventario','ajuste') NOT NULL,
  `quantity_before` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `quantity`        DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `quantity_after`  DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `reason`          VARCHAR(200) DEFAULT NULL,
  `user_id`         INT UNSIGNED DEFAULT NULL,
  `reference_type`  VARCHAR(30) DEFAULT NULL,
  `reference_id`    INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sm_product` (`product_id`),
  KEY `idx_sm_type` (`type`),
  KEY `idx_sm_created` (`created_at`),
  CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Movimentações financeiras (contas a pagar / receber)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `financial_movements`;
CREATE TABLE `financial_movements` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`        ENUM('receita','despesa') NOT NULL,
  `description` VARCHAR(200) NOT NULL,
  `category`    VARCHAR(80) DEFAULT NULL,
  `amount`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `due_date`    DATE DEFAULT NULL,
  `paid_at`     DATETIME DEFAULT NULL,
  `status`      ENUM('open','paid','cancelled') NOT NULL DEFAULT 'open',
  `sale_id`     INT UNSIGNED DEFAULT NULL,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fin_type` (`type`),
  KEY `idx_fin_status` (`status`),
  KEY `idx_fin_due` (`due_date`),
  CONSTRAINT `fk_fin_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Auditoria
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(80) NOT NULL,
  `entity`     VARCHAR(60) DEFAULT NULL,
  `entity_id`  INT UNSIGNED DEFAULT NULL,
  `details`    TEXT DEFAULT NULL,
  `ip`         VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Tentativas de login (força bruta por e-mail / IP)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`      VARCHAR(150) DEFAULT NULL,
  `ip`         VARCHAR(45) DEFAULT NULL,
  `success`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_la_email` (`email`),
  KEY `idx_la_ip` (`ip`),
  KEY `idx_la_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  DADOS INICIAIS
-- =====================================================================

-- Usuários (senha padrão: admin123 / gerente123 / caixa123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `active`) VALUES
('Administrador', 'admin@pdv.local',   '$2y$10$5k6q3dfxaw.lqn.uR75VleiYB8KQlwacuy8VwvyLQ3xt0yuOZrzYu', 'admin',   1),
('Gerente',       'gerente@pdv.local', '$2y$10$5k6q3dfxaw.lqn.uR75VleiYB8KQlwacuy8VwvyLQ3xt0yuOZrzYu', 'manager', 1),
('Caixa',         'caixa@pdv.local',   '$2y$10$5k6q3dfxaw.lqn.uR75VleiYB8KQlwacuy8VwvyLQ3xt0yuOZrzYu', 'cashier', 1);

-- Configurações da empresa
INSERT INTO `settings` (`skey`, `svalue`) VALUES
('company_name', 'Minha Empresa LTDA'),
('company_document', '00.000.000/0001-00'),
('company_phone', '(00) 0000-0000'),
('company_address', 'Rua Exemplo, 123 - Centro'),
('company_city', 'Cidade'),
('company_state', 'SP'),
('receipt_message', 'Obrigado pela preferência! Volte sempre.'),
('max_discount_percent', '20');

-- Formas de pagamento
INSERT INTO `payment_methods` (`name`, `code`, `change_allowed`, `active`, `sort`) VALUES
('Dinheiro', 'cash', 1, 1, 1),
('Cartão de Débito', 'debit', 0, 1, 2),
('Cartão de Crédito', 'credit', 0, 1, 3),
('PIX', 'pix', 0, 1, 4),
('Fiado / A prazo', 'credit_account', 0, 1, 5);

-- Categorias de exemplo
INSERT INTO `categories` (`name`) VALUES
('Bebidas'),
('Alimentos'),
('Limpeza'),
('Higiene'),
('Diversos');

-- Marcas de exemplo
INSERT INTO `brands` (`name`) VALUES
('Genérico'),
('Marca A'),
('Marca B');

-- Fornecedor de exemplo
INSERT INTO `suppliers` (`name`, `document`, `phone`, `city`, `state`) VALUES
('Fornecedor Exemplo', '11.222.333/0001-44', '(11) 4000-0000', 'São Paulo', 'SP');

-- Cliente padrão
INSERT INTO `customers` (`name`, `document`) VALUES
('Consumidor Final', NULL);

-- Produtos de exemplo
INSERT INTO `products`
  (`name`, `code`, `sku`, `barcode`, `category_id`, `brand_id`, `supplier_id`, `unit`, `cost_price`, `price`, `stock`, `stock_min`, `favorite`) VALUES
('Refrigerante Cola 2L',      'P001', 'SKU-001', '7891000000015', 1, 2, 1, 'UN', 4.50,  8.90,  48.000, 10.000, 1),
('Água Mineral 500ml',        'P002', 'SKU-002', '7891000000022', 1, 1, 1, 'UN', 0.80,  2.50,  120.000, 20.000, 1),
('Arroz 5kg',                 'P003', 'SKU-003', '7891000000039', 2, 2, 1, 'UN', 18.00, 27.90, 30.000, 5.000, 1),
('Feijão 1kg',                'P004', 'SKU-004', '7891000000046', 2, 2, 1, 'UN', 5.20,  8.49,  40.000, 8.000, 1),
('Detergente Neutro',         'P005', 'SKU-005', '7891000000053', 3, 3, 1, 'UN', 1.10,  2.99,  60.000, 12.000, 0),
('Sabonete 90g',              'P006', 'SKU-006', '7891000000060', 4, 3, 1, 'UN', 0.90,  2.19,  80.000, 15.000, 0),
('Café Torrado 500g',         'P007', 'SKU-007', '7891000000077', 2, 2, 1, 'UN', 9.00,  15.90, 25.000, 6.000, 1),
('Biscoito Recheado',         'P008', 'SKU-008', '7891000000084', 2, 3, 1, 'UN', 1.80,  3.99,  5.000,  10.000, 0),
('Óleo de Soja 900ml',        'P009', 'SKU-009', '7891000000091', 2, 1, 1, 'UN', 4.20,  7.49,  0.000,  8.000, 0),
('Leite Integral 1L',         'P010', 'SKU-010', '7891000000107', 1, 2, 1, 'UN', 3.10,  5.29,  36.000, 12.000, 1);

-- Estoque inicial registrado nas movimentações
INSERT INTO `stock_movements` (`product_id`, `type`, `quantity_before`, `quantity`, `quantity_after`, `reason`, `user_id`)
SELECT `id`, 'inventario', 0, `stock`, `stock`, 'Estoque inicial', 1 FROM `products` WHERE `stock` > 0;

SET FOREIGN_KEY_CHECKS = 1;
