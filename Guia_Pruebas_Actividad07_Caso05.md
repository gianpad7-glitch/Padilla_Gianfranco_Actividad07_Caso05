# Guía de pruebas y entrega · Actividad 07 · Caso 05

## Antes de probar

1. Instala el proyecto siguiendo [LEEME.md](LEEME.md). Deja abierta una terminal con `mysql>`, otra con el servidor PHP y utiliza una tercera CMD para Git y MySQLi.
2. Desde CMD en la carpeta del proyecto, registra el código antes de iniciar P01. Copia el hash a `evidencias.md`.

   ```cmd
   git init -b main
   git add .
   git commit -m "Implementa renovacion con bonificacion"
   git rev-parse --short HEAD
   ```

3. Guarda todas tus capturas en `pruebas/evidencias/`. Los nombres de esta guía usan PNG. Si guardas WEBP o JPG, usa la extensión real al enlazar. Para cada caso escribe en `evidencias.md` la cuenta, los pasos, los datos, el resultado esperado, el real, la consulta SQL y el commit.
4. En MySQL, prepara cada prueba independiente con `SOURCE sql/02_restaurar.sql;`. Comprueba el resultado con `SOURCE sql/03_verificar.sql;` y guarda evidencia **antes de restaurar**. En P06 y P07 sigue la continuidad indicada.

### Estado inicial

Centro tiene la suscripción #8 del plan Lectura con **5 meses de saldo** y **5 meses de vigencia acumulada**. El expediente **#1** está en revisión, versión 1, y propone compra de 14 con el recibo **R8**. El expediente #2 pertenece a Sur y sirve para comprobar el alcance. La contraseña ficticia es `TallerDemo06!`.

## P01 a P04 · Cálculo y rechazo

En las cuatro pruebas entra como **`supervisor_centro`**, abre el expediente **#1** y deja la nota vacía.

| Prueba | Prepara en MySQL y actúa en Chrome | Momento exacto de las capturas |
|---|---|---|
| **P01 · Con bono** | Restaura. Abre #1 y pulsa **Confirmar renovación**. Debe dar **14 comprados, 3 gratuitos, 17 otorgados, saldo 1 y vigencia final 22**. | **Antes de confirmar** toma `P01_01_antes.png` con saldo 5, R8 y 14 meses. **Al salir el comprobante**, `P01_02_confirmado.png`. **Después en SQL**, `P01_03_mysql.png` con la fila de R8 y el detalle agrupado de 14 pagados y 3 gratuitos. Guarda además el reporte base y la salida MySQLi como se explica abajo. |
| **P02 · Tarifa normal** | Restaura y ejecuta `SOURCE sql/P02.sql;`. Abre #1 con saldo 0 y compra 5. Confirma. | **Al salir el comprobante**, `P02_01_confirmado.png` con **0 bonos, 5 otorgados y saldo 5**. **Después en SQL**, `P02_02_mysql.png` con los mismos datos y los cinco períodos pagados. |
| **P03 · Compra fuera de rango** | Restaura y ejecuta `SOURCE sql/P03.sql;`, que deja 25 meses en el expediente de prueba. Confirma #1. | **En el expediente antes de pulsar**, `P03_01_detalle.png` mostrando 25 meses. **Al salir el 409**, `P03_02_409.png`. **Después en SQL**, `P03_03_mysql.png` con #1 En revisión, saldo 5, vigencia 5 y tablas de resultados y claves vacías. R8 queda disponible. |
| **P04 · Completar el bloque exacto** | Restaura y ejecuta `SOURCE sql/P04.sql;`. Confirma #1 con saldo 5 y compra 1. | **Al salir el comprobante**, `P04_01_confirmado.png` con **1 gratuito, 2 otorgados y saldo 0**. **Después en SQL**, `P04_02_mysql.png` con un período pagado, uno gratuito y vigencia final 7. |

