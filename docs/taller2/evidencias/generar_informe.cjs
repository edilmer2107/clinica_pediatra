const fs = require('fs');
const { Document, Packer, Paragraph, TextRun, ImageRun, Table, TableRow, TableCell, WidthType, ShadingType, AlignmentType, HeadingLevel, PageBreak, BorderStyle, Footer, PageNumber, LevelFormat, VerticalAlign } = require('docx');
const EV = '/home/user/clinica_pediatra/docs/taller2/evidencias/';
const sz = require('child_process');
const F = 'Times New Roman';
let fig = 0, tab = 0;
const P = (t, o = {}) => new Paragraph({ alignment: o.align || AlignmentType.JUSTIFIED, spacing: { after: o.after ?? 120, line: 300 }, indent: o.indent, keepNext: o.keepNext, children: (Array.isArray(t) ? t : [t]).map(x => typeof x === 'string' ? new TextRun({ text: x, font: F, size: o.size || 24, bold: o.bold, italics: o.italics }) : x) });
const R = (text, o = {}) => new TextRun({ text, font: F, size: o.size || 24, ...o });
const H1 = t => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun({ text: t, font: F })] });
const H2 = t => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun({ text: t, font: F })] });
const bullet = t => new Paragraph({ numbering: { reference: 'b', level: 0 }, spacing: { after: 60, line: 300 }, children: (Array.isArray(t) ? t : [t]).map(x => typeof x === 'string' ? R(x) : x) });
const num = (t, ref) => new Paragraph({ numbering: { reference: ref, level: 0 }, spacing: { after: 40, line: 276 }, children: [R(t, { size: 20 })] });
const border = { style: BorderStyle.SINGLE, size: 4, color: '808080' };
const borders = { top: border, bottom: border, left: border, right: border };
function cell(content, w, o = {}) {
  const kids = (Array.isArray(content) ? content : [content]).map(c => typeof c === 'string' ? new Paragraph({ spacing: { after: 20 }, children: [R(c, { size: 20, bold: o.bold })] }) : c);
  return new TableCell({ width: { size: w, type: WidthType.DXA }, borders, shading: o.fill ? { type: ShadingType.CLEAR, fill: o.fill, color: 'auto' } : undefined, margins: { top: 60, bottom: 60, left: 100, right: 100 }, verticalAlign: VerticalAlign.TOP, columnSpan: o.span, children: kids });
}
function table(widths, rows, header = true) {
  const total = widths.reduce((a, b) => a + b, 0);
  return new Table({ width: { size: total, type: WidthType.DXA }, columnWidths: widths, rows: rows.map((r, i) => new TableRow({ tableHeader: header && i === 0, cantSplit: false, children: r.map((c, j) => cell(c, widths[j], { bold: header && i === 0, fill: header && i === 0 ? 'D9E2F3' : undefined })) })) });
}
function tcap(title) { tab++; return [P([R(`Tabla ${tab}`, { bold: true })], { after: 0, keepNext: true, align: AlignmentType.LEFT }), P([R(title, { italics: true })], { keepNext: true, align: AlignmentType.LEFT })]; }
function note(t) { return P([R('Nota. ', { italics: true, size: 20 }), R(t, { size: 20 })], { after: 200, align: AlignmentType.LEFT }); }
function figure(file, title, nota, maxW = 600) {
  fig++;
  const [w, h] = sz.execSync(`python3 -c "from PIL import Image;i=Image.open('${EV + file}');print(i.size[0],i.size[1])"`).toString().trim().split(' ').map(Number);
  let W = Math.min(maxW, w), H = Math.round(h * W / w);
  if (H > 560) { H = 560; W = Math.round(w * H / h); }
  return [
    P([R(`Figura ${fig}`, { bold: true })], { after: 0, keepNext: true, align: AlignmentType.LEFT }),
    P([R(title, { italics: true })], { keepNext: true, align: AlignmentType.LEFT }),
    new Paragraph({ alignment: AlignmentType.CENTER, keepNext: true, spacing: { after: 60 }, children: [new ImageRun({ type: 'png', data: fs.readFileSync(EV + file), transformation: { width: W, height: H }, altText: { title, description: title, name: file } })] }),
    note(nota),
  ];
}
const W2 = [2600, 6426];
function ficha(c) {
  const rows = [
    ['Identificador', c.id], ['Nombre del caso', c.nombre], ['Tipo de prueba', c.tipo], ['Módulo / requerimiento', c.req], ['Técnica de diseño', c.tecnica], ['Prioridad', c.prioridad], ['Rol / usuario de prueba', c.usuario], ['Precondiciones', c.pre], ['Datos de prueba', c.datos],
    ['Pasos', c.pasos.map((s, i) => num(s, 'p' + c.id))],
    ['Resultado esperado', c.esperado], ['Resultado obtenido', c.obtenido], ['Estado', [new Paragraph({ children: [R(c.estado, { size: 20, bold: true, color: c.estado.startsWith('Fallido') ? 'C00000' : '00703C' })] })]], ['Evidencia', c.evidencia], ['Defecto asociado', c.defecto], ['Fecha de ejecución / versión', c.fecha],
  ];
  return table(W2, rows.map(([k, v]) => [new Paragraph({ children: [R(k, { size: 20, bold: true })] }), Array.isArray(v) ? v : v]), false);
}

