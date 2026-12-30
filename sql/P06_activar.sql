USE renovaciones_gianfranco_pruebas;
DROP TRIGGER IF EXISTS prueba_falla_detalle;
CREATE TRIGGER prueba_falla_detalle BEFORE UPDATE ON suscripcion FOR EACH ROW
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='P06: fallo inducido despues de insertar el resultado';
