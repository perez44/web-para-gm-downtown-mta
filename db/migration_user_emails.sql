-- Tabla para almacenar correos de usuarios
CREATE TABLE IF NOT EXISTS `user_emails` (
  `emailID` int(11) NOT NULL AUTO_INCREMENT,
  `userID` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `isPrimary` tinyint(1) NOT NULL DEFAULT 1,
  `isVerified` tinyint(1) NOT NULL DEFAULT 0,
  `verificationCode` varchar(50) DEFAULT NULL,
  `createdAt` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`emailID`),
  UNIQUE KEY `email` (`email`),
  KEY `userID` (`userID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla para almacenar códigos de verificación y recuperación
CREATE TABLE IF NOT EXISTS `verification_codes` (
  `codeID` int(11) NOT NULL AUTO_INCREMENT,
  `userID` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `codeType` enum('email_change', 'password_change', 'account_recovery') NOT NULL,
  `email` varchar(100) NOT NULL,
  `expiresAt` datetime NOT NULL,
  `isUsed` tinyint(1) NOT NULL DEFAULT 0,
  `createdAt` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codeID`),
  UNIQUE KEY `code` (`code`),
  KEY `userID` (`userID`),
  KEY `expiresAt` (`expiresAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