Si no cabe toda la salida de MySQL, toma dos imágenes con sufijos `_01` y `_02`. No hace falta capturar todas las tablas si ya se ven los estados o movimientos que comprueban el caso.

### Guarda P01 antes de restaurar para P02

1. Desde la carpeta del proyecto en **CMD**, guarda la comprobación de solo lectura:

   ```cmd
   php pruebas/consulta_mysqli.php > pruebas\evidencias\P01_estado_mysqli.json
   ```

   Confirma que el archivo contiene la base de prueba, el resultado R8 y sus períodos. Enlázalo en la sección P01.
2. Cambia a **`auditoria_centro`** en Chrome, abre **Resumen y CSV**, usa **29/12/2026** en ambas fechas y pulsa **Consultar**. Guarda `P01_04_resumen.png` y luego exporta `P01_resumen.csv` a la misma carpeta. Deben verse **Lectura, 14 comprados, 3 gratuitos y 17 otorgados**. Estos archivos servirán como línea de base para P08.
3. Opcionalmente, prueba el recibo repetido en esta misma base después de guardar P01. Ejecuta `SOURCE sql/recibo_repetido.sql;`. El script muestra un nuevo ID. Ábrelo como `supervisor_centro`, confirma y guarda `EX_recibo_409.png`. El resultado de R8 debe seguir siendo único.

## P05 · Permisos por sede

1. Restaura y confirma **#1** como `supervisor_centro` para dejar un resultado en Centro. Guarda la dirección del expediente.
2. Sal y entra como **`supervisor_sur`**. Abre el enlace de #1 desde la barra de direcciones (Ctrl + L). **Al aparecer el 403** guarda `P05_01_get_403.png`.
3. Como `supervisor_sur`, abre el expediente **#2** de Sur. En **Decisión**, haz clic **derecho** sobre **Confirmar renovación** y elige **Inspeccionar**. En la pestaña **Elements**, dentro de ese formulario, cambia solo el valor `value="2"` del campo `name="id"` a `value="1"`. Presiona Enter y no recargues. Ahora pulsa **Confirmar renovación** una vez. **Al aparecer el 403**, cierra DevTools y guarda `P05_02_post_403.png`. La prueba usa el formulario de la aplicación local con una sesión de Sur. El servidor obtiene la sede de la suscripción asociada al expediente de MySQL.
4. Entra como **`auditoria_sur`**. Exporta el CSV del 29/12/2026 para Sur y guárdalo como `P05_resumen_sur.csv`. Debe mostrar totales cero. Sin salir, pide el CSV de Centro desde la barra de direcciones pegando esta URL local:

   ```text
   http://127.0.0.1:8075/index.php?accion=reporte&sede=1&desde=2026-12-29&hasta=2026-12-29&formato=csv
   ```

   El 403 corresponde a `P05_03_csv_403.png`. Si usas otro puerto o ruta local, ajusta la base de esa URL.
5. Ejecuta la consulta de verificación. **Antes de restaurar** guarda `P05_04_mysql.png` con la confirmación de Centro y #2 todavía En revisión. Como control adicional, restaura, ejecuta `SOURCE sql/probar_autoria.sql;`, entra como `operador_centro` (ahora supervisor) e intenta confirmar su #1. Guarda `EX_autor_403.png` y ejecuta `SOURCE sql/restaurar_rol.sql;`. El control compara el ID de cuenta con el ID del autor registrado.

## P06 · Falla parcial y reintento

1. Restaura y consulta. **Antes de activar el fallo**, guarda `P06_01_mysql_antes.png` con #1 En revisión, suscripción #8 con saldo 5 y vigencia 5, y tablas de resultados y claves vacías.
2. Ejecuta `SOURCE sql/P06_activar.sql;`. Entra como `supervisor_centro` y confirma #1. **Al salir el 500**, guarda `P06_02_500.png` y deja esa página abierta.
3. **Antes de quitar el fallo**, ejecuta `SOURCE sql/03_verificar.sql;`. Guarda `P06_03_rollback.png` con los valores iniciales y sin resultado, períodos nuevos ni clave consumida. El fallo se dispara en la actualización de suscripción después de insertar el resultado.
4. Ejecuta `SOURCE sql/P06_quitar.sql;`. En la página del error pulsa **Reintentar con la misma clave y datos**. No restaures la base. **Al salir el comprobante**, toma `P06_04_reintento.png`. **En MySQL**, guarda `P06_05_mysql_final.png` con un solo resultado, 14 pagados, 3 gratuitos y saldo 1.

