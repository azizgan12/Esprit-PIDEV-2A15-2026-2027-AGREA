CREATE TABLE IF NOT EXISTS commerce_products (
    product_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    seller_id INT NOT NULL,
    name VARCHAR(160) NOT NULL,
    category VARCHAR(20) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    unit VARCHAR(40) NOT NULL DEFAULT 'kg',
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id),
    KEY idx_commerce_products_seller (seller_id, is_active),
    KEY idx_commerce_products_catalog (is_active, category, product_id),
    CONSTRAINT fk_commerce_products_seller
        FOREIGN KEY (seller_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commerce_orders (
    order_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    seller_id INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    payment_method VARCHAR(20) NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
    total DECIMAL(12,2) NOT NULL,
    delivery_address VARCHAR(500) NOT NULL,
    delivery_lat DECIMAL(10,7) NULL,
    delivery_lng DECIMAL(10,7) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    KEY idx_commerce_orders_customer (customer_id, created_at),
    KEY idx_commerce_orders_seller (seller_id, status, created_at),
    CONSTRAINT fk_commerce_orders_customer
        FOREIGN KEY (customer_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_commerce_orders_seller
        FOREIGN KEY (seller_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commerce_order_items (
    order_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    unit VARCHAR(40) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (order_item_id),
    KEY idx_commerce_order_items_order (order_id),
    KEY idx_commerce_order_items_product (product_id),
    CONSTRAINT fk_commerce_order_items_order
        FOREIGN KEY (order_id) REFERENCES commerce_orders (order_id) ON DELETE CASCADE,
    CONSTRAINT fk_commerce_order_items_product
        FOREIGN KEY (product_id) REFERENCES commerce_products (product_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