const casos = [
 {
  id: 'CP-01', nombre: 'Cálculo automático de percentiles y puntuación Z OMS con alertas por valores fuera de rango y cruce de percentiles', tipo: 'Funcional (caja negra), nivel de sistema', req: 'Módulo 1. Gestión de Pacientes Pediátricos — Cálculo Automatizado de Percentiles OMS', tecnica: 'Partición de equivalencia (clase inválida: Z < −2) y valores límite (Z = −2,00 en perímetro cefálico)', prioridad: 'Alta', usuario: 'Enfermería — enfermeria@clinica.test',
  pre: 'Paciente Isabella Rojas Gutiérrez (HC-000008, sexo femenino, 1 año 3 meses) registrada con mediciones previas normales (última: 8,69 kg; 76 cm; Z peso/edad −0,90). Sesión iniciada con el rol Enfermería.',
  datos: 'Fecha: 11/12/2026; peso: 7,20 kg; talla: 70,0 cm; perímetro cefálico: 43,0 cm (valores diseñados para caer por debajo de −2 DE).',
  pasos: ['Ingresar al sistema con el usuario de Enfermería.', 'Abrir Pacientes > Isabella Rojas Gutiérrez > pestaña Crecimiento (OMS).', 'Registrar la medición con los datos de prueba y pulsar el botón de registro.', 'Revisar el historial de mediciones y las alertas generadas.'],
  esperado: 'El sistema calcula, sin intervención del usuario, la edad exacta, el IMC, la puntuación Z y el percentil de cada indicador (peso/edad, talla/edad, PC/edad, IMC/edad). Muestra en rojo las alertas de valores fuera de rango (Z < −2) y de caída de dos o más líneas de percentil respecto a la medición anterior.',
  obtenido: 'Se calcularon Z peso/edad −2,51 (P0,6), Z talla/edad −2,89 (P0,2), Z PC/edad −2,00 (P2,3) y Z IMC/edad −0,97, con IMC 14,69. Se mostraron en rojo las alertas: «Bajo peso (Z = −2,51)», «Talla baja (Z = −2,89)», «Caída de 2 líneas de percentil en talla (Z −0,86 → −2,89)» y «Caída de 3 líneas de percentil en perímetro cefálico (Z 0,12 → −2)». La base de datos guardó la medición con tiene_alerta = verdadero.',
  estado: 'Aprobado', evidencia: 'Figuras 1 y 2', defecto: 'Ninguno', fecha: '11/12/2026 — versión 1.0.2',
 },
 {
  id: 'CP-02', nombre: 'Validación de dosis pediátrica (mg/kg/día) con bloqueo de la receta cuando la dosis excede el rango terapéutico', tipo: 'Funcional (caja negra) — validación de reglas de negocio', req: 'Módulo 2. Gestión Clínica y Consultas — Prescripción con Validación de Dosis Pediátrica', tecnica: 'Valores límite y partición de equivalencia (dosis válida 40–90 mg/kg/día; inválida > 90 mg/kg/día)', prioridad: 'Alta', usuario: 'Médico pediatra — medico@clinica.test',
  pre: 'Paciente Isabella Rojas Gutiérrez (8,69 kg; 76 cm). Amoxicilina 250 mg/5 mL registrada con rango pediátrico de 40 a 90 mg/kg/día. Consulta abierta (plantilla Lactante) con diagnóstico CIE-10 H66.9 Otitis media.',
  datos: 'Caso inválido: amoxicilina 150 mg/kg/día, c/8 h, 7 días, sin justificación. Caso válido: amoxicilina 80 mg/kg/día, c/8 h, 7 días.',
  pasos: ['Ingresar como médico y registrar la consulta (motivo, examen físico, diagnóstico H66.9).', 'En «Nueva receta electrónica», seleccionar amoxicilina, ingresar 150 mg/kg/día c/8 h × 7 días y pulsar «Calcular dosis y validar».', 'Pulsar «Emitir receta» sin escribir justificación.', 'Corregir la dosis a 80 mg/kg/día, volver a calcular y emitir la receta.'],
  esperado: 'Con 150 mg/kg/día el sistema calcula la dosis diaria y muestra la alerta «EXCEDE el máximo pediátrico de 90 mg/kg/día»; al intentar emitir sin justificación, bloquea la receta y no la guarda. Con 80 mg/kg/día calcula la dosis (695,2 mg/día; 231,733 mg por toma) sin alertas y emite la receta.',
  obtenido: 'Con 150 mg/kg/día se calculó 1 303,5 mg/día (434,5 mg por toma; 8,69 mL) y se mostró «⚠ Dosis de 150 mg/kg/día EXCEDE el máximo pediátrico de 90 mg/kg/día». Al emitir, el sistema respondió «Amoxicilina: Dosis de 150 mg/kg/día EXCEDE el máximo pediátrico de 90 mg/kg/día. Debe justificar la dosis para continuar.» y no se guardó ninguna receta (0 registros). Con 80 mg/kg/día se calculó 695,2 mg/día y 231,733 mg por toma (4,63 mL), sin alertas, y se emitió la receta RX-000031 (alerta_dosis = falso).',
  estado: 'Aprobado', evidencia: 'Figuras 3, 4, 5 y 6', defecto: 'Ninguno', fecha: '11/12/2026 — versión 1.0.2',
 },
 {
  id: 'CP-03', nombre: 'Dispensación con sugerencia FEFO y bloqueo de lotes vencidos', tipo: 'Funcional (caja negra) y negativa (manipulación del formulario)', req: 'Módulo 3. Farmacia e Inventario — Control de Lotes con FEFO y Alertas de Vencimiento; Dispensación Asociada a Receta', tecnica: 'Tabla de decisión (lote activo y vigente / lote vencido) y prueba negativa', prioridad: 'Alta', usuario: 'Farmacéutico — farmacia@clinica.test',
  pre: 'Receta RX-000031 (CP-02) en estado «emitida». Amoxicilina con dos lotes: L24-VENC01 (vencido el 26/11/2026, 8 unidades, estado activo) y L26-011 (vence 11/11/2027, 35 unidades).',
  datos: 'Receta RX-000031: 2 frascos de amoxicilina 250 mg/5 mL. Intento forzado: identificador del lote L24-VENC01 inyectado en el formulario.',
  pasos: ['Ingresar como farmacéutico y abrir Dispensación > receta RX-000031.', 'Revisar los lotes que ofrece el selector «Lote (sugerencia FEFO primero)».', 'Agregar al selector, desde las herramientas del navegador, el lote vencido L24-VENC01 y pulsar «Registrar dispensación».', 'Volver a abrir la receta y dispensar con el lote sugerido.'],
  esperado: 'El selector solo ofrece lotes vigentes, ordenados por fecha de vencimiento (FEFO), y marca el primero como sugerido. Si se fuerza el envío de un lote vencido, el servidor lo rechaza con un mensaje claro y no descuenta stock. La dispensación con el lote sugerido se registra y descuenta del lote correcto.',
  obtenido: 'El selector mostró solo «L26-011 · vence 11/11/2027 · stock 35 · Estante A-2 (FEFO)»; el lote vencido no se ofreció. El envío forzado fue rechazado con «El lote L24-VENC01 está vencido (26/11/2026).» y su stock siguió en 8 unidades. La dispensación DS-000028 se registró y descontó 2 unidades del lote L26-011.',
  estado: 'Aprobado', evidencia: 'Figuras 7, 8 y 9', defecto: 'Ninguno', fecha: '11/12/2026 — versión 1.0.2',
 },
 {
  id: 'CP-04', nombre: 'Restricción de acceso por roles y permisos granulares', tipo: 'No funcional — seguridad (control de acceso)', req: 'Módulo 4. Facturación y Administración — Roles y Permisos Granulares', tecnica: 'Tabla de decisión rol × recurso, con controles positivos', prioridad: 'Alta', usuario: 'Farmacéutico, Médico pediatra y Facturación',
  pre: 'Usuarios de prueba con los roles farmacéutico, médico y facturación. Paciente HC-000008 con ficha clínica registrada.',
  datos: 'URL /pacientes/8/ficha (edición de la ficha clínica), /farmacia/lotes/ingresar (ingreso de inventario), /consultas/nueva?patient_id=8 (registro clínico) y /cuentas (cargos y pagos).',
  pasos: ['Como farmacéutico, abrir la edición de la ficha clínica y enviar una petición PUT para modificarla.', 'Como médico, abrir el formulario de ingreso de lotes al inventario; como control positivo, abrir la ficha clínica.', 'Como facturación, abrir el registro de una consulta; como control positivo, abrir las cuentas de pacientes.', 'Anotar el código HTTP y la pantalla de cada intento.'],
  esperado: 'Farmacéutico: 403 al ver y al modificar la historia clínica. Médico: 403 al alterar el inventario y 200 en la ficha clínica. Facturación: 403 en el registro clínico y 200 en cargos y pagos.',
  obtenido: 'Farmacéutico: GET ficha 403 y PUT ficha 403. Médico: ingreso de lotes 403; ficha clínica 200. Facturación: nueva consulta 403; cuentas 200. Las denegaciones mostraron la página «403 Acceso denegado».',
  estado: 'Aprobado', evidencia: 'Figuras 10, 11, 12 y 13', defecto: 'Ninguno', fecha: '11/12/2026 — versión 1.0.2',
 },
 {
  id: 'CP-05', nombre: 'Conciliación de inventario: evaluación de la meta de consistencia superior al 99 %', tipo: 'Funcional (caja negra) — reporte de conciliación', req: 'Módulo 3. Farmacia e Inventario — Conciliación de Inventario (Stock Teórico vs. Físico), «margen de consistencia superior al 99 %»', tecnica: 'Análisis de valores límite (valor exacto del límite: 99,00 %)', prioridad: 'Media', usuario: 'Farmacéutico — farmacia@clinica.test',
  pre: 'Stock teórico total de 1 900 unidades en 49 lotes activos o en cuarentena (se ingresó un lote de paracetamol para obtener un total múltiplo de 100 y así un 99,00 % exacto).',
  datos: 'Conteo físico igual al teórico en 48 lotes; en el lote L26-091 (salbutamol) teórico 80 y físico 61 (diferencia −19). Consistencia esperada = (1 − 19 / 1 900) × 100 = 99,00 %.',
  pasos: ['Ingresar como farmacéutico y abrir Farmacia > Conciliación.', 'Pulsar «Iniciar nueva conciliación».', 'Registrar el conteo físico de los 49 lotes con los datos de prueba.', 'Pulsar «Cerrar conciliación» y revisar el indicador y el listado.'],
  esperado: 'Consistencia calculada = 99,00 %. Como el requisito exige un valor superior al 99 %, el sistema debe indicar que NO cumple la meta (indicador y etiqueta en rojo, meta «> 99 %»).',
  obtenido: 'Versión 1.0.2: la consistencia se calculó bien (99,00 %), pero el indicador se mostró en verde con la leyenda «meta ≥ 99 %» y el listado con etiqueta verde, es decir, el sistema la consideró conforme. Re-test en la versión 1.1.0: mismo 99,00 %, mostrado en rojo con la leyenda «meta > 99 %».',
  estado: 'Fallido en v1.0.2 — Aprobado en el re-test (v1.1.0)', evidencia: 'Figuras 14, 15 y 16', defecto: 'DEF-001 — comparación «≥ 99» en lugar de «> 99» (severidad media). Corregido en v1.1.0.', fecha: '11/12/2026 — versiones 1.0.2 y 1.1.0',
 },
];

