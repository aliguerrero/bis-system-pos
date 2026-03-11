CREATE TABLE IF NOT EXISTS producto_proveedores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    producto_id BIGINT UNSIGNED NOT NULL,
    proveedor_id BIGINT UNSIGNED NOT NULL,
    codigo_proveedor VARCHAR(80) NULL,
    costo_referencia DECIMAL(18, 6) NOT NULL DEFAULT 0.000000,
    moneda VARCHAR(10) NOT NULL DEFAULT 'USD',
    plazo_entrega_dias INT UNSIGNED NULL,
    es_principal TINYINT(1) NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_producto_proveedor (producto_id, proveedor_id),
    KEY idx_producto_principal (producto_id, es_principal),
    KEY idx_producto_proveedor_proveedor (proveedor_id),
    CONSTRAINT fk_producto_proveedor_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_producto_proveedor_proveedor
        FOREIGN KEY (proveedor_id) REFERENCES proveedores (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

