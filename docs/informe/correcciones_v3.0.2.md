# Correcciones al informe v3.0.1 → v3.0.2

Archivo revisado: `Informe_Final_Prueba_Calidad_Software_v3.0.1.docx` (139 páginas).
Aplica TODAS las correcciones, regenera los índices (general, tablas y figuras) y guarda como v3.0.2.

## A. Coherencia de datos (prioridad alta)

1. **Fechas de los sprints (Tabla 3) contradicen la ejecución.** La Tabla 3 dice Sprint 5 = 30/11 (despliegue de v1.0.2) y Sprint 6 = 01/12 (pruebas), pero el Resumen, la Tabla 17, la Tabla 27 y todas las notas de figuras dicen que las pruebas sobre v1.0.2 se ejecutaron el 29/11 y 30/11. Corrige la Tabla 3 a las fechas reales (sprints 0–5 entre el 24 y el 28/11, pruebas el 29–30/11, corrección v1.1.0 el 30/11, informe 01–02/12) o agrega una columna «Fecha real» como en la Tabla 17. Revisa que el párrafo de Metodología siga siendo coherente.
2. **Fecha del Plan Maestro.** La Tabla 8 dice «Fecha de elaboración: 30 de noviembre de 2026», pero la Tabla 17 dice que la fecha real fue el 28/11/2026. Pon 28/11/2026 en la Tabla 8.
3. **Commit de la versión 1.0.2.** La Tabla 8 y la sección «Versión evaluada, despliegue y condiciones de acceso» dicen commit **566d8c4**, pero la Tabla 45 dice **3910b57**. Unifica y agrega una nota: «566d8c4 es el último commit con cambios en el código de la aplicación; los commits posteriores hasta 3910b57 solo agregan pruebas, configuración de herramientas y documentación» (coherente con la Tabla 24).
4. **DEF-008: cifras distintas.** La Tabla 42 y la Tabla 44 dicen «54 incidencias de accesibilidad»; la Tabla 33 da 48 reales (42 Web:InputWithoutLabelCheck + 6 Web:S6853), la Tabla 46 dice «42 campos» y la regresión dice «desaparecieron las 48». Usa **48 incidencias de accesibilidad** en las Tablas 42 y 44, y en la Tabla 46 di «48 incidencias (42 campos sin etiqueta y 6 etiquetas sin control)».
5. **Celdas truncadas en la Tabla 34.** CS-02 termina en «facturacion@clinica.test → /consultas HTTP 4» (faltan el resto y la sexta combinación) y CS-12 termina en «Ruta inexistente → HTTP 404 ·». Completa ambos textos con los datos de `resultados/seguridad.json`.
6. **Ruta de la API.** En «Verificación de conexiones» dice `GET /api/fhir/metadata` y en la Tabla 44 (DEF-005) dice `/api/fhir`. La ruta correcta es **`/api/v1/fhir/metadata`** y **`/api/v1/fhir`**.

## B. Referencias APA 7 (prioridad alta)

7. Toda referencia debe citarse en el texto y toda cita debe estar en la lista:
   - **Jellinek et al. (1988)**: citar donde se menciona el PSC-35 (Tabla 5 o texto del Módulo 1, y la Tabla 19 si aplica).
   - **Mosteller (1987)**: el texto dice solo «(Mosteller)»; cambiar a «(Mosteller, 1987)» en la Tabla 5 o en el texto de Clínica.
   - **HL7 International (2019)**: citar en la sección de APIs (Tabla 7 o el párrafo de interoperabilidad).
   - **Nager.Date (2026)**: citar en el texto o la nota de la Tabla 7.
   - **Laravel (2026)**: citar en Tecnologías (texto antes de la Tabla 4 o su nota).
   - **Pressman y Maxim (2020)**: no se cita en ninguna parte; citarlo (por ejemplo, en la introducción o en el enfoque de pruebas) o eliminarlo de la lista.
   - **Falta Brooke (1996)** para el cuestionario SUS: citarlo en la sección «Cuestionario SUS» y agregar: Brooke, J. (1996). SUS: A "quick and dirty" usability scale. En P. W. Jordan, B. Thomas, B. A. Weerdmeester y I. L. McClelland (Eds.), *Usability evaluation in industry* (pp. 189–194). Taylor & Francis.
   - Si se menciona el promedio de referencia de 68, citar y agregar: Sauro, J. (2011). *A practical guide to the System Usability Scale*. Measuring Usability LLC.
8. **OMS:** en la primera cita escribir «(Organización Mundial de la Salud [OMS], 2006)» para definir la abreviatura.

## C. Estructura y consistencia (prioridad media)

9. **Objetivos de prueba mal numerados:** aparecen 1, 1, 2, 3, 4, 5. Deben ser **1 a 6**, porque la Tabla 11 y la Tabla 51 usan los objetivos 1–6 (OBJ-1 a OBJ-6). Verifica que cada objetivo coincida con su OBJ en la Tabla 51.
10. **Guerrilla:** la Tabla 18 dice «Participantes externos» para G-01 a G-03, pero la Tabla 40 y su texto dicen que fue un recorrido del evaluador del equipo. Cambiar la Tabla 18 a «Evaluador del equipo (recorrido cronometrado)».
11. **SUS:**
    - Respondieron 4 de los 5 integrantes y no se explica quién falta (Edilmer). Agregar una línea con el motivo (por ejemplo: «el líder de pruebas no respondió para no sesgar el resultado, por haber diseñado el sistema») o agregar su respuesta y recalcular el promedio, la mediana y la desviación estándar.
    - En la Tabla 28, la celda «No ejecutadas» de la fila SUS dice «Usuarios externos»: poner «—» y explicarlo en la nota de la tabla.
12. **CS-03 «15 filas»:** el sistema tiene 20 pacientes de prueba (21 después de G-01). Aclarar en las Tablas 21 y 34: «15 filas en la primera página del listado paginado; la tabla conserva sus 20 registros».
13. **Tabla 50 (matriz módulos–casos):** CS-04 (XSS en errores de medicación) pertenece a **Farmacia** y CS-05 (archivo de laboratorio) a **Clínica**; están intercambiados.
14. **Dos pruebas de humo distintas:** la Tabla 26 (7 verificaciones manuales con el navegador) y SMK-01 a SMK-07 (Codeception) son pruebas diferentes, ambas de 7 casos. Agregar una frase en «Prueba de humo» que lo aclare.

## D. Detalles menores

15. Anexo C: dice «Las Tablas 53 a 55»; debe decir **53 a 56**.
16. La **Figura 81** (Bitácora de auditoría) no tiene su *Nota.*; agregar una nota con la fecha y «Datos ficticios».
17. **Carátula:** la guía del curso trae un modelo institucional que dice «TRABAJO DE SEGUNDA UNIDAD DEL CURSO PRUEBA Y CALIDAD DE SOFTWARE». La carátula actual dice «TRABAJO FINAL DEL CURSO…». Confirmar con el equipo cuál usar y seguir el modelo de la guía (incluye nombre del trabajo, curso, facultad, programa, integrantes con código en orden alfabético, docente y año).
18. La Tabla 14 menciona **Mozilla Firefox**, pero no se usó en ninguna prueba: quitarlo o indicar dónde se usó.
19. Al terminar, **actualizar todos los campos** (índice general, de tablas y de figuras) y verificar que los números de página coincidan y que el Resumen ejecutivo siga ocupando como máximo una página.
