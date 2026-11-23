-- MySQL 8.4: схема для варианта 3 «Магазин»
CREATE DATABASE IF NOT EXISTS php_course
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE php_course;

CREATE TABLE IF NOT EXISTS products (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku        VARCHAR(20)  NOT NULL UNIQUE,
    name       VARCHAR(180) NOT NULL,
    price      DECIMAL(10,2) NOT NULL,
    stock      INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_products_price CHECK (price > 0)
) ENGINE=InnoDB;
-- Демо-данные: выполните database/seed.sql (один раз)
