USE `app_facturacion`;

ALTER TABLE `metodos_pago`
  ADD COLUMN IF NOT EXISTS `icono_path` VARCHAR(255) NULL AFTER `moneda`;

UPDATE `metodos_pago`
SET `icono_path` = 'assets/images/payment-methods/default.svg'
WHERE `icono_path` IS NULL OR TRIM(`icono_path`) = '';