const children = [];
// Carátula
children.push(new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 360 }, children: [new ImageRun({ type: 'jpg', data: fs.readFileSync('word/media/image1.jpeg'), transformation: { width: 380, height: 77 }, altText: { title: 'Logo UNTRM', description: 'Logo de la Universidad Nacional Toribio Rodríguez de Mendoza de Amazonas', name: 'logo' } })] }));
const C = (t, o = {}) => P([R(t, { bold: o.bold, size: o.size || 24 })], { align: AlignmentType.CENTER, after: o.after ?? 120 });
children.push(C('FACULTAD DE INGENIERÍA DE SISTEMAS Y MECÁNICA ELÉCTRICA', { bold: true }), C('ESCUELA PROFESIONAL DE INGENIERÍA DE SISTEMAS', { bold: true, after: 600 }),
  C('TALLER 2', { bold: true, size: 32 }), C('Diseño y ejecución de casos de prueba para la aplicación Clínica Pediátrica con Farmacia Integrada', { bold: true, size: 28, after: 600 }),
  C('CURSO', { bold: true, after: 0 }), C('Prueba y Calidad de Software', { after: 300 }),
  C('DOCENTE', { bold: true, after: 0 }), C('Mg. Luciano Llauce Valdera', { after: 300 }),
  C('INTEGRANTES', { bold: true, after: 60 }));
