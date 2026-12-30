# Casos de uso

```mermaid
flowchart LR
  O[Operador] --> D[CU01 Consultar expediente]
  O --> E[CU02 Enviar o reenviar]
  S[Supervisor] --> D
  S --> R[CU03 Renovar]
  S --> C[CU04 Devolver con motivo]
  A[Auditoría] --> D
  A --> F[CU05 Resumen por sede y fechas]
  X[CU07 Exportar CSV] -. amplía .-> F
  E -. incluye .-> P[CU06 Validar permisos]
  R -. incluye .-> P
  C -. incluye .-> P
```

El alcance compara la sede de la cuenta contra la suscripción persistida. La decisión compara el ID de cuenta con el autor. CU03 aplica la rama Tarifa normal cuando el bono es cero y Con bono cuando es positivo.
