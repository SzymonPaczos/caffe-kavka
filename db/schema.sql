-- Schemat bazy Caffè Kavka (MariaDB 11.4, InnoDB, utf8mb4).
-- Ceny zawsze w groszach (INT), żeby nie było błędów zaokrągleń liczb zmiennoprzecinkowych.
SET NAMES utf8mb4;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('klient', 'sprzedawca', 'admin') NOT NULL DEFAULT 'klient',
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    -- Telefon i adres mogą być puste do pierwszego zamówienia.
    phone VARCHAR(20) NOT NULL DEFAULT '',
    street VARCHAR(120) NOT NULL DEFAULT '',
    postal_code VARCHAR(6) NOT NULL DEFAULT '',
    city VARCHAR(80) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    -- W bazie tylko skrót SHA-256 tokenu aktywacyjnego, sam token jest wyłącznie w mailu.
    activation_token_hash CHAR(64) NULL,
    activation_expires_at DATETIME NULL,
    failed_logins INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_activation (activation_token_hash),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    type ENUM('kawa', 'akcesoria') NOT NULL,
    description TEXT NOT NULL,
    origin VARCHAR(120) NOT NULL DEFAULT '',
    price_gr INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    -- Losowa nazwa pliku w public/uploads/ albo NULL (wtedy rysunek kawki).
    image VARCHAR(64) NULL,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_products_catalog (is_visible, type),
    KEY idx_products_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('przyjęte', 'w realizacji', 'wysłane', 'zrealizowane', 'anulowane') NOT NULL DEFAULT 'przyjęte',
    total_gr INT UNSIGNED NOT NULL,
    -- Kopia adresu z chwili zamówienia: późniejsza zmiana profilu nie zmienia starych zamówień.
    ship_name VARCHAR(130) NOT NULL,
    ship_street VARCHAR(120) NOT NULL,
    ship_postal_code VARCHAR(6) NOT NULL,
    ship_city VARCHAR(80) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_orders_user (user_id, created_at),
    KEY idx_orders_status (status, created_at),
    -- RESTRICT: użytkownika z zamówieniami nie da się usunąć (aplikacja go wtedy dezaktywuje).
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    -- Kopia nazwy i ceny z chwili zakupu: zmiana cennika nie zmienia historii.
    product_name VARCHAR(120) NOT NULL,
    unit_price_gr INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (order_id, product_id),
    KEY idx_items_product (product_id),
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    -- RESTRICT: produktu, który jest w zamówieniach, nie da się usunąć (można go ukryć).
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
