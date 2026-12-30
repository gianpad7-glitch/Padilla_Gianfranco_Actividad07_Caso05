USE renovaciones_gianfranco_pruebas;
DROP TRIGGER IF EXISTS prueba_falla_detalle;
START TRANSACTION;
DELETE FROM movimiento;
DELETE FROM confirmacion;
DELETE FROM detalle_renovacion;
DELETE FROM periodo;
DELETE FROM resultado;
DELETE FROM revision;
DELETE FROM solicitud;
DELETE FROM suscripcion;
DELETE FROM cuenta;
DELETE FROM sede;
DELETE FROM reloj;
INSERT INTO sede VALUES (1,'Centro'),(2,'Sur');
SET @hash='$2y$12$GQXzZTEbjftSbP88qiR1helgwIdXEUr5QLeKubyfw93PMXf56NDnu';
INSERT INTO cuenta VALUES
 (1,'operador_centro',@hash,'operador',1),(2,'supervisor_centro',@hash,'supervisor',1),
 (3,'supervisor_centro_b',@hash,'supervisor',1),(4,'auditoria_centro',@hash,'auditoria',1),
 (5,'operador_sur',@hash,'operador',2),(6,'supervisor_sur',@hash,'supervisor',2),(7,'auditoria_sur',@hash,'auditoria',2);
INSERT INTO suscripcion VALUES (8,1,'Lectura',5,5,1),(18,2,'Lectura',0,0,1);
INSERT INTO periodo VALUES (8,1),(8,2),(8,3),(8,4),(8,5);
INSERT INTO reloj VALUES (1,'2026-12-29 10:00:00');
INSERT INTO solicitud VALUES (1,8,1,'En revisión',1),(2,18,5,'En revisión',1);
INSERT INTO revision VALUES
 (1,1,1,'R8',14,'Renovación de prueba para la sede Centro.'),
 (2,1,1,'SUR18',2,'Solicitud de control para la sede Sur.');
INSERT INTO movimiento (solicitud_id,cuenta_id,fecha,accion,detalle) VALUES
 (1,1,'2026-12-29 09:55:00','Enviada a revisión','R8'),
 (2,5,'2026-12-29 09:55:00','Enviada a revisión','SUR18');
COMMIT;