['Vasquez Narva, Edilmer Eli', 'Castillo Linares, José Alexis', 'Hernández Contreras, Abrahan Orlando', 'Vela Chappa, Jeferson', 'Núñez Sánchez, Billy Mark'].forEach(n => children.push(C(n, { after: 0 })));
children.push(C('', { after: 300 }), C('CICLO: VIII', { after: 600 }), C('Chachapoyas — Perú', { after: 0 }), C('2026', { after: 0 }), new Paragraph({ children: [new PageBreak()] }));

children.push(H1('1. Introducción'),
  P('El presente taller aplica un proceso sistemático de pruebas a la aplicación web «Clínica Pediátrica con Farmacia Integrada», construida por el equipo con Laravel 13 y PostgreSQL 16 a partir de los requerimientos funcionales del curso. Se diseñaron cinco casos de prueba de distintos tipos (funcionales, de reglas de negocio, negativos y de seguridad) que cubren cuatro de los cinco módulos del sistema. Para cada caso se registran el resultado esperado, el resultado obtenido, el estado (aprobado, fallido o no ejecutado), la evidencia y el defecto asociado.'),
  P('Las pruebas se ejecutaron el 11 de diciembre de 2026 sobre la versión 1.0.2 del sistema. El caso que falló se volvió a ejecutar (re-test) sobre la versión 1.1.0, que incluye la corrección del defecto. Todas las evidencias son capturas de pantalla reales del sistema; cada una muestra en la esquina inferior derecha el número de evidencia, el usuario, la URL y la fecha y hora de la captura.'),
  H1('2. Objetivos'),
  bullet('Diseñar cinco casos de prueba trazables a los requerimientos funcionales y no funcionales de la aplicación.'),
  bullet('Ejecutar los casos sobre el sistema y registrar el resultado obtenido con evidencias verificables.'),
  bullet('Registrar los defectos encontrados y verificar su corrección mediante re-test.'),
  H1('3. Alcance y entorno de prueba'),
  P('Los casos cubren los módulos de Pacientes Pediátricos, Clínica y Consultas, Farmacia e Inventario, y Facturación y Administración (roles y permisos). La Tabla 1 resume el entorno en el que se ejecutaron.'),
  ...tcap('Entorno de ejecución de las pruebas'),
  table([2800, 6226], [['Elemento', 'Detalle'], ['Sistema bajo prueba', 'Clínica Pediátrica con Farmacia Integrada, versión 1.0.2 (re-test en versión 1.1.0)'], ['Tecnología', 'Laravel 13, PHP 8.3, PostgreSQL 16, Blade, Tailwind CSS y Alpine.js'], ['Servidor', 'Servidor local de Laravel (php artisan serve), base de datos restablecida con migraciones y datos de demostración'], ['Navegador', 'Chromium, manejado con Playwright para repetir los pasos y tomar las capturas'], ['Datos', 'Datos ficticios de demostración (pacientes, tutores, usuarios, medicamentos y lotes)'], ['Fecha de ejecución', '11/12/2026']]),
  note('Los usuarios de prueba usan el dominio ficticio clinica.test. No se usaron datos reales de pacientes.'),
  H1('4. Diseño de los casos de prueba'),
  P('Los casos se diseñaron con técnicas de caja negra: partición de equivalencia, análisis de valores límite, tablas de decisión y pruebas negativas. La Tabla 2 presenta la matriz de trazabilidad y el resumen de resultados.'),
  ...tcap('Matriz de casos de prueba y resumen de resultados'),
  table([900, 2900, 1900, 1500, 1826], [['ID', 'Caso de prueba', 'Requerimiento', 'Tipo', 'Estado'], ...casos.map(c => [c.id, c.nombre, c.req.split(' — ')[1] || c.req, c.tipo.split(' (')[0].split(' — ')[0], c.estado])]),
  note('Cuatro casos aprobados y uno fallido en la versión 1.0.2; el caso fallido se aprobó en el re-test sobre la versión 1.1.0.'),
  new Paragraph({ children: [new PageBreak()] }),
  H1('5. Ejecución de los casos de prueba'),
);

