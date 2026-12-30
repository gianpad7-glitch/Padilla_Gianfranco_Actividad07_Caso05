# Bonificación por renovación de suscripciones

Actividad 07 · Caso 05 · Gianfranco Padilla

## Instalación en Laragon

Requiere PHP 8.1 o superior con PDO MySQL y MySQLi, Composer y MySQL 8 o MariaDB 10.4 o superior con InnoDB. La base de práctica es `renovaciones_gianfranco_pruebas`. La carga inicial fija el reloj en **29/12/2026 10:00** para reproducir los reportes.

1. Extrae la carpeta del ZIP en `D:\laragon\www` y arranca MySQL desde Laragon. En Terminal (CMD):

   ```cmd
   cd /d "D:\laragon\www\Padilla_Gianfranco_Actividad07_Caso05"
   composer install
   mysql --default-character-set=utf8mb4 -h 127.0.0.1 -u root
   ```

   Si tu usuario MySQL tiene contraseña, añade `-p`. Si cambias contraseña o puerto, copia `config/ejemplo.php` a `config/local.php` para ajustar la conexión en tu equipo. `config/local.php` está excluido de Git.

2. En `mysql>` o `MariaDB>`, ejecuta:

   ```sql
   SOURCE sql/01_esquema.sql;
   SOURCE sql/02_restaurar.sql;
   SOURCE sql/03_verificar.sql;
   ```

   El primer script instala el esquema y el procedimiento `resumen_meses`. El segundo reconstruye solo los datos de esta base de práctica. El tercero consulta. Deja abierta esta terminal para las pruebas.

3. En otra terminal CMD, abre la misma carpeta y ejecuta:

   ```cmd
   cd /d "D:\laragon\www\Padilla_Gianfranco_Actividad07_Caso05"
   php -S 127.0.0.1:8075 -t public
   ```

   Abre [el portal local](http://127.0.0.1:8075/). Para P08 usa Apache de Laragon si quieres ejecutar ambas peticiones simultáneamente. La guía detalla cómo preparar el acceso.

| Sede | Operación | Supervisión | Auditoría |
|---|---|---|---|
| Centro | `operador_centro` | `supervisor_centro`, `supervisor_centro_b` | `auditoria_centro` |
| Sur | `operador_sur` | `supervisor_sur` | `auditoria_sur` |

La contraseña ficticia de todas las cuentas es `TallerDemo06!`.

## Pruebas y entrega

Abre [Guia_Pruebas_Actividad07_Caso05.md](Guia_Pruebas_Actividad07_Caso05.md). Guarda tus propias capturas y salidas en `pruebas/evidencias/`. Registra tus resultados y el commit del código probado en `evidencias.md`. Entrega `Padilla_Gianfranco_Actividad07_Caso05.zip` y el enlace Git.
