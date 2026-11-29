# Registro de defectos — Clínica Pediátrica v1.0.2

| ID | Fecha | Herramienta / caso | Módulo | Descripción | Severidad | Estado |
|----|-------|--------------------|--------|-------------|-----------|--------|
| DEF-001 | 29/11/2026 | PHPUnit TU-29 | Farmacia (conciliación) | Una consistencia de inventario de exactamente 99.00 % se marca como "cumple", pero el requisito exige un valor **superior** al 99 % (se usa `>=` en lugar de `>`). Afecta a ConciliacionService, al reporte Farmacia/Conciliacion y a las vistas de conciliación ("≥ 99 %"). | Media | Abierto |

## Incidencias de las pruebas (no son defectos del sistema)

| ID | Caso | Descripción | Acción |
|----|------|-------------|--------|
| INC-T01 | PHPUnit TU-18 | El caso "1440 minutos antes" fallaba porque la fecha de referencia de la prueba conservaba microsegundos y el atributo `fecha_hora` (cast datetime) los descarta, así que la diferencia era 1439.99 min. Se corrigió la prueba (`now()->startOfMinute()`). La regla de 24 h del sistema es correcta. | Prueba corregida |