const figs = {
 'CP-01': [['CP01_2_datos.png', 'CP-01: registro de la medición antropométrica con los datos de prueba', 'Pestaña Crecimiento (OMS) de la paciente HC-000008 con peso 7,20 kg, talla 70,0 cm y perímetro cefálico 43,0 cm, antes de registrar.'], ['CP01_4_tabla.png', 'CP-01: puntuaciones Z, percentiles y alertas calculadas por el sistema', 'La fila resaltada es la medición registrada. Las puntuaciones Z menores de −2 aparecen en rojo, y la columna Alertas muestra las alertas por rango y por cruce de percentiles.']],
 'CP-02': [['CP02_1_alerta.png', 'CP-02: alerta de dosis que excede el máximo pediátrico', 'Resultado de «Calcular dosis y validar» con amoxicilina 150 mg/kg/día.'], ['CP02_2_bloqueo.png', 'CP-02: bloqueo de la emisión de la receta sin justificación', 'El sistema rechaza la receta y exige justificar la dosis; no se guarda ningún registro.'], ['CP02_3_dosis_correcta.png', 'CP-02: cálculo con dosis dentro del rango terapéutico', 'Con 80 mg/kg/día el resultado aparece en verde y sin alertas.'], ['CP02_4_emitida.png', 'CP-02: receta emitida con dosis válida', 'Mensaje de confirmación «Receta RX-000031 emitida.»']],
 'CP-03': [['CP03_2_dispensacion.png', 'CP-03: lotes ofrecidos para dispensar la receta RX-000031', 'El selector solo ofrece el lote vigente L26-011, marcado como sugerencia FEFO; el lote vencido L24-VENC01 no aparece.'], ['CP03_3_lote_vencido_rechazado.png', 'CP-03: rechazo del lote vencido enviado a la fuerza', 'Tras inyectar el lote L24-VENC01 en el formulario, el servidor responde «El lote L24-VENC01 está vencido (26/11/2026).»'], ['CP03_4_dispensada.png', 'CP-03: dispensación registrada con el lote sugerido', 'Dispensación DS-000028 con 2 unidades del lote L26-011.']],
 'CP-04': [['CP04_1_farmaceutico_ficha.png', 'CP-04: el farmacéutico no puede acceder a la ficha clínica', 'Respuesta 403 en /pacientes/8/ficha para el usuario farmacia@clinica.test.'], ['CP04_3_medico_inventario.png', 'CP-04: el médico no puede ingresar lotes al inventario', 'Respuesta 403 en /farmacia/lotes/ingresar para el usuario medico@clinica.test.'], ['CP04_4_facturacion_consulta.png', 'CP-04: facturación no puede registrar consultas', 'Respuesta 403 en /consultas/nueva para el usuario facturacion@clinica.test.'], ['CP04_5_facturacion_cuentas.png', 'CP-04: control positivo, facturación sí visualiza cargos y pagos', 'El mismo usuario accede a Cuentas de pacientes (respuesta 200); su menú no muestra las opciones de Consultas, Farmacia ni Administración.']],
 'CP-05': [['CP05_1_resultado.png', 'CP-05: conciliación cerrada con 99,00 % en la versión 1.0.2', 'El indicador aparece en verde con la leyenda «meta ≥ 99 %», aunque el requisito exige un valor superior al 99 %.'], ['CP05_3_listado.png', 'CP-05: listado de conciliaciones en la versión 1.0.2', 'La conciliación #1 con 99,00 % aparece con etiqueta verde (conforme).'], ['v110_CP05_1_resultado.png', 'CP-05: re-test en la versión 1.1.0', 'Con los mismos datos, el indicador de 99,00 % aparece en rojo con la leyenda «meta > 99 %» (no conforme). Ver la versión en la parte inferior del menú lateral.']],
};
casos.forEach((c, i) => {
  children.push(H2(`5.${i + 1} ${c.id}: ${c.nombre}`));
  children.push(P(`La Tabla ${tab + 1} presenta la ficha del caso ${c.id} y ${c.evidencia.replace('Figuras', 'las Figuras').replace(/ y (\d+)$/, ' y $1')} muestran su evidencia de ejecución.`));
  children.push(...tcap(`Ficha del caso de prueba ${c.id}`), ficha(c), note(`Resultado de la ejecución del ${c.fecha.split(' — ')[0]}.`));
  figs[c.id].forEach(([f, t, n]) => children.push(...figure(f, t, n)));
  children.push(new Paragraph({ children: [new PageBreak()] }));
});

