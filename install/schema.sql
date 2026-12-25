-- Схема БД «Ёлочный дворик» (SPEC.md раздел 7)
-- Применяется установщиком целиком.
-- Имена таблиц несут префикс модуля-владельца: catalog_, sales_, customers_, content_, crm_, main_.
-- Порядок создания учитывает зависимости FK: сначала таблицы без внешних ссылок на ещё не созданные.

CREATE TABLE catalog_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    meta_title VARCHAR(255) NULL,
    meta_description VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_slug (slug),
    KEY idx_parent (parent_id),
    CONSTRAINT fk_catalog_cat_parent FOREIGN KEY (parent_id) REFERENCES catalog_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 0,
    description_short TEXT NULL,
    description_full MEDIUMTEXT NULL,
    meta_title VARCHAR(255) NULL,
    meta_description VARCHAR(500) NULL,
    show_on_tree TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_slug (slug),
    KEY idx_category (category_id),
    KEY idx_price (price),
    FULLTEXT KEY ftx_search (name, description_short),
    CONSTRAINT fk_catalog_prod_cat FOREIGN KEY (category_id) REFERENCES catalog_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    path VARCHAR(500) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    KEY idx_product (product_id),
    CONSTRAINT fk_catalog_img_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_properties_dict (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prop_key VARCHAR(100) NOT NULL,
    prop_type ENUM('string','number','checkbox') NOT NULL DEFAULT 'string',
    options_json TEXT NULL,
    UNIQUE KEY uq_key (prop_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_product_properties (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    prop_key VARCHAR(100) NOT NULL,
    prop_value VARCHAR(255) NOT NULL,
    KEY idx_product (product_id),
    KEY idx_key_value (prop_key, prop_value),
    CONSTRAINT fk_catalog_prop_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_product_tags (
    product_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, tag_id),
    CONSTRAINT fk_catalog_pt_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE CASCADE,
    CONSTRAINT fk_catalog_pt_tag FOREIGN KEY (tag_id) REFERENCES catalog_tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalog_home_sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('banner','products','text') NOT NULL,
    settings_json JSON NULL,
    sort INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_pages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    content_html MEDIUMTEXT NULL,
    meta_title VARCHAR(255) NULL,
    meta_description VARCHAR(500) NULL,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    sort INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Статьи журнала (решение 25): отдельная система как каталог — дерево категорий,
-- теги, черновики/публикации, ЧПУ и FULLTEXT. content_pages остаются статичными
-- страницами (политика, доставка), статьи живут здесь и не смешиваются со страницами.
CREATE TABLE content_article_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    meta_title VARCHAR(255) NULL,
    meta_description VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_slug (slug),
    KEY idx_parent (parent_id),
    CONSTRAINT fk_art_cat_parent FOREIGN KEY (parent_id) REFERENCES content_article_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_articles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    excerpt VARCHAR(500) NULL,
    content_html MEDIUMTEXT NULL,
    cover_path VARCHAR(500) NULL,
    meta_title VARCHAR(255) NULL,
    meta_description VARCHAR(500) NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_slug (slug),
    KEY idx_category (category_id),
    KEY idx_status_pub (status, published_at),
    FULLTEXT KEY ftx_search (title, excerpt, content_html),
    -- удаление категории не сносит статьи: они остаются без категории
    CONSTRAINT fk_art_prod_cat FOREIGN KEY (category_id) REFERENCES content_article_categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_article_tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_article_tag_link (
    article_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (article_id, tag_id),
    KEY idx_tag (tag_id),
    CONSTRAINT fk_tag_art FOREIGN KEY (article_id) REFERENCES content_articles (id) ON DELETE CASCADE,
    CONSTRAINT fk_tag_link FOREIGN KEY (tag_id) REFERENCES content_article_tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE main_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'admin',
    auth_version INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(255) NULL,
    phone VARCHAR(50) NULL,
    reset_token VARCHAR(64) NULL, -- SHA-256 хеш токена сброса, сам токен не хранится
    reset_expires DATETIME NULL,
    auth_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales_cart_items (
    customer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    PRIMARY KEY (customer_id, product_id),
    CONSTRAINT fk_sales_uc_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE,
    CONSTRAINT fk_sales_uc_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL,
    address VARCHAR(500) NOT NULL,
    delivery_method VARCHAR(100) NOT NULL DEFAULT 'courier',
    delivery_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    comment TEXT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('new','collecting','shipped','delivered','cancelled') NOT NULL DEFAULT 'new',
    pos INT NOT NULL DEFAULT 0, -- ручной порядок в колонке канбана (перетаскивание менеджера)
    checkout_token VARCHAR(64) NULL, -- idempotency-ключ формы оформления
    UNIQUE KEY uq_number (number),
    UNIQUE KEY uq_checkout_token (checkout_token),
    KEY idx_status (status),
    KEY idx_customer (customer_id),
    CONSTRAINT fk_sales_ord_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Журнал согласий на обработку ПДн (решение 23) — после sales_orders: там FK на заказ
CREATE TABLE customers_consents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NULL,
    order_id INT UNSIGNED NULL,
    kind VARCHAR(20) NOT NULL DEFAULT 'checkout',
    ip VARCHAR(45) NOT NULL DEFAULT '',
    user_agent VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_cust (customer_id),
    KEY idx_order (order_id),
    CONSTRAINT fk_cust_cons_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE SET NULL,
    CONSTRAINT fk_cust_cons_ord FOREIGN KEY (order_id) REFERENCES sales_orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales_order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    name_snapshot VARCHAR(255) NOT NULL,
    price_snapshot DECIMAL(10,2) NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    KEY idx_order (order_id),
    CONSTRAINT fk_sales_oi_ord FOREIGN KEY (order_id) REFERENCES sales_orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_sales_oi_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE main_settings (
    `key` VARCHAR(100) PRIMARY KEY,
    `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_media (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    path VARCHAR(500) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Модуль Crm (решение 28): клиент «360°» — адреса, заметки, теги, задачи.
-- Сегменты и метрики (LTV, средний чек) вычисляются из sales_orders и в БД не хранятся.

CREATE TABLE crm_addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    recipient VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(50) NOT NULL DEFAULT '',
    city VARCHAR(255) NOT NULL DEFAULT '',
    street VARCHAR(500) NOT NULL DEFAULT '',
    postal_code VARCHAR(20) NOT NULL DEFAULT '',
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_crm_addr_cust (customer_id),
    CONSTRAINT fk_crm_addr_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crm_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL DEFAULT 0,
    text TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_crm_notes_cust (customer_id),
    CONSTRAINT fk_crm_notes_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crm_tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crm_tag_link (
    customer_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (customer_id, tag_id),
    KEY idx_crm_tl_tag (tag_id),
    CONSTRAINT fk_crm_tl_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE,
    CONSTRAINT fk_crm_tl_tag FOREIGN KEY (tag_id) REFERENCES crm_tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crm_tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NULL,
    order_id INT UNSIGNED NULL,
    text TEXT NOT NULL,
    due_at DATETIME NULL,
    done_at DATETIME NULL,
    created_by INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_crm_tasks_cust (customer_id),
    KEY idx_crm_tasks_ord (order_id),
    KEY idx_crm_tasks_state (done_at, due_at),
    CONSTRAINT fk_crm_tasks_cust FOREIGN KEY (customer_id) REFERENCES customers_accounts (id) ON DELETE CASCADE,
    CONSTRAINT fk_crm_tasks_ord FOREIGN KEY (order_id) REFERENCES sales_orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Гостевые корзины (решение 28, crm.md п.3.5): домен Sales, список «брошенных» показывает CRM
CREATE TABLE sales_guest_carts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(32) NOT NULL,
    email VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    converted_order_id INT UNSIGNED NULL,
    UNIQUE KEY uq_sales_gc_token (token),
    KEY idx_sales_gc_state (converted_order_id, updated_at),
    CONSTRAINT fk_sales_gc_ord FOREIGN KEY (converted_order_id) REFERENCES sales_orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales_guest_cart_items (
    cart_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    PRIMARY KEY (cart_id, product_id),
    CONSTRAINT fk_sales_gci_cart FOREIGN KEY (cart_id) REFERENCES sales_guest_carts (id) ON DELETE CASCADE,
    CONSTRAINT fk_sales_gci_prod FOREIGN KEY (product_id) REFERENCES catalog_products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;