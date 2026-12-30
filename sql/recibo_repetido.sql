USE renovaciones_gianfranco_pruebas;
START TRANSACTION;
INSERT INTO solicitud (suscripcion_id,autor_id,estado,version) VALUES (8,1,'En revisión',1);
SET @expediente=LAST_INSERT_ID();
INSERT INTO revision (solicitud_id,version,version_origen,recibo,compra,origen)
SELECT @expediente,1,version,'R8',1,'Escenario de recibo reutilizado' FROM suscripcion WHERE id=8;
COMMIT;
SELECT @expediente AS expediente_repetido;