children.push(H1('6. Registro de defectos'),
  P('La Tabla 8 registra el defecto encontrado durante la ejecución.'),
  ...tcap('Registro de defectos'),
  table([1000, 1300, 3926, 1000, 1800], [['ID', 'Caso', 'Descripción', 'Severidad', 'Estado'], ['DEF-001', 'CP-05', 'Una consistencia de inventario de exactamente 99,00 % se marca como conforme. El requisito exige un margen superior al 99 %, pero la vista compara con «≥ 99» en lugar de «> 99». Afecta el indicador de la conciliación y la etiqueta del listado. Pasos para reproducir: ver CP-05.', 'Media', 'Corregido en v1.1.0 y verificado por re-test (11/12/2026)']]),
  note('Corrección aplicada en v1.1.0: método ConciliacionService::cumpleMeta(), que usa la comparación estricta «> 99», y leyenda «meta > 99 %» en las vistas.'),
  H1('7. Resumen de resultados'),
  ...tcap('Resumen de la ejecución'),
  table([4513, 4513], [['Indicador', 'Valor'], ['Casos diseñados', '5'], ['Casos ejecutados', '5 (100 %)'], ['Aprobados en la versión 1.0.2', '4 (80 %)'], ['Fallidos en la versión 1.0.2', '1 (20 %): CP-05'], ['No ejecutados', '0'], ['Defectos registrados', '1 (DEF-001, severidad media)'], ['Aprobados tras el re-test (versión 1.1.0)', '5 (100 %)']]),
  note('Porcentajes calculados sobre los cinco casos diseñados.'),
  H1('8. Conclusiones'),
  bullet('Se diseñaron y ejecutaron cinco casos de prueba trazables a los requerimientos, con técnicas de partición de equivalencia, valores límite, tablas de decisión y pruebas negativas.'),
  bullet('Las reglas críticas para la seguridad del paciente funcionan: el cálculo de percentiles y alertas OMS, el bloqueo de dosis fuera de rango, el bloqueo de lotes vencidos (incluso si se manipula el formulario) y el control de acceso por roles.'),
  bullet('La prueba de valor límite del CP-05 detectó el defecto DEF-001: el sistema aceptaba un 99,00 % de consistencia cuando el requisito exige más del 99 %. El defecto se corrigió en la versión 1.1.0 y el re-test lo confirmó.'),
  bullet('El taller muestra que probar los valores exactos de los límites detecta errores de comparación que no aparecen con valores típicos.'),
  H1('Referencias'),
  ...[
    'International Organization for Standardization. (2013). ISO/IEC/IEEE 29119-3:2013. Software and systems engineering — Software testing — Part 3: Test documentation. ISO.',
    'International Software Testing Qualifications Board. (2023). Certified Tester Foundation Level syllabus (versión 4.0). ISTQB.',
    'Myers, G. J., Sandler, C., y Badgett, T. (2011). The art of software testing (3.ª ed.). John Wiley & Sons.',
    'Organización Mundial de la Salud. (2006). WHO child growth standards: Length/height-for-age, weight-for-age, weight-for-length, weight-for-height and body mass index-for-age. OMS.',
  ].map(t => new Paragraph({ indent: { left: 720, hanging: 720 }, spacing: { after: 120, line: 300 }, children: [R(t)] })),
);

const doc = new Document({
  creator: 'Equipo del curso Prueba y Calidad de Software', title: 'Taller 2 — Casos de prueba', language: 'es-PE',
  styles: { default: { document: { run: { font: F, size: 24, language: { value: 'es-PE' } } },
    heading1: { run: { font: F, size: 28, bold: true }, paragraph: { spacing: { before: 240, after: 120 }, keepNext: true } },
    heading2: { run: { font: F, size: 24, bold: true }, paragraph: { spacing: { before: 200, after: 120 }, keepNext: true } } } },
  numbering: { config: [{ reference: 'b', levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } }] },
    ...casos.map(c => ({ reference: 'p' + c.id, levels: [{ level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 360, hanging: 300 } } } }] }))] },
  sections: [{ properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 } }, titlePage: true },
    footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ children: [PageNumber.CURRENT], font: F, size: 20 })] })] }) },
    children }],
});
Packer.toBuffer(doc).then(b => { fs.writeFileSync('/home/user/clinica_pediatra/docs/taller2/Taller_2_Casos_de_Prueba.docx', b); console.log('ok', fig, tab); });
