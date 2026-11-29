# Registro de defectos — Clínica Pediátrica v1.0.2

| ID | Fecha | Herramienta / caso | Módulo | Descripción | Severidad | Estado |
|----|-------|--------------------|--------|-------------|-----------|--------|
| DEF-001 | 29/11/2026 | PHPUnit TU-29 | Farmacia (conciliación) | Una consistencia de inventario de exactamente 99.00 % se marca como "cumple", pero el requisito exige un valor **superior** al 99 % (se usa `>=` en lugar de `>`). Afecta a ConciliacionService, al reporte Farmacia/Conciliacion y a las vistas de conciliación ("≥ 99 %"). | Media | Abierto |

## Incidencias de las pruebas (no son defectos del sistema)

| ID | Caso | Descripción | Acción |
|----|------|-------------|--------|
| INC-T01 | PHPUnit TU-18 | El caso "1440 minutos antes" fallaba porque la fecha de referencia de la prueba conservaba microsegundos y el atributo `fecha_hora` (cast datetime) los descarta, así que la diferencia era 1439.99 min. Se corrigió la prueba (`now()->startOfMinute()`). La regla de 24 h del sistema es correcta. | Prueba corregida |

## Defectos detectados con OWASP ZAP (baseline pasivo sobre Render, 29/11/2026)

| ID | Alerta ZAP (riesgo) | Descripción | Severidad | Estado |
|----|---------------------|-------------|-----------|--------|
| DEF-002 | Content Security Policy (CSP) Header Not Set (Medio) | Las respuestas no envían la cabecera Content-Security-Policy, lo que reduce la protección frente a XSS e inyección de contenido. | Media | Abierto |
| DEF-003 | Strict-Transport-Security Header Not Set (Bajo) | El sitio en HTTPS no envía HSTS; un atacante en la red podría forzar una primera conexión HTTP. | Baja | Abierto |
| DEF-004 | X-Content-Type-Options Header Missing (Bajo) | Los archivos estáticos (/build/assets/*.js, *.css, imágenes) los sirve Apache directamente y no pasan por el middleware SecurityHeaders, así que no llevan `nosniff`. | Baja | Abierto |
| — | Cookie No HttpOnly Flag (Bajo) | Corresponde a la cookie XSRF-TOKEN de Laravel, que por diseño debe ser legible por JavaScript; la cookie de sesión sí es HttpOnly. Se considera falso positivo / riesgo aceptado. | — | Aceptado |
