CREATE DATABASE IF NOT EXISTS renovaciones_gianfranco_pruebas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE renovaciones_gianfranco_pruebas;

CREATE TABLE IF NOT EXISTS sede (
 id INT PRIMARY KEY, nombre VARCHAR(30) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cuenta (
 id INT PRIMARY KEY, usuario VARCHAR(50) NOT NULL UNIQUE, hash VARCHAR(255) NOT NULL,
 rol ENUM('operador','supervisor','auditoria') NOT NULL, sede_id INT NOT NULL,
 FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS suscripcion (
 id INT PRIMARY KEY, sede_id INT NOT NULL, plan VARCHAR(60) NOT NULL,
 saldo TINYINT UNSIGNED NOT NULL CHECK (saldo BETWEEN 0 AND 5),
 vigencia INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL,
 FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS solicitud (
 id INT AUTO_INCREMENT PRIMARY KEY, suscripcion_id INT NOT NULL, autor_id INT NOT NULL,
 estado ENUM('En revisión','Devuelta para corrección','Confirmada') NOT NULL,
 version INT UNSIGNED NOT NULL,
 FOREIGN KEY (suscripcion_id) REFERENCES suscripcion(id), FOREIGN KEY (autor_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS revision (
 solicitud_id INT NOT NULL, version INT UNSIGNED NOT NULL, version_origen INT UNSIGNED NOT NULL,
 recibo VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 compra SMALLINT UNSIGNED NOT NULL, origen VARCHAR(180) NOT NULL,
 PRIMARY KEY (solicitud_id,version), FOREIGN KEY (solicitud_id) REFERENCES solicitud(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS resultado (
 id INT AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL UNIQUE, version_revision INT UNSIGNED NOT NULL,
 suscripcion_id INT NOT NULL, sede_id INT NOT NULL, cuenta_id INT NOT NULL, plan VARCHAR(60) NOT NULL,
 recibo VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 saldo_anterior TINYINT UNSIGNED NOT NULL, compra SMALLINT UNSIGNED NOT NULL, bonos SMALLINT UNSIGNED NOT NULL,
 saldo_final TINYINT UNSIGNED NOT NULL, otorgados SMALLINT UNSIGNED NOT NULL,
 vigencia_anterior INT UNSIGNED NOT NULL, vigencia_final INT UNSIGNED NOT NULL,
 nota VARCHAR(150) NOT NULL, fecha DATETIME NOT NULL,
 FOREIGN KEY (solicitud_id,version_revision) REFERENCES revision(solicitud_id,version),
 FOREIGN KEY (suscripcion_id) REFERENCES suscripcion(id), FOREIGN KEY (sede_id) REFERENCES sede(id),
 FOREIGN KEY (cuenta_id) REFERENCES cuenta(id),
 INDEX por_sede_fecha (sede_id,fecha)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS periodo (
 suscripcion_id INT NOT NULL, numero INT UNSIGNED NOT NULL,
 PRIMARY KEY (suscripcion_id,numero), FOREIGN KEY (suscripcion_id) REFERENCES suscripcion(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS detalle_renovacion (
 resultado_id INT NOT NULL, suscripcion_id INT NOT NULL, periodo_numero INT UNSIGNED NOT NULL,
 tipo ENUM('Pagado','Gratuito') NOT NULL,
 PRIMARY KEY (resultado_id,periodo_numero), UNIQUE (suscripcion_id,periodo_numero),
 FOREIGN KEY (resultado_id) REFERENCES resultado(id),
 FOREIGN KEY (suscripcion_id,periodo_numero) REFERENCES periodo(suscripcion_id,numero)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS confirmacion (
 clave CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 cuenta_id INT NOT NULL, solicitud_id INT NOT NULL, huella CHAR(64) NOT NULL, resultado_id INT NOT NULL UNIQUE,
 FOREIGN KEY (cuenta_id) REFERENCES cuenta(id), FOREIGN KEY (solicitud_id) REFERENCES solicitud(id),
 FOREIGN KEY (resultado_id) REFERENCES resultado(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS movimiento (
 id INT AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL, cuenta_id INT NOT NULL,
 fecha DATETIME NOT NULL, accion VARCHAR(45) NOT NULL, detalle VARCHAR(180) NOT NULL,
 FOREIGN KEY (solicitud_id) REFERENCES solicitud(id), FOREIGN KEY (cuenta_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reloj (
 id INT PRIMARY KEY, fecha DATETIME NOT NULL
) ENGINE=InnoDB;

DROP PROCEDURE IF EXISTS resumen_meses;
DELIMITER //
CREATE PROCEDURE resumen_meses(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
SQL SECURITY INVOKER
BEGIN
 SELECT plan, SUM(compra) AS comprados, SUM(bonos) AS gratuitos, SUM(otorgados) AS otorgados
 FROM resultado WHERE sede_id=p_sede AND fecha>=p_desde AND fecha<DATE_ADD(p_hasta, INTERVAL 1 DAY)
 GROUP BY plan ORDER BY plan;
END//
DELIMITER ;
