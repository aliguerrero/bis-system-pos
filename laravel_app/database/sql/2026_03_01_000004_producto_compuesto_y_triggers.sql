USE `app_facturacion`;

ALTER TABLE `productos`
  ADD COLUMN IF NOT EXISTS `tipo_producto` ENUM('simple','compuesto') NOT NULL DEFAULT 'simple' AFTER `categoria_id`,
  ADD COLUMN IF NOT EXISTS `modo_composicion` ENUM('stock_propio','descontar_componentes') NOT NULL DEFAULT 'stock_propio' AFTER `tipo_producto`;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `remember_token` VARCHAR(100) DEFAULT NULL AFTER `last_login`;

CREATE TABLE IF NOT EXISTS `producto_componentes` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `producto_padre_id` BIGINT(20) UNSIGNED NOT NULL,
  `producto_componente_id` BIGINT(20) UNSIGNED NOT NULL,
  `cantidad` DECIMAL(18,4) NOT NULL,
  `merma_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_producto_componente` (`producto_padre_id`,`producto_componente_id`),
  KEY `idx_pc_componente` (`producto_componente_id`),
  CONSTRAINT `fk_pc_padre` FOREIGN KEY (`producto_padre_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pc_componente` FOREIGN KEY (`producto_componente_id`) REFERENCES `productos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TRIGGER IF EXISTS `trg_productos_bi_validacion`;
DROP TRIGGER IF EXISTS `trg_productos_bu_validacion`;
DROP TRIGGER IF EXISTS `trg_producto_componentes_bi_validacion`;
DROP TRIGGER IF EXISTS `trg_producto_componentes_bu_validacion`;
DROP TRIGGER IF EXISTS `trg_stock_bi_validacion`;
DROP TRIGGER IF EXISTS `trg_stock_bu_validacion`;
DROP TRIGGER IF EXISTS `trg_ventas_bu_inmutabilidad_stock`;
DROP TRIGGER IF EXISTS `trg_ventas_bd_inmutabilidad`;
DROP TRIGGER IF EXISTS `trg_ventas_detalle_bi_inmutabilidad`;
DROP TRIGGER IF EXISTS `trg_ventas_detalle_bu_inmutabilidad`;
DROP TRIGGER IF EXISTS `trg_ventas_detalle_bd_inmutabilidad`;
DROP TRIGGER IF EXISTS `trg_ventas_au_auditoria_estado`;

DELIMITER $$

CREATE TRIGGER `trg_productos_bi_validacion`
BEFORE INSERT ON `productos`
FOR EACH ROW
BEGIN
  IF NEW.stock_min < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stock_min no puede ser negativo.';
  END IF;

  IF NEW.stock_max IS NOT NULL AND NEW.stock_max < NEW.stock_min THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stock_max debe ser mayor o igual a stock_min.';
  END IF;

  IF NEW.tipo_producto = 'simple' AND NEW.modo_composicion <> 'stock_propio' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto simple solo puede usar modo stock_propio.';
  END IF;
END$$

CREATE TRIGGER `trg_productos_bu_validacion`
BEFORE UPDATE ON `productos`
FOR EACH ROW
BEGIN
  IF NEW.stock_min < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stock_min no puede ser negativo.';
  END IF;

  IF NEW.stock_max IS NOT NULL AND NEW.stock_max < NEW.stock_min THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stock_max debe ser mayor o igual a stock_min.';
  END IF;

  IF NEW.tipo_producto = 'simple' AND NEW.modo_composicion <> 'stock_propio' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto simple solo puede usar modo stock_propio.';
  END IF;
END$$

CREATE TRIGGER `trg_producto_componentes_bi_validacion`
BEFORE INSERT ON `producto_componentes`
FOR EACH ROW
BEGIN
  DECLARE v_tipo_padre VARCHAR(20);
  DECLARE v_tipo_componente VARCHAR(20);

  IF NEW.producto_padre_id = NEW.producto_componente_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto no puede ser componente de si mismo.';
  END IF;

  IF NEW.cantidad <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad del componente debe ser mayor a cero.';
  END IF;

  IF NEW.merma_pct < 0 OR NEW.merma_pct > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'merma_pct debe estar entre 0 y 100.';
  END IF;

  SELECT tipo_producto INTO v_tipo_padre
  FROM productos
  WHERE id = NEW.producto_padre_id;

  IF v_tipo_padre IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto padre no existe.';
  END IF;

  IF v_tipo_padre <> 'compuesto' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo los productos compuestos pueden tener componentes.';
  END IF;

  SELECT tipo_producto INTO v_tipo_componente
  FROM productos
  WHERE id = NEW.producto_componente_id;

  IF v_tipo_componente IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto componente no existe.';
  END IF;

  IF v_tipo_componente = 'compuesto' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite anidar productos compuestos como componentes.';
  END IF;
END$$

CREATE TRIGGER `trg_producto_componentes_bu_validacion`
BEFORE UPDATE ON `producto_componentes`
FOR EACH ROW
BEGIN
  DECLARE v_tipo_padre VARCHAR(20);
  DECLARE v_tipo_componente VARCHAR(20);

  IF NEW.producto_padre_id = NEW.producto_componente_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto no puede ser componente de si mismo.';
  END IF;

  IF NEW.cantidad <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad del componente debe ser mayor a cero.';
  END IF;

  IF NEW.merma_pct < 0 OR NEW.merma_pct > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'merma_pct debe estar entre 0 y 100.';
  END IF;

  SELECT tipo_producto INTO v_tipo_padre
  FROM productos
  WHERE id = NEW.producto_padre_id;

  IF v_tipo_padre IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto padre no existe.';
  END IF;

  IF v_tipo_padre <> 'compuesto' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo los productos compuestos pueden tener componentes.';
  END IF;

  SELECT tipo_producto INTO v_tipo_componente
  FROM productos
  WHERE id = NEW.producto_componente_id;

  IF v_tipo_componente IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto componente no existe.';
  END IF;

  IF v_tipo_componente = 'compuesto' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite anidar productos compuestos como componentes.';
  END IF;
END$$

CREATE TRIGGER `trg_stock_bi_validacion`
BEFORE INSERT ON `stock`
FOR EACH ROW
BEGIN
  IF NEW.cantidad < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite registrar stock negativo.';
  END IF;

  IF NEW.costo_promedio < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'costo_promedio no puede ser negativo.';
  END IF;
END$$

CREATE TRIGGER `trg_stock_bu_validacion`
BEFORE UPDATE ON `stock`
FOR EACH ROW
BEGIN
  IF NEW.cantidad < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite dejar stock negativo.';
  END IF;

  IF NEW.costo_promedio < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'costo_promedio no puede ser negativo.';
  END IF;
END$$

CREATE TRIGGER `trg_ventas_bu_inmutabilidad_stock`
BEFORE UPDATE ON `ventas`
FOR EACH ROW
BEGIN
  DECLARE v_almacen_id SMALLINT UNSIGNED;
  DECLARE v_faltantes INT DEFAULT 0;

  IF OLD.estado = 'emitida' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La venta ya esta emitida. Use nota de credito/debito para corregir.';
  END IF;

  IF OLD.estado <> 'emitida' AND NEW.estado = 'emitida' THEN
    SELECT MIN(a.id) INTO v_almacen_id
    FROM almacenes a
    WHERE a.sucursal_id = NEW.sucursal_id
      AND a.activo = 1;

    IF v_almacen_id IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No existe almacen activo para la sucursal de la venta.';
    END IF;

    SELECT COUNT(*) INTO v_faltantes
    FROM (
      SELECT p.id
      FROM ventas_detalle vd
      INNER JOIN productos p ON p.id = vd.producto_id
      LEFT JOIN producto_componentes pc ON pc.producto_padre_id = p.id
      WHERE vd.venta_id = NEW.id
        AND p.tipo_producto = 'compuesto'
        AND p.modo_composicion = 'descontar_componentes'
      GROUP BY p.id
      HAVING COUNT(pc.id) = 0
    ) AS faltantes_componentes;

    IF v_faltantes > 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay productos compuestos sin componentes definidos.';
    END IF;

    SELECT COUNT(*) INTO v_faltantes
    FROM (
      SELECT req.producto_id, SUM(req.cantidad_requerida) AS cantidad_requerida
      FROM (
        SELECT vd.producto_id, vd.cantidad AS cantidad_requerida
        FROM ventas_detalle vd
        INNER JOIN productos p ON p.id = vd.producto_id
        WHERE vd.venta_id = NEW.id
          AND vd.producto_id IS NOT NULL
          AND (p.tipo_producto = 'simple' OR p.modo_composicion = 'stock_propio')

        UNION ALL

        SELECT
          pc.producto_componente_id AS producto_id,
          vd.cantidad * pc.cantidad * (1 + (pc.merma_pct / 100)) AS cantidad_requerida
        FROM ventas_detalle vd
        INNER JOIN productos p ON p.id = vd.producto_id
        INNER JOIN producto_componentes pc ON pc.producto_padre_id = p.id
        WHERE vd.venta_id = NEW.id
          AND vd.producto_id IS NOT NULL
          AND p.tipo_producto = 'compuesto'
          AND p.modo_composicion = 'descontar_componentes'
      ) req
      GROUP BY req.producto_id
    ) r
    LEFT JOIN stock s
      ON s.almacen_id = v_almacen_id
     AND s.producto_id = r.producto_id
    WHERE COALESCE(s.cantidad, 0) < r.cantidad_requerida;

    IF v_faltantes > 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuficiente para emitir la venta.';
    END IF;

    UPDATE stock s
    INNER JOIN (
      SELECT req.producto_id, SUM(req.cantidad_requerida) AS cantidad_requerida
      FROM (
        SELECT vd.producto_id, vd.cantidad AS cantidad_requerida
        FROM ventas_detalle vd
        INNER JOIN productos p ON p.id = vd.producto_id
        WHERE vd.venta_id = NEW.id
          AND vd.producto_id IS NOT NULL
          AND (p.tipo_producto = 'simple' OR p.modo_composicion = 'stock_propio')

        UNION ALL

        SELECT
          pc.producto_componente_id AS producto_id,
          vd.cantidad * pc.cantidad * (1 + (pc.merma_pct / 100)) AS cantidad_requerida
        FROM ventas_detalle vd
        INNER JOIN productos p ON p.id = vd.producto_id
        INNER JOIN producto_componentes pc ON pc.producto_padre_id = p.id
        WHERE vd.venta_id = NEW.id
          AND vd.producto_id IS NOT NULL
          AND p.tipo_producto = 'compuesto'
          AND p.modo_composicion = 'descontar_componentes'
      ) req
      GROUP BY req.producto_id
    ) r
      ON r.producto_id = s.producto_id
    SET s.cantidad = s.cantidad - r.cantidad_requerida
    WHERE s.almacen_id = v_almacen_id;

    INSERT INTO inventario_movimientos (
      almacen_id,
      producto_id,
      tipo,
      motivo,
      referencia_documento,
      cantidad,
      costo_unitario,
      total,
      usuario_id,
      created_at
    )
    SELECT
      v_almacen_id,
      r.producto_id,
      'salida',
      'Salida automatica por venta emitida',
      NEW.documento_numero,
      r.cantidad_requerida,
      0,
      0,
      NEW.usuario_id,
      NOW()
    FROM (
      SELECT req.producto_id, SUM(req.cantidad_requerida) AS cantidad_requerida
      FROM (
        SELECT vd.producto_id, vd.cantidad AS cantidad_requerida
        FROM ventas_detalle vd
        INNER JOIN productos p ON p.id = vd.producto_id
        WHERE vd.venta_id = NEW.id
          AND vd.producto_id IS NOT NULL
          AND (p.tipo_producto = 'simple' OR p.modo_composicion = 'stock_propio')

        UNION ALL

        SELECT
          pc.producto_componente_id AS producto_id,
          vd.cantidad * pc.cantidad * (1 + (pc.merma_pct / 100)) AS cantidad_requerida
        FROM ventas_detalle vd
        INNER JOIN productos p ON p.id = vd.producto_id
        INNER JOIN producto_componentes pc ON pc.producto_padre_id = p.id
        WHERE vd.venta_id = NEW.id
          AND vd.producto_id IS NOT NULL
          AND p.tipo_producto = 'compuesto'
          AND p.modo_composicion = 'descontar_componentes'
      ) req
      GROUP BY req.producto_id
    ) r;
  END IF;
END$$

CREATE TRIGGER `trg_ventas_bd_inmutabilidad`
BEFORE DELETE ON `ventas`
FOR EACH ROW
BEGIN
  IF OLD.estado = 'emitida' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite eliminar ventas emitidas.';
  END IF;
END$$

CREATE TRIGGER `trg_ventas_detalle_bi_inmutabilidad`
BEFORE INSERT ON `ventas_detalle`
FOR EACH ROW
BEGIN
  DECLARE v_estado VARCHAR(20);

  SELECT estado INTO v_estado
  FROM ventas
  WHERE id = NEW.venta_id;

  IF v_estado = 'emitida' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite modificar detalles de una venta emitida.';
  END IF;
END$$

CREATE TRIGGER `trg_ventas_detalle_bu_inmutabilidad`
BEFORE UPDATE ON `ventas_detalle`
FOR EACH ROW
BEGIN
  DECLARE v_estado VARCHAR(20);

  SELECT estado INTO v_estado
  FROM ventas
  WHERE id = NEW.venta_id;

  IF v_estado = 'emitida' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite modificar detalles de una venta emitida.';
  END IF;
END$$

CREATE TRIGGER `trg_ventas_detalle_bd_inmutabilidad`
BEFORE DELETE ON `ventas_detalle`
FOR EACH ROW
BEGIN
  DECLARE v_estado VARCHAR(20);

  SELECT estado INTO v_estado
  FROM ventas
  WHERE id = OLD.venta_id;

  IF v_estado = 'emitida' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite modificar detalles de una venta emitida.';
  END IF;
END$$

CREATE TRIGGER `trg_ventas_au_auditoria_estado`
AFTER UPDATE ON `ventas`
FOR EACH ROW
BEGIN
  IF OLD.estado <> NEW.estado THEN
    INSERT INTO audit_log (
      tabla,
      registro_id,
      accion,
      usuario_id,
      sucursal_id,
      datos_anteriores,
      datos_nuevos,
      payload_json,
      ip,
      user_agent,
      detalles,
      created_at
    ) VALUES (
      'ventas',
      NEW.id,
      'update',
      NEW.usuario_id,
      NEW.sucursal_id,
      JSON_OBJECT('estado', OLD.estado),
      JSON_OBJECT('estado', NEW.estado),
      JSON_OBJECT('documento_numero', NEW.documento_numero, 'tipo_documento', NEW.tipo_documento, 'total', NEW.total),
      NULL,
      'db-trigger',
      CONCAT('Cambio de estado: ', OLD.estado, ' -> ', NEW.estado),
      NOW()
    );
  END IF;
END$$

DELIMITER ;
