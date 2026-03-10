-- Tabla para publicaciones de facciones
CREATE TABLE IF NOT EXISTS `faction_publications` (
  `publicationID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `factionID` int(10) UNSIGNED NOT NULL,
  `characterID` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(255) CHARACTER SET utf8mb4 NOT NULL,
  `descripcion` longtext CHARACTER SET utf8mb4 NOT NULL,
  `requisitos` longtext CHARACTER SET utf8mb4,
  `remuneracion` varchar(255),
  `estado` enum('activa', 'inactiva', 'archivada') DEFAULT 'activa',
  `fechaCreacion` timestamp DEFAULT CURRENT_TIMESTAMP,
  `fechaActualizacion` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_faction` (`factionID`),
  INDEX `idx_character` (`characterID`),
  INDEX `idx_estado` (`estado`),
  FOREIGN KEY (`factionID`) REFERENCES `factions` (`factionID`) ON DELETE CASCADE,
  FOREIGN KEY (`characterID`) REFERENCES `characters` (`characterID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla para solicitudes de unión a facciones
CREATE TABLE IF NOT EXISTS `faction_join_requests` (
  `requestID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `publicationID` int(10) UNSIGNED NOT NULL,
  `factionID` int(10) UNSIGNED NOT NULL,
  `characterID` int(10) UNSIGNED NOT NULL,
  `userID` int(10) UNSIGNED NOT NULL,
  `estado` enum('pendiente', 'aceptada', 'rechazada') DEFAULT 'pendiente',
  `razonRechazo` text CHARACTER SET utf8mb4,
  `fechaSolicitud` timestamp DEFAULT CURRENT_TIMESTAMP,
  `fechaRespuesta` timestamp NULL,
  `respondidoPor` int(10) UNSIGNED,
  INDEX `idx_faction` (`factionID`),
  INDEX `idx_character` (`characterID`),
  INDEX `idx_user` (`userID`),
  INDEX `idx_publication` (`publicationID`),
  INDEX `idx_estado` (`estado`),
  FOREIGN KEY (`factionID`) REFERENCES `factions` (`factionID`) ON DELETE CASCADE,
  FOREIGN KEY (`characterID`) REFERENCES `characters` (`characterID`) ON DELETE CASCADE,
  FOREIGN KEY (`publicationID`) REFERENCES `faction_publications` (`publicationID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla para notificaciones de solicitudes (para el panel)
CREATE TABLE IF NOT EXISTS `faction_notifications` (
  `notificationID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `factionID` int(10) UNSIGNED NOT NULL,
  `requestID` int(10) UNSIGNED NOT NULL,
  `tipo` enum('nueva_solicitud', 'solicitud_respondida') DEFAULT 'nueva_solicitud',
  `leida` tinyint(1) DEFAULT 0,
  `fechaCreacion` timestamp DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_faction` (`factionID`),
  INDEX `idx_request` (`requestID`),
  INDEX `idx_leida` (`leida`),
  FOREIGN KEY (`factionID`) REFERENCES `factions` (`factionID`) ON DELETE CASCADE,
  FOREIGN KEY (`requestID`) REFERENCES `faction_join_requests` (`requestID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