## P07 · Repetir con la misma clave

1. Parte de una confirmación equivalente a P01 por `supervisor_centro`. Puedes conservar la de P06 si ya guardaste sus evidencias. Anota el número del comprobante visible.
2. Expande **Comprobar reintento de esta confirmación** y pulsa **Reenviar con la misma clave**, dejando la nota original intacta. **En el comprobante devuelto**, guarda `P07_01_mismo_comprobante.png`. Debe conservar el número anterior.
3. Abre el mismo formulario, cambia la nota a `Otra nota para P07` y reenvía. **Al salir el 409**, guarda `P07_02_409.png`.
4. **Antes de restaurar**, consulta MySQL y guarda `P07_03_mysql.png` con un solo resultado, una sola confirmación y un movimiento «Renovación confirmada» para #1.

## P08 · Dos sesiones y versiones

1. Para ejecución simultánea, inicia Apache de Laragon y configura un sitio local con `DocumentRoot` en la carpeta `public/` de este proyecto. Puedes usar un virtual host local como el del siguiente ejemplo en la configuración de Apache. Reinicia Apache y añade `127.0.0.1 renovaciones07.test` al archivo hosts de Windows si usas ese nombre. Usa la misma URL del sitio en las dos ventanas.

   ```apache
   <VirtualHost 127.0.0.1:80>
       ServerName renovaciones07.test
       DocumentRoot "D:/laragon/www/Padilla_Gianfranco_Actividad07_Caso05/public"
       <Directory "D:/laragon/www/Padilla_Gianfranco_Actividad07_Caso05/public">
           Require local
           DirectoryIndex index.php
       </Directory>
   </VirtualHost>
   ```

   El servidor integrado `php -S` en Windows normalmente procesa peticiones una por una. Con él puedes verificar el rechazo de un formulario de versión antigua. Para demostrar dos peticiones simultáneas utiliza Apache.
2. Restaura. Entra como `supervisor_centro` en una ventana normal y como `supervisor_centro_b` en incógnito. Abre #1 en ambas con versión 1. **Antes de pulsar**, guarda `P08_01_version_1.png` con las dos cuentas y ambas versiones, o toma una imagen por ventana.
3. En la terminal MySQL, mantén abierto este bloqueo de preparación:

   ```sql
   USE renovaciones_gianfranco_pruebas;
   START TRANSACTION;
   SELECT id,version FROM solicitud WHERE id=1 FOR UPDATE;
   ```

   En Chrome pulsa **Confirmar renovación** una vez en cada ventana y vuelve de inmediato a MySQL para ejecutar `COMMIT;` en esa misma terminal. Esto permite preparar ambos envíos sin esperar el primero. **Al recibir las respuestas**, guarda `P08_02_ganadora.png` con versión 2 y el comprobante, y `P08_03_409.png` con el conflicto. La cuenta ganadora puede variar.
4. **Antes de restaurar**, ejecuta la consulta SQL y guarda `P08_04_mysql.png` con un solo resultado R8, una clave y un movimiento confirmado. Como `auditoria_centro`, consulta el 29/12/2026 y guarda `P08_05_resumen.png` y `P08_resumen.csv`. Compara con P01. Debe haber 14 comprados, 3 gratuitos y 17 otorgados en ambos.
5. En `evidencias.md` explica que la confirmación llama a `expediente(..., true)` en una transacción. Se bloquean la solicitud y la suscripción con `FOR UPDATE`. En la segunda petición se revisa la versión vigente y la base también impide duplicados mediante las restricciones únicas de resultado.

