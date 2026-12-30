USE renovaciones_gianfranco_pruebas;
START TRANSACTION;
UPDATE suscripcion SET saldo=0 WHERE id=8;
UPDATE revision SET compra=5 WHERE solicitud_id=1 AND version=1;
COMMIT;
