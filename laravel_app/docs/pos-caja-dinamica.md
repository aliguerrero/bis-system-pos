# POS caja dinamica

## Prompt base

```text
Disena el panel POS para que apertura de caja, cobro, cambio y cierre sean guiados por datos y no por metodos fijos.

Reglas:
- Un metodo de pago define: moneda, si participa en caja, si se usa en apertura, si requiere declaracion de cierre, si participa en arqueo y si abre gaveta.
- El cambio puede asignarse solo a metodos marcados como permitidos para cambio.
- Todo cierre debe separar:
  - resumen operativo por metodo
  - arqueo solo de metodos declarables/contables
- El frontend no debe tener campos fijos tipo Bs/USD/pago movil; debe renderizar filas dinamicas desde la configuracion y desde el resumen del backend.
- El backend debe persistir detalle por sesion y por metodo, de forma que agregar un metodo nuevo no obligue a cambiar codigo.
- Los equipos que no usan caja registradora no deben ejecutar validaciones ni llamadas de caja.
- La arquitectura debe mantener compatibilidad de lectura con columnas legacy mientras exista historial anterior.
```

## Analisis de BD

Tablas base ya existentes:

- `metodos_pago`
- `pagos`
- `ventas`
- `pos_caja_sesiones`

Cambios requeridos para escalar:

- `metodos_pago`
  - `usa_en_caja`
  - `usa_en_apertura_caja`
  - `requiere_declaracion_cierre`
  - `participa_arqueo_caja`
  - `abre_gaveta`
  - `orden_caja`
- `pagos`
  - ya usa `tipo_movimiento` para diferenciar `pago` y `cambio`
- `pos_caja_sesiones`
  - mantiene columnas agregadas legacy para compatibilidad e historico
- `pos_caja_sesion_detalles`
  - detalle por sesion y metodo para apertura, teorico, declarado y diferencia

## Criterio operativo

- `totales_por_metodo`: todos los medios usados en la sesion.
- `arqueo`: solo medios configurados para declaracion/cierre.
- `apertura`: solo medios configurados para apertura o con monto inicial registrado.
- `diferencia_total_ves`: solo suma medios que participan en arqueo.

## Impacto esperado

- Agregar un nuevo metodo de pago se resuelve en configuracion.
- Si un metodo nuevo debe abrir, cerrar o contarse, se marca por flags.
- El POS y el cierre no requieren nuevas ramas `if metodo == ...`.
