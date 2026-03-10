-- Tabla para sincronizar pagos entre web y servidor MTA
-- Esta tabla se usa para notificar al servidor cuando un jugador realiza un pago desde la web

CREATE TABLE IF NOT EXISTS `sync_payments` (
  `syncID` int(11) NOT NULL AUTO_INCREMENT,
  `characterID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `type` enum('fine','loan') NOT NULL COMMENT 'Tipo de pago: fine=multa, loan=prestamo',
  `itemID` int(11) NOT NULL COMMENT 'ID de la multa o prestamo',
  `amount` int(11) NOT NULL COMMENT 'Cantidad pagada',
  `status` enum('pending','processed','cancelled') NOT NULL DEFAULT 'pending' COMMENT 'Estado del pago',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creacion del pago',
  `processed_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha de procesamiento del pago en el servidor',
  `character_name` varchar(22) DEFAULT NULL COMMENT 'Nombre del personaje para log',
  `payment_source` varchar(50) DEFAULT 'web' COMMENT 'Fuente del pago',
  PRIMARY KEY (`syncID`),
  KEY `characterID` (`characterID`),
  KEY `userID` (`userID`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Sincronizacion de pagos web-servidor MTA';

-- Indice para buscar pagos pendientes rapidamente
CREATE INDEX IF NOT EXISTS `idx_pending_payments` ON `sync_payments` (`status`, `characterID`);
