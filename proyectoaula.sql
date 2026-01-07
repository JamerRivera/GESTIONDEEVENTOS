-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         8.0.41 - MySQL Community Server - GPL
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.10.0.7000
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para proyectoaula
DROP DATABASE IF EXISTS `proyectoaula`;
CREATE DATABASE IF NOT EXISTS `proyectoaula` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `proyectoaula`;

-- Volcando estructura para tabla proyectoaula.eventos
DROP TABLE IF EXISTS `eventos`;
CREATE TABLE IF NOT EXISTS `eventos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `descripcion` varchar(1000) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ubicacion` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fecha_evento` date DEFAULT NULL,
  `codigo_asistencia` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `asistencia_habilitada` tinyint(1) NOT NULL DEFAULT '0',
  `creado_por` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `creado_por` (`creado_por`),
  CONSTRAINT `creado_por` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Volcando datos para la tabla proyectoaula.eventos: ~2 rows (aproximadamente)
DELETE FROM `eventos`;
INSERT INTO `eventos` (`id`, `nombre`, `descripcion`, `ubicacion`, `fecha_evento`, `codigo_asistencia`, `asistencia_habilitada`, `creado_por`) VALUES
	(2, 'ENTREGA DEL PROYECTO', 'en este evento se realizara LA ENTREGA DEL AVANCE DEL PROYECTO', 'TECNAR', '2025-10-22', NULL, 0, 6),
	(5, 'ENTREGA PROYECTO', 'jamer', 'MI CASA', '2025-10-29', NULL, 0, 6);

-- Volcando estructura para tabla proyectoaula.evento_estudiante
DROP TABLE IF EXISTS `evento_estudiante`;
CREATE TABLE IF NOT EXISTS `evento_estudiante` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `id_evento` int DEFAULT NULL,
  `asistencia` tinyint(1) NOT NULL DEFAULT '0',
  `marcado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_evento_usuario` (`id_evento`,`id_usuario`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_evento` (`id_evento`),
  CONSTRAINT `fk_evento_estudiante_evento` FOREIGN KEY (`id_evento`) REFERENCES `eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evento_estudiante_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Volcando datos para la tabla proyectoaula.evento_estudiante: ~5 rows (aproximadamente)
DELETE FROM `evento_estudiante`;
INSERT INTO `evento_estudiante` (`id`, `id_usuario`, `id_evento`, `asistencia`, `marcado_en`) VALUES
	(1, 7, 2, 0, NULL),
	(2, 6, 2, 0, NULL),
	(3, 3, 2, 0, NULL),
	(4, 6, 5, 0, NULL),
	(5, 3, 5, 0, NULL);

-- Volcando estructura para tabla proyectoaula.permisos
DROP TABLE IF EXISTS `permisos`;
CREATE TABLE IF NOT EXISTS `permisos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `permiso` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permiso` (`permiso`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Volcando datos para la tabla proyectoaula.permisos: ~3 rows (aproximadamente)
DELETE FROM `permisos`;
INSERT INTO `permisos` (`id`, `permiso`) VALUES
	(1, 'admin'),
	(3, 'profesor'),
	(2, 'usuario');

-- Volcando estructura para tabla proyectoaula.usuarios
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `correo` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `contrasena` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `permiso_id` int NOT NULL DEFAULT '2',
  `reset_forzado` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_correo` (`correo`),
  KEY `FK_usuarios_permisos` (`permiso_id`),
  CONSTRAINT `Permisos` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Volcando datos para la tabla proyectoaula.usuarios: ~5 rows (aproximadamente)
DELETE FROM `usuarios`;
INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `contrasena`, `permiso_id`, `reset_forzado`) VALUES
  (1, 'isaac sierra herrera', 'sierra@gmail.com', '123', 2, 0),
  (2, 'jamer rivera', 'jamer@gmail.com', '123', 2, 0),
  (6, 'miguel', 'miguel@gmail.com', '123', 3, 0),
  (7, 'alejandro', 'ale10@gmail.com', '123', 2, 0),
  (8, 'diego yepes', 'dyepes@gmail.com', '123', 1, 0);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
