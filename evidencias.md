# Evidencias de pruebas · Actividad 07 · Caso 05

**Estudiante** Gianfranco Padilla  
**Proyecto** Bonificación por renovación de suscripciones  
**Commit del código probado** `4307de2`, registrado antes de ejecutar P01. Aplica a todas las pruebas de este documento.  
**Entorno** Laragon en Windows, PHP con Composer y MySQL/MariaDB. Base `renovaciones_gianfranco_pruebas` y fecha de prueba 29/12/2026. En P08 usé dos servidores PHP locales, en los puertos 8075 y 8076, conectados a la misma base.

Para preparar cada caso independiente ejecuté `SOURCE sql/02_restaurar.sql;`. Para verificar lo que quedó guardado, ejecuté `SOURCE sql/03_verificar.sql;` antes de restaurar. P07 continuó desde la confirmación exitosa de P06.

## P01 · Renovación con bono

- **Cuenta y datos iniciales.** `supervisor_centro`, expediente #1, suscripción #8 del plan Lectura, recibo R8 y saldo inicial de 5 meses pagados. La solicitud estaba En revisión, versión 1, con una compra de 14 meses.
- **Pasos y resultado esperado.** Confirmé la renovación. La suma de 5 + 14 da 19, que contiene tres bloques de seis y deja saldo 1. Esperaba 17 meses otorgados y vigencia acumulada de 22.
- **Resultado real y SQL.** El comprobante #1 mostró 14 comprados, 3 gratuitos y 17 otorgados. MySQL registró el saldo final 1, 22 meses de vigencia y el detalle de los períodos pagados 6–19 y gratuitos 20–22. El expediente avanzó a versión 2.
- **Reporte y MySQLi.** Como `auditoria_centro`, consulté Centro del 29/12/2026 al 29/12/2026 y exporté el CSV con los mismos totales. También generé la [salida MySQLi de solo lectura](pruebas/evidencias/P01_estado_mysqli.json) guardada en la carpeta de evidencias de mi instalación en Laragon.

- [P01_01_antes.webp](pruebas/evidencias/P01_01_antes.webp)
- [P01_02_confirmado.webp](pruebas/evidencias/P01_02_confirmado.webp)
- [P01_03_mysql.webp](pruebas/evidencias/P01_03_mysql.webp)
- [P01_04_resumen.webp](pruebas/evidencias/P01_04_resumen.webp)
- [P01_resumen.csv](pruebas/evidencias/P01_resumen.csv)

## P02 · Tarifa normal

- **Cuenta y datos iniciales.** `supervisor_centro`. Después de restaurar, ejecuté `SOURCE sql/P02.sql;`. El expediente #1 tenía saldo inicial 0 y compra de 5 para R8.
- **Pasos y resultado esperado.** Confirmé la renovación. Esperaba 5 meses otorgados sin bono y saldo final 5.
- **Resultado real y SQL.** El comprobante #2 mostró «Tarifa normal», 5 comprados, 0 gratuitos, 5 otorgados, saldo 5 y vigencia acumulada 10. MySQL registró solo una fila de detalle agrupado de tipo Pagado, del período 6 al 10.

- [P02_01_confirmado.webp](pruebas/evidencias/P02_01_confirmado.webp)
- [P02_02_mysql_01.webp](pruebas/evidencias/P02_02_mysql_01.webp)
- [P02_02_mysql_02.webp](pruebas/evidencias/P02_02_mysql_02.webp)

## P03 · Compra de 25 meses

- **Cuenta y datos iniciales.** `supervisor_centro`. Restauré y ejecuté `SOURCE sql/P03.sql;`, que preparó el recibo R8 con 25 meses de compra y el expediente #1 en revisión.
- **Pasos y resultado esperado.** Intenté confirmar. Esperaba 409 porque el máximo permitido es 24 meses.
- **Resultado real y SQL.** La aplicación devolvió «La compra debe estar entre 1 y 24 meses». La suscripción #8 conservó saldo 5 y vigencia 5, el expediente siguió En revisión en versión 1 y las consultas de resultados, detalle y confirmaciones quedaron vacías. R8 no se consumió.

