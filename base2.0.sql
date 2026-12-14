-- --------------------------------------------------------
-- Host:                         192.168.200.6
-- Versión del servidor:        8.0.42-0ubuntu0.20.04.1 - (Ubuntu)
-- SO del servidor:              Linux
-- HeidiSQL Versión:            12.23.1.0
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para ITSON_07_2026
DROP DATABASE IF EXISTS `ITSON_07_2026`;
CREATE DATABASE IF NOT EXISTS `ITSON_07_2026` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `ITSON_07_2026`;

-- Volcando estructura para tabla ITSON_07_2026.tb_errores
DROP TABLE IF EXISTS `tb_errores`;
CREATE TABLE IF NOT EXISTS `tb_errores` (
  `id_error` int(4) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `id_usuario` int(4) unsigned zerofill DEFAULT NULL,
  `folio_escaneado` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT NULL,
  `cartera_escaneada` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT NULL,
  `tipo_error` text CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci,
  `hora_error` time DEFAULT NULL,
  `fecha_error` date DEFAULT NULL,
  `desbloqueo` text CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci,
  PRIMARY KEY (`id_error`),
  KEY `FK__tb_usuarios` (`id_usuario`),
  KEY `FK_tb_errores_tb_tickets` (`folio_escaneado`),
  CONSTRAINT `FK__tb_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=445 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla ITSON_07_2026.tb_repos
DROP TABLE IF EXISTS `tb_repos`;
CREATE TABLE IF NOT EXISTS `tb_repos` (
  `id_repo` int(4) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `cartera_solicitada` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `folio_disparador` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `fecha_solicitud` date NOT NULL,
  `hora_solicitud` time NOT NULL,
  `id_usuario` int(4) unsigned zerofill NOT NULL DEFAULT '0000',
  `status` enum('EMAIL','ESPERA') CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT 'ESPERA',
  PRIMARY KEY (`id_repo`),
  KEY `FK_tb_repos_tb_usuarios` (`id_usuario`),
  KEY `FK_tb_repos_tb_tickets` (`folio_disparador`),
  CONSTRAINT `FK_tb_repos_tb_tickets` FOREIGN KEY (`folio_disparador`) REFERENCES `tb_tickets_dic_24` (`folios`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `FK_tb_repos_tb_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla ITSON_07_2026.tb_salto_popup
DROP TABLE IF EXISTS `tb_salto_popup`;
CREATE TABLE IF NOT EXISTS `tb_salto_popup` (
  `id` int NOT NULL AUTO_INCREMENT,
  `wallet` char(50) DEFAULT NULL,
  `folio` char(50) DEFAULT NULL,
  `motivo` char(50) DEFAULT NULL,
  `fecha` timestamp NULL DEFAULT NULL,
  `id_usuario` int(4) unsigned zerofill DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1785262203 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla ITSON_07_2026.tb_tickets
DROP TABLE IF EXISTS `tb_tickets`;
CREATE TABLE IF NOT EXISTS `tb_tickets` (
  `folios` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL DEFAULT '',
  `boleto` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL DEFAULT '',
  `cantidad` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL DEFAULT '',
  `cartera` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL DEFAULT '',
  `control` int NOT NULL DEFAULT '0',
  `se_escaneo` enum('SI','NO','REPO') CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT 'NO',
  `id_usuario` int(4) unsigned zerofill DEFAULT '0000',
  `fecha_escaneado` date DEFAULT '0000-00-00',
  `hora_escaneado` time DEFAULT '00:00:00',
  PRIMARY KEY (`folios`),
  UNIQUE KEY `control` (`control`),
  KEY `idx_tb_tickets_cartera_control` (`cartera`,`control`),
  KEY `idx_tb_tickets_cartera_estado_control` (`cartera`,`se_escaneo`,`control`),
  KEY `idx_tb_tickets_cartera_boleto` (`cartera`,`boleto`),
  KEY `FK_tb_tickets_tb_usuarios` (`id_usuario`) USING BTREE,
  CONSTRAINT `FK_tb_tickets_tb_usuarios_copy` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla ITSON_07_2026.tb_usuarios
DROP TABLE IF EXISTS `tb_usuarios`;
CREATE TABLE IF NOT EXISTS `tb_usuarios` (
  `id_usuario` int(4) unsigned zerofill NOT NULL,
  `user` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT NULL,
  `pass` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT NULL,
  `role` enum('Escaneo','Admin','supervisor','no_scan') CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT 'Escaneo',
  PRIMARY KEY (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

-- Cuenta reservada para registros sin operador. No tiene contraseña ni permite iniciar sesión.
INSERT INTO `tb_usuarios` (`id_usuario`, `user`, `pass`, `role`)
VALUES (0, 'no_scan', NULL, 'no_scan');

-- La exportación de datos fue deseleccionada.

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
