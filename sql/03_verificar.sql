USE renovaciones_gianfranco_pruebas;
SELECT id,sede_id,plan,saldo,vigencia,version FROM suscripcion ORDER BY id;
SELECT id,suscripcion_id,autor_id,estado,version FROM solicitud ORDER BY id;
SELECT solicitud_id,version,version_origen,recibo,compra,origen FROM revision ORDER BY solicitud_id,version;
SELECT id,solicitud_id,recibo,saldo_anterior,compra,bonos,saldo_final,otorgados,vigencia_anterior,vigencia_final FROM resultado ORDER BY id;
SELECT r.recibo,d.tipo,COUNT(*) AS meses,MIN(d.periodo_numero) AS desde,MAX(d.periodo_numero) AS hasta
FROM detalle_renovacion d JOIN resultado r ON r.id=d.resultado_id GROUP BY r.recibo,d.tipo ORDER BY r.recibo,d.tipo;
SELECT resultado_id,solicitud_id,cuenta_id FROM confirmacion ORDER BY resultado_id;
SELECT m.solicitud_id,c.usuario,m.accion,m.detalle,m.fecha FROM movimiento m JOIN cuenta c ON c.id=m.cuenta_id ORDER BY m.id;
