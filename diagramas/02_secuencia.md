# Secuencia de confirmación

```mermaid
sequenceDiagram
  participant N as Navegador
  participant C as Controlador
  participant S as ServicioRenovacion
  participant R as RepositorioPDO
  participant M as MySQL
  N->>C: POST con expediente, versión, clave y nota
  C->>S: Confirmar con cuenta de sesión
  S->>R: Abrir transacción
  R->>M: BEGIN y SELECT FOR UPDATE de solicitud y suscripción
  break Sede, rol o autor no permitido
    R->>M: ROLLBACK
    C-->>N: 403
  end
  S->>R: Buscar clave y huella
  break Reenvío idéntico
    R->>M: COMMIT de lectura
    C-->>N: 303 al comprobante original
  end
  break Clave con datos distintos, versión antigua o regla inválida
    R->>M: ROLLBACK
    C-->>N: 409
  end
  alt Hay bloques de seis
    S->>S: Contar bonos y saldo
  else Sin bloques completos
    S->>S: Conservar acumulado como saldo
  end
  R->>M: Insertar resultado, actualizar saldo y vigencia
  R->>M: Guardar períodos, clave e historial e incrementar versión
  alt Falla de escritura
    R->>M: ROLLBACK
    C-->>N: 500 o conflicto 409 si es de concurrencia
  else Operación confirmada
    R->>M: COMMIT
    C-->>N: 303 al comprobante
  end
```