## RF01, RF02 y RF04 · Expediente y corrección

1. Restaura. Como `supervisor_centro`, abre #1. **Antes de decidir**, guarda `RF01_expediente.png` con los datos de origen y el historial. Pulsa **Devolver para corrección** con el motivo vacío y guarda `RF04_01_motivo_400.png`.
2. Vuelve al #1, escribe `Aclarar origen del recibo` y devuelve. **Después de guardar**, captura `RF04_02_devuelta.png` con el estado y el historial.
3. Entra como `operador_centro`, abre #1 y pulsa **Editar y reenviar**. Cambia solo los datos de origen, conserva R8 y 14 meses, y pulsa **Enviar a revisión**. Guarda `RF02_01_reenviada.png` con versiones 1 y 2 y el movimiento de reenvío. **Antes de restaurar**, guarda `RF02_02_mysql.png` con las dos revisiones SQL.

## Variación individual · Dos recibos de siete

1. **Escribe tu predicción en el Markdown antes de confirmar.** Aplica `SOURCE sql/02_restaurar.sql;` y `SOURCE sql/VAR_primera.sql;`.
2. Como `supervisor_centro`, confirma #1 con **R8-A**. **Al salir el comprobante**, guarda `VAR_01_recibo_a.png`. Con saldo inicial 5, se esperan **2 gratuitos, 9 otorgados y saldo 0**.
3. **Sin restaurar**, entra como `operador_centro`. En el inicio pulsa **Solicitar renovación de #8**. Escribe recibo **R8-B**, **7** meses y un origen como «Segundo recibo de la variación». Envía a revisión y anota el ID generado. **En ese momento**, guarda `VAR_02_envio_b.png` mostrando R8-B y el expediente en revisión.
4. Vuelve como `supervisor_centro` y confirma ese expediente. **Al salir el comprobante**, guarda `VAR_03_recibo_b.png`. Con saldo inicial 0, se esperan **1 gratuito, 8 otorgados y saldo 1**.
5. **Antes de restaurar**, consulta MySQL y guarda `VAR_04_mysql.png` con las filas de R8-A y R8-B y la suscripción #8. Compara con P01. El acumulado esperado es **14 comprados, 3 bonos y 17 otorgados, saldo final 1 y vigencia final 22**.

## Empaqueta la entrega

Completa `evidencias.md` con tus resultados y enlaces relativos, por ejemplo `[Comprobante P01](pruebas/evidencias/P01_02_confirmado.png)`. Si usaste IA, describe una sugerencia, cómo la comprobaste y el ajuste que hiciste. Crea en GitHub un repositorio vacío llamado `Padilla_Gianfranco_Actividad07_Caso05`.

En CMD, desde el proyecto:

```cmd
git add evidencias.md pruebas/evidencias
git status --short
git commit -m "Documenta pruebas del caso 05"
git remote add origin https://github.com/TU_USUARIO/Padilla_Gianfranco_Actividad07_Caso05.git
git push -u origin main
git archive --format=zip --prefix=Padilla_Gianfranco_Actividad07_Caso05/ -o "%USERPROFILE%\Downloads\Padilla_Gianfranco_Actividad07_Caso05.zip" HEAD
```

Usa la URL real del repositorio. Si ya configuraste `origin`, revisa `git remote -v`. Si corriges algo desde GitHub, sincroniza con `git pull --ff-only origin main` antes de volver a generar el ZIP.

**Entrega el ZIP final y el enlace Git.** Abre el ZIP y comprueba que incluya `public/`, `src/`, `vistas/`, `sql/`, `pruebas/`, `diagramas/`, `composer.json`, `composer.lock`, `config/ejemplo.php`, `LEEME.md` y `evidencias.md`. Prueba los enlaces desde GitHub. El procedimiento almacenado está en `sql/01_esquema.sql` y la consulta de solo lectura en `pruebas/consulta_mysqli.php`.
