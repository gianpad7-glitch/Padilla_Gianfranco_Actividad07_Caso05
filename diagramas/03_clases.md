# Clases y entidades

```mermaid
classDiagram
  Controlador --> ServicioRenovacion
  Controlador --> Reporte
  ServicioRenovacion --> RepositorioPDO
  Reporte --> RepositorioPDO
  class ServicioRenovacion {
    +enviar(cuenta, id, suscripcion, version, recibo, meses, origen)
    +confirmar(cuenta, id, version, clave, nota)
    +devolver(cuenta, id, version, motivo)
  }
  class Reporte {
    +consultar(sede, desde, hasta)
    +csv(sede, desde, hasta, filas, totales)
  }
  Cuenta "1" --> "*" Solicitud : autor
  Suscripcion "1" --> "*" Solicitud
  Solicitud "1" --> "*" Revision
  Solicitud "1" --> "0..1" Resultado
  Resultado "1" --> "1" Confirmacion
  Resultado "1" --> "*" DetalleRenovacion
  DetalleRenovacion "*" --> "1" Periodo
  Suscripcion "1" --> "*" Periodo
  class Confirmacion {
    clave
    cuentaId
    solicitudId
    huella
    resultadoId
  }
  class Resultado {
    saldoAnterior
    compra
    bonos
    saldoFinal
    otorgados
    vigenciaAnterior
    vigenciaFinal
  }
  class Periodo {
    suscripcionId
    numero
  }
```

`resultado.solicitud_id` y `resultado.recibo` tienen restricciones únicas. La primera impide confirmar dos veces el mismo expediente y la segunda impide consumir el mismo recibo en expedientes distintos. `confirmacion.clave` es primaria. `detalle_renovacion` referencia el período y su tipo pagado o gratuito. El reporte HTML y CSV reciben las mismas filas y los mismos totales de `resumen_meses`.