- [P03_01_detalle.webp](pruebas/evidencias/P03_01_detalle.webp)
- [P03_02_409.webp](pruebas/evidencias/P03_02_409.webp)
- [P03_03_mysql.webp](pruebas/evidencias/P03_03_mysql.webp)

## P04 · Bloque exacto de seis meses

- **Cuenta y datos iniciales.** `supervisor_centro`. Restauré, ejecuté `SOURCE sql/P04.sql;` y abrí #1 con saldo 5 y compra de 1 para R8.
- **Pasos y resultado esperado.** Confirmé la renovación. Esperaba 1 bono, 2 meses otorgados y saldo 0.
- **Resultado real y SQL.** El comprobante #3 mostró 1 comprado, 1 gratuito, 2 otorgados y vigencia 7. MySQL registró el período 6 como Pagado y el 7 como Gratuito. El saldo quedó en 0.

- [P04_01_confirmado.webp](pruebas/evidencias/P04_01_confirmado.webp)
- [P04_02_mysql_01.webp](pruebas/evidencias/P04_02_mysql_01.webp)
- [P04_02_mysql_02.webp](pruebas/evidencias/P04_02_mysql_02.webp)

## P05 · Alcance por sede en consulta, confirmación y exportación

- **Cuentas y datos iniciales.** `supervisor_centro`, `supervisor_sur` y `auditoria_sur`. Restauré y confirmé R8 de Centro en el expediente #1. Dejé #2 (SUR18) En revisión para comprobar el alcance desde Sur.
- **Pasos y resultado esperado.** Como supervisor de Sur abrí la URL del expediente #1 y luego, desde el formulario de #2 en el portal local, probé el envío de confirmación dirigido a #1. Como auditor de Sur exporté su propio reporte para el 29/12/2026 e intenté pedir el CSV de Centro. Esperaba 403 para el acceso y las operaciones sobre Centro, y un CSV de Sur con totales en cero.
- **Resultado real y SQL.** Recibí 403 en la consulta de Centro, el POST de confirmación y la exportación de Centro. La pantalla y el CSV de Sur mostraron 0 comprados, 0 gratuitos y 0 otorgados. MySQL mostró #1 Confirmada en versión 2, #2 En revisión en versión 1 y solo la confirmación de R8 en el historial.

- [P05_01_get_403.webp](pruebas/evidencias/P05_01_get_403.webp)
- [P05_02_formulario_inspeccionado.webp](pruebas/evidencias/P05_02_formulario_inspeccionado.webp)
- [P05_02_post_403.webp](pruebas/evidencias/P05_02_post_403.webp)
- [P05_03_csv_403.webp](pruebas/evidencias/P05_03_csv_403.webp)
- [P05_04_mysql.webp](pruebas/evidencias/P05_04_mysql.webp)
- [P05_04_mysql_historial.webp](pruebas/evidencias/P05_04_mysql_historial.webp)
- [P05_resumen_sur.csv](pruebas/evidencias/P05_resumen_sur.csv)
- [P05_resumen_sur.webp](pruebas/evidencias/P05_resumen_sur.webp)

## P06 · Falla de escritura, reversión y reintento

- **Cuenta y datos iniciales.** `supervisor_centro`. Restauré y consulté el estado inicial de #8 (saldo 5, vigencia 5) y #1 (En revisión, versión 1), con resultados, detalle nuevo y confirmaciones vacíos.
- **Pasos y resultado esperado.** Ejecuté `SOURCE sql/P06_activar.sql;` y pulsé Confirmar renovación. El disparador provocó una falla al actualizar la suscripción después de insertar el resultado. Esperaba un 500 y una reversión completa.
- **Resultado real y SQL tras el 500.** La operación se revirtió. En MySQL se conservaron el saldo, la vigencia y la versión iniciales. Resultados, detalle de períodos y confirmaciones quedaron vacíos.
- **Reintento y verificación final.** Ejecuté `SOURCE sql/P06_quitar.sql;` y, sin restaurar, pulsé «Reintentar con la misma clave y datos». Obtuve el comprobante #6. MySQL mostró un resultado para R8 con 14 meses pagados, 3 gratuitos, saldo 1 y vigencia 22.

- [P06_01_mysql_antes.webp](pruebas/evidencias/P06_01_mysql_antes.webp)
- [P06_02_500.webp](pruebas/evidencias/P06_02_500.webp)
- [P06_03_rollback.webp](pruebas/evidencias/P06_03_rollback.webp)
- [P06_04_reintento.webp](pruebas/evidencias/P06_04_reintento.webp)
- [P06_05_mysql_final.webp](pruebas/evidencias/P06_05_mysql_final.webp)

## P07 · Misma clave con datos iguales y distintos

- **Cuenta y datos iniciales.** `supervisor_centro`, con el expediente #1 ya confirmado y el comprobante #6 de P06.
- **Pasos y resultado esperado.** Abrí la opción de reintento y reenvié con la misma clave y sin cambiar la nota. Después escribí «Otra nota para P07» y reenvié con esa misma clave. Esperaba recuperar el comprobante original en el primer envío y un 409 en el segundo.
- **Resultado real y SQL.** El primer reenvío conservó el comprobante #6. El segundo devolvió «La clave se reutilizó con otros datos». MySQL mostró únicamente el resultado #6, una sola confirmación asociada y un solo movimiento «Renovación confirmada». La suscripción conservó saldo 1 y vigencia 22.

- [P07_01_mismo_comprobante.webp](pruebas/evidencias/P07_01_mismo_comprobante.webp)
- [P07_02_409.webp](pruebas/evidencias/P07_02_409.webp)
- [P07_03_mysql_01.webp](pruebas/evidencias/P07_03_mysql_01.webp)
- [P07_03_mysql_02.webp](pruebas/evidencias/P07_03_mysql_02.webp)

## P08 · Dos sesiones y comparación de reportes

- **Cuentas y datos iniciales.** `supervisor_centro` en 8075 y `supervisor_centro_b` en 8076. Tras restaurar, abrí el mismo expediente #1 en versión 1 en dos sesiones distintas, con un formulario y una clave por sesión.
- **Pasos y resultado esperado.** En MySQL ejecuté `START TRANSACTION;` y `SELECT id, version FROM solicitud WHERE id = 1 FOR UPDATE;`. Pulsé Confirmar renovación desde ambas ventanas. Mientras mantuve el bloqueo, las páginas quedaron cargando. Ejecuté `COMMIT;` en la misma terminal para liberar la fila. Esperaba una sola confirmación y un 409.
- **Resultado real y SQL.** `supervisor_centro` obtuvo el comprobante #7. `supervisor_centro_b` recibió «La solicitud cambió de versión o ya fue decidida». MySQL mostró un único resultado de R8 y una sola confirmación asociada. La solicitud quedó en versión 2, con saldo 1 y vigencia 22.
- **Reporte.** Como `auditoria_centro`, consulté y exporté el 29/12/2026. La pantalla y el CSV muestran 14 comprados, 3 gratuitos y 17 otorgados. Los CSV de P01 y P08 son idénticos byte a byte.

- [P08_00_preparacion_dos_sesiones.webp](pruebas/evidencias/P08_00_preparacion_dos_sesiones.webp)
- [P08_01_version_1.webp](pruebas/evidencias/P08_01_version_1.webp)
- [P08_02_resultados.webp](pruebas/evidencias/P08_02_resultados.webp)
- [P08_04_mysql.webp](pruebas/evidencias/P08_04_mysql.webp)
- [P08_05_resumen.webp](pruebas/evidencias/P08_05_resumen.webp)
- [P08_resumen.csv](pruebas/evidencias/P08_resumen.csv)

## RF01, RF04 y RF02 · Consulta, devolución y reenvío

- **Cuentas y datos iniciales.** `supervisor_centro` y `operador_centro`. Restauré y abrí el expediente #1, con R8, 14 meses y los datos de origen de la versión 1.
- **Pasos y resultado esperado.** Revisé el expediente y su historial. Intenté devolverlo con el motivo vacío y luego con «Aclarar origen del recibo». Como operador corregí los datos de origen y lo reenvié conservando R8 y los 14 meses. Esperaba un 400 sin motivo y una nueva versión al reenviar.
- **Resultado real y SQL.** El portal exigió el motivo, registró la devolución y dejó el expediente En revisión en versión 2 tras el reenvío. MySQL conservó ambas revisiones con textos de origen distintos, así como los movimientos de devolución y reenvío. La suscripción mantuvo saldo 5 y vigencia 5.

- [RF01_expediente.webp](pruebas/evidencias/RF01_expediente.webp)
- [RF02_01_reenviada.webp](pruebas/evidencias/RF02_01_reenviada.webp)
- [RF02_02_mysql.webp](pruebas/evidencias/RF02_02_mysql.webp)
- [RF04_01_motivo_400.webp](pruebas/evidencias/RF04_01_motivo_400.webp)
- [RF04_02_devuelta.webp](pruebas/evidencias/RF04_02_devuelta.webp)

## Variación individual · Dos recibos de siete meses

- **Predicción.** Partiendo de saldo 5, con el primer recibo 5 + 7 = 12, por lo que espero 2 bonos y saldo 0. Con el segundo recibo, 0 + 7 = 7, por lo que espero 1 bono y saldo 1. En conjunto espero 14 meses comprados, 3 gratuitos y 17 otorgados. La vigencia debe terminar en 22, igual que en P01.
- **Cuentas y pasos.** Restauré y ejecuté `SOURCE sql/VAR_primera.sql;`. Como `supervisor_centro` confirmé R8-A en #1. Sin restaurar, como `operador_centro` envié R8-B por 7 meses para la misma suscripción #8. Volví a la cuenta de supervisor y confirmé el expediente #3.
- **Resultado real y SQL.** R8-A (comprobante #8) otorgó 9 meses y dejó saldo 0. R8-B (comprobante #9) otorgó 8 meses y dejó saldo 1. SQL mostró ambos recibos con sus períodos pagados y gratuitos. La suscripción #8 quedó en versión 3, con vigencia 22. Se cumplió el acumulado previsto y coincidió con P01.

- [VAR_01_recibo_a.webp](pruebas/evidencias/VAR_01_recibo_a.webp)
- [VAR_02_envio_b.webp](pruebas/evidencias/VAR_02_envio_b.webp)
- [VAR_03_recibo_b.webp](pruebas/evidencias/VAR_03_recibo_b.webp)
- [VAR_04_mysql.webp](pruebas/evidencias/VAR_04_mysql.webp)

## Demostración en navegador y bloqueo del recurso

P08 muestra las respuestas de dos sesiones sobre una misma solicitud. En `src/ServicioRenovacion.php`, `confirmar()` llama a `expediente(..., true)` dentro de la transacción del repositorio PDO. Se bloquea la fila de la solicitud con `FOR UPDATE` y luego la de la suscripción asociada. Después de liberar el bloqueo, la petición que llega en segundo lugar comprueba el estado y la versión vigentes. MySQL también exige que `resultado.solicitud_id` y `resultado.recibo` sean únicos. Así evita confirmar dos veces la misma solicitud o reutilizar un recibo.

## Uso de IA

Usé IA como apoyo para preparar el proyecto, la guía y la documentación. Una sugerencia fue provocar una falla después de insertar el resultado para observar si MySQL revertía la escritura. Lo comprobé en P06 comparando la consulta antes y después del 500. Para comprobar el reintento, retiré el disparador y usé el botón que conserva la clave original, sin restaurar la base.
