const fs = require('fs');
const { execSync } = require('child_process');
const { Document, Packer, Paragraph, TextRun, ImageRun, Table, TableRow, TableCell, WidthType, ShadingType, AlignmentType, HeadingLevel, PageBreak, BorderStyle, Header, PageNumber, LevelFormat, VerticalAlign, TabStopType, LineRuleType } = require('docx');
const src = fs.readFileSync(__dirname + '/gen.cjs', 'utf8');
const casos = eval(src.slice(src.indexOf('const casos = [') + 'const casos = '.length, src.indexOf('];\n\nconst children') + 1));
const figs = eval('(' + src.slice(src.indexOf('const figs = {') + 'const figs = '.length, src.indexOf('};\ncasos.forEach') + 1) + ')');
const EV = '/home/user/clinica_pediatra/docs/taller2/evidencias/';
const OUT = process.argv[2] || '/home/user/clinica_pediatra/docs/taller2/Taller_2_Casos_de_Prueba.docx';
const PAGES = fs.existsSync(__dirname + '/pages.json') ? JSON.parse(fs.readFileSync(__dirname + '/pages.json')) : {};
const F = 'Times New Roman', TW = 9026; // ancho útil A4 con márgenes de 2,54 cm
const DOUBLE = 480;
let fig = 0, tab = 0;
const toc = []; // {kind, text, key}

const R = (text, o = {}) => new TextRun({ text, font: F, size: o.size || 24, bold: o.bold, italics: o.italics, color: o.color });
const runs = (t, o) => (Array.isArray(t) ? t : [t]).map(x => typeof x === 'string' ? R(x, o) : x);
// Párrafo APA: alineado a la izquierda, doble espacio, sangría de primera línea 1,27 cm
const P = (t, o = {}) => new Paragraph({ alignment: o.align || AlignmentType.LEFT, spacing: { before: 0, after: 0, line: o.line || DOUBLE }, indent: o.noIndent ? undefined : { firstLine: 720 }, keepNext: o.keepNext, children: runs(t, o) });
function H(level, text) {
  toc.push({ kind: 'h' + level, text });
  return new Paragraph({ heading: level === 1 ? HeadingLevel.HEADING_1 : level === 2 ? HeadingLevel.HEADING_2 : HeadingLevel.HEADING_3, children: [new TextRun({ text, font: F })] });
}
const bullet = t => new Paragraph({ numbering: { reference: 'b', level: 0 }, spacing: { before: 0, after: 0, line: DOUBLE }, children: runs(t) });
const pb = () => new Paragraph({ children: [new PageBreak()] });
const none = { style: BorderStyle.NONE, size: 0, color: 'FFFFFF' };
const rule = (sz = 4) => ({ style: BorderStyle.SINGLE, size: sz, color: '000000' });
function cell(content, w, o = {}) {
  const kids = (Array.isArray(content) ? content : [content]).map(c => typeof c === 'string' ? new Paragraph({ spacing: { before: 0, after: 0, line: 240 }, children: [R(c, { size: 20, bold: o.bold })] }) : c);
  return new TableCell({ width: { size: w, type: WidthType.DXA }, borders: { left: none, right: none, top: o.top || none, bottom: o.bottom || none }, shading: o.fill ? { type: ShadingType.CLEAR, fill: o.fill, color: 'auto' } : undefined, margins: { top: 70, bottom: 70, left: 100, right: 100 }, verticalAlign: VerticalAlign.TOP, children: kids });
}
// Tabla APA: sin líneas verticales; líneas horizontales en el borde superior, bajo el encabezado y al final
function table(widths, rows, { header = true, rowRules = false } = {}) {
  const total = widths.reduce((a, b) => a + b, 0), n = rows.length;
  return new Table({ width: { size: total, type: WidthType.DXA }, columnWidths: widths, rows: rows.map((r, i) => new TableRow({ tableHeader: header && i === 0, children: r.map((c, j) => cell(c, widths[j], {
    bold: header && i === 0,
    top: i === 0 ? rule(8) : undefined,
    bottom: i === n - 1 ? rule(8) : (header && i === 0) ? rule(6) : rowRules ? { style: BorderStyle.SINGLE, size: 2, color: 'BFBFBF' } : undefined,
  })) })) });
}
function tcap(title) { tab++; toc.push({ kind: 'tab', text: `Tabla ${tab}. ${title}`, key: `Tabla ${tab}` }); return [P([R(`Tabla ${tab}`, { bold: true })], { noIndent: true, keepNext: true }), P([R(title, { italics: true })], { noIndent: true, keepNext: true })]; }
const note = t => P([R('Nota. ', { italics: true }), ...runs(t)], { noIndent: true });
const gap = () => new Paragraph({ spacing: { before: 0, after: 0, line: 240 }, children: [] });
function figure(file, title, nota) {
  fig++; toc.push({ kind: 'fig', text: `Figura ${fig}. ${title}`, key: `Figura ${fig}` });
  const [w, h] = execSync(`python3 -c "from PIL import Image;i=Image.open('${EV + file}');print(i.size[0],i.size[1])"`).toString().trim().split(' ').map(Number);
  let W = Math.min(540, w), Hh = Math.round(h * W / w);
  if (Hh > 420) { Hh = 420; W = Math.round(w * Hh / h); }
  return [
    P([R(`Figura ${fig}`, { bold: true })], { noIndent: true, keepNext: true }),
    P([R(title, { italics: true })], { noIndent: true, keepNext: true }),
    new Paragraph({ alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 0, after: 0, line: 240, lineRule: LineRuleType.AUTO }, children: [new ImageRun({ type: 'png', data: fs.readFileSync(EV + file), transformation: { width: W, height: Hh }, altText: { title, description: title, name: file } })] }),
    note(nota), gap(),
  ];
}
function ficha(c) {
  const steps = c.pasos.map((s, i) => new Paragraph({ numbering: { reference: 'p' + c.id, level: 0 }, spacing: { before: 0, after: 20, line: 240 }, children: [R(s, { size: 20 })] }));
  const rows = [['Campo', 'Descripción'],
    ['Identificador', c.id], ['Nombre del caso', c.nombre], ['Tipo de prueba', c.tipo], ['Módulo / requerimiento', c.req], ['Técnica de diseño', c.tecnica], ['Prioridad', c.prioridad], ['Rol / usuario de prueba', c.usuario], ['Precondiciones', c.pre], ['Datos de prueba', c.datos],
    ['Pasos', steps], ['Resultado esperado', c.esperado], ['Resultado obtenido', c.obtenido],
    ['Estado', [new Paragraph({ spacing: { line: 240 }, children: [R(c.estado, { size: 20, bold: true, color: c.estado.startsWith('Fallido') ? 'C00000' : '00703C' })] })]],
    ['Evidencia', c.evidencia], ['Defecto asociado', c.defecto], ['Fecha de ejecución / versión', c.fecha]];
  return table([2500, TW - 2500], rows.map(([k, v], i) => [i === 0 ? k : new Paragraph({ spacing: { line: 240 }, children: [R(k, { size: 20, bold: true })] }), v]), { rowRules: true });
}

// ---------- Carátula (se conserva el diseño del equipo) ----------
const cover = [];
const C = (t, o = {}) => new Paragraph({ alignment: AlignmentType.CENTER, spacing: { before: o.before || 0, after: o.after ?? 0, line: 276 }, children: [R(t, { bold: o.bold, size: o.size || 24 })] });
cover.push(C('FACULTAD DE INGENIERÍA DE SISTEMAS Y MECÁNICA ELÉCTRICA', { bold: true, after: 120 }), C('ESCUELA PROFESIONAL DE INGENIERÍA DE SISTEMAS', { bold: true, after: 360 }),
  new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 480, line: 240, lineRule: LineRuleType.AUTO }, children: [new ImageRun({ type: 'jpg', data: fs.readFileSync(__dirname + '/escudo.jpeg'), transformation: { width: 177, height: 170 }, altText: { title: 'Escudo UNTRM', description: 'Escudo de la Universidad Nacional Toribio Rodríguez de Mendoza de Amazonas', name: 'escudo' } })] }),
  C('TALLER 2', { bold: true, size: 32, after: 160 }), C('Diseño y ejecución de casos de prueba para la aplicación', { bold: true, size: 28 }), C('Clínica Pediátrica con Farmacia Integrada', { bold: true, size: 28, after: 600 }),
  C('CURSO', { bold: true }), C('Prueba y Calidad de Software', { after: 280 }),
  C('DOCENTE', { bold: true }), C('Mg. Luciano Llauce Valdera', { after: 280 }),
  C('INTEGRANTES', { bold: true, after: 60 }));
['Vasquez Narva, Edilmer Eli', 'Castillo Linares, José Alexis', 'Hernández Contreras, Abrahan Orlando', 'Vela Chappa, Jeferson', 'Núñez Sánchez, Billy Mark'].forEach(n => cover.push(C(n)));
cover.push(C('CICLO: VIII', { before: 480, after: 600 }), C('Bagua-Perú', { bold: true }), C('2026', { bold: true }), pb());

// ---------- Cuerpo ----------
const body = [];
body.push(H(1, 'Introducción'),
  P('El presente taller aplica un proceso sistemático de pruebas a la aplicación web «Clínica Pediátrica con Farmacia Integrada», construida por el equipo con Laravel 13 y PostgreSQL 16 a partir de los requerimientos funcionales del curso. Se diseñaron cinco casos de prueba de distintos tipos (funcionales, de reglas de negocio, negativos y de seguridad) que cubren cuatro de los cinco módulos del sistema.'),
  P('La documentación de cada caso sigue la estructura de especificación de casos de prueba propuesta por la norma ISO/IEC/IEEE 29119-3 (International Organization for Standardization [ISO], 2021): identificador, precondiciones, datos de entrada, pasos, resultado esperado, resultado obtenido, estado, evidencia y defecto asociado. Los casos se diseñaron con técnicas de caja negra descritas por el International Software Testing Qualifications Board (ISTQB, 2023) y por Myers et al. (2011).'),
  P('Las pruebas se ejecutaron el 11 de diciembre de 2026 sobre la versión 1.0.2 del sistema; el caso que falló se volvió a ejecutar (re-test) sobre la versión 1.1.0, que incluye la corrección del defecto. Todas las evidencias son capturas de pantalla reales del sistema; cada una muestra, en la esquina inferior derecha, el número de evidencia, el usuario, la URL y la fecha y hora de la captura.'),
  H(1, 'Objetivos'),
  H(2, 'Objetivo general'),
  P('Evaluar, mediante evidencias verificables, el comportamiento de funcionalidades críticas y atributos de calidad de la aplicación Clínica Pediátrica con Farmacia Integrada a través del diseño y la ejecución de cinco casos de prueba.'),
  H(2, 'Objetivos específicos'),
  bullet('Diseñar cinco casos de prueba trazables a los requerimientos funcionales y no funcionales de la aplicación.'),
  bullet('Ejecutar los casos sobre el sistema y registrar el resultado obtenido con evidencias verificables.'),
  bullet('Registrar los defectos encontrados y verificar su corrección mediante re-test.'),
  H(1, 'Alcance y entorno de prueba'),
  P('Los casos cubren los módulos de Pacientes Pediátricos, Clínica y Consultas, Farmacia e Inventario, y Facturación y Administración (roles y permisos). La Tabla 1 resume el entorno en el que se ejecutaron; la navegación y las capturas se automatizaron con Playwright (Microsoft, s.f.) para que los pasos sean repetibles.'),
  ...tcap('Entorno de ejecución de las pruebas'),
  table([2600, TW - 2600], [['Elemento', 'Detalle'], ['Sistema bajo prueba', 'Clínica Pediátrica con Farmacia Integrada, versión 1.0.2 (re-test en la versión 1.1.0)'], ['Tecnología', 'Laravel 13, PHP 8.3, PostgreSQL 16, Blade, Tailwind CSS y Alpine.js (Laravel, s.f.)'], ['Servidor', 'Servidor local de Laravel (php artisan serve); base de datos restablecida con migraciones y datos de demostración antes de la ejecución'], ['Navegador', 'Chromium, controlado con Playwright para repetir los pasos y tomar las capturas'], ['Datos', 'Datos ficticios de demostración (pacientes, tutores, usuarios, medicamentos y lotes)'], ['Fecha de ejecución', '11/12/2026']]),
  note('Los usuarios de prueba usan el dominio ficticio clinica.test. No se usaron datos reales de pacientes.'), gap(),
  H(1, 'Diseño de los casos de prueba'),
  P('Los casos se diseñaron con técnicas de caja negra: partición de equivalencia, análisis de valores límite, tablas de decisión y pruebas negativas (ISTQB, 2023; Myers et al., 2011). Se priorizaron las reglas cuyo fallo afectaría la seguridad del paciente (crecimiento, dosis y medicamentos vencidos) o la confidencialidad de la información (permisos por rol). La Tabla 2 presenta la matriz de trazabilidad y el resumen de resultados.'),
  ...tcap('Matriz de casos de prueba y resumen de resultados'),
  table([800, 3000, 2226, 1400, 1600], [['ID', 'Caso de prueba', 'Requerimiento', 'Tipo', 'Estado'], ...casos.map(c => [c.id, c.nombre, c.req.split(' — ')[1] || c.req, c.tipo.split(' (')[0].split(' — ')[0], c.estado])], { rowRules: true }),
  note('Cuatro casos aprobados y uno fallido en la versión 1.0.2; el caso fallido se aprobó en el re-test sobre la versión 1.1.0.'), pb(),
  H(1, 'Ejecución de los casos de prueba'),
  P('En esta sección se presenta, para cada caso, su ficha de especificación y ejecución, seguida de las figuras que evidencian el resultado obtenido.'),
);
casos.forEach((c, i) => {
  if (c.id === 'CP-01') c.pre = c.pre; // sin cambios
  body.push(H(2, `${c.id}: ${c.nombre}`));
  const evid = c.evidencia.replace('Figuras ', '');
  body.push(P(`La Tabla ${tab + 1} presenta la ficha del caso ${c.id} y las Figuras ${evid} muestran su evidencia de ejecución.` + (c.id === 'CP-01' ? ' Los valores de referencia corresponden a los patrones de crecimiento infantil de la Organización Mundial de la Salud (OMS, 2006).' : '')));
  body.push(...tcap(`Ficha del caso de prueba ${c.id}`), ficha(c), note(`Resultado de la ejecución del ${c.fecha.split(' — ')[0]}.`), gap());
  figs[c.id].forEach(([f, t, n]) => body.push(...figure(f, t, n)));
  body.push(pb());
});
body.push(H(1, 'Registro de defectos'),
  P('La Tabla 8 registra el defecto encontrado durante la ejecución, con su severidad y el resultado de la verificación posterior.'),
  ...tcap('Registro de defectos'),
  table([1000, 900, 3926, 1100, 2100], [['ID', 'Caso', 'Descripción', 'Severidad', 'Estado'], ['DEF-001', 'CP-05', 'Una consistencia de inventario de exactamente 99,00 % se marca como conforme. El requisito exige un margen superior al 99 %, pero la vista compara con «≥ 99» en lugar de «> 99». Afecta al indicador de la conciliación y a la etiqueta del listado. Pasos para reproducir: ver CP-05.', 'Media', 'Corregido en v1.1.0 y verificado por re-test (11/12/2026)']]),
  note('Corrección aplicada en v1.1.0: método ConciliacionService::cumpleMeta(), que usa la comparación estricta «> 99», y leyenda «meta > 99 %» en las vistas.'), gap(),
  H(1, 'Resumen de resultados'),
  P('La Tabla 9 resume los indicadores de la ejecución de los casos de prueba.'),
  ...tcap('Resumen de la ejecución'),
  table([5000, TW - 5000], [['Indicador', 'Valor'], ['Casos diseñados', '5'], ['Casos ejecutados', '5 (100 %)'], ['Aprobados en la versión 1.0.2', '4 (80 %)'], ['Fallidos en la versión 1.0.2', '1 (20 %): CP-05'], ['No ejecutados', '0'], ['Defectos registrados', '1 (DEF-001, severidad media)'], ['Aprobados tras el re-test (versión 1.1.0)', '5 (100 %)']], { rowRules: true }),
  note('Porcentajes calculados sobre los cinco casos diseñados.'), gap(),
  H(1, 'Conclusiones'),
  bullet('Se diseñaron y ejecutaron cinco casos de prueba trazables a los requerimientos, con técnicas de partición de equivalencia, valores límite, tablas de decisión y pruebas negativas.'),
  bullet('Las reglas críticas para la seguridad del paciente funcionan correctamente: el cálculo de percentiles y alertas OMS, el bloqueo de dosis fuera de rango, el bloqueo de lotes vencidos (incluso si se manipula el formulario) y el control de acceso por roles.'),
  bullet('La prueba de valor límite del CP-05 detectó el defecto DEF-001: el sistema aceptaba un 99,00 % de consistencia cuando el requisito exige más del 99 %. El defecto se corrigió en la versión 1.1.0 y el re-test lo confirmó.'),
  bullet('Probar los valores exactos de los límites permite detectar errores de comparación que no aparecen con valores típicos, como señalan Myers et al. (2011).'),
  pb(),
  H(1, 'Referencias'),
);
const refs = [
  [['International Organization for Standardization. (2021). '], ['ISO/IEC/IEEE 29119-3:2021. Software and systems engineering — Software testing — Part 3: Test documentation', 1], ['. https://www.iso.org/standard/79429.html']],
  [['International Software Testing Qualifications Board. (2023). '], ['Certified Tester Foundation Level (CTFL) syllabus', 1], [' (versión 4.0). https://www.istqb.org/certifications/certified-tester-foundation-level-ctfl-v4-0/']],
  [['Laravel. (s.f.). '], ['Laravel documentation', 1], ['. Recuperado el 11 de diciembre de 2026 de https://laravel.com/docs']],
  [['Microsoft. (s.f.). '], ['Playwright documentation', 1], ['. Recuperado el 11 de diciembre de 2026 de https://playwright.dev/docs/intro']],
  [['Myers, G. J., Sandler, C. y Badgett, T. (2011). '], ['The art of software testing', 1], [' (3.ª ed.). John Wiley & Sons.']],
  [['Organización Mundial de la Salud. (2006). '], ['WHO child growth standards: Length/height-for-age, weight-for-age, weight-for-length, weight-for-height and body mass index-for-age: Methods and development', 1], ['. https://www.who.int/publications/i/item/924154693X']],
];
refs.forEach(r => body.push(new Paragraph({ indent: { left: 720, hanging: 720 }, spacing: { before: 0, after: 0, line: DOUBLE }, children: r.map(([t, it]) => R(t, { italics: !!it })) })));
body.push(pb(), H(1, 'Anexos'), H(2, 'Anexo A. Correspondencia con la lista de cotejo'),
  P('La Tabla 10 indica en qué parte del informe se encuentra cada criterio de la lista de cotejo del Taller 2.'),
  ...tcap('Ubicación de los criterios de la lista de cotejo'),
  table([700, 4300, 4026], [['N.°', 'Criterio', 'Ubicación en el informe'],
    ...casos.flatMap((c, i) => [[String(2 * i + 1), `Cumple los requisitos planteados en el caso de prueba ${i + 1}`, `Tabla ${3 + i} (ficha ${c.id})`], [String(2 * i + 2), `Presenta pruebas de la ejecución del caso ${i + 1}`, c.evidencia]])], { rowRules: true }),
  note('Los criterios se transcriben de la lista de cotejo del Taller 2.'), gap(),
  H(2, 'Anexo B. Repositorio y evidencias'),
  P('El código fuente del sistema, las capturas originales en tamaño completo, el script de ejecución (run.cjs) y los resultados en formato JSON se encuentran en el repositorio del proyecto: https://github.com/edilmer2107/clinica_pediatra, carpeta docs/taller2.'),
);

// ---------- Índices (dos pasadas: los números de página vienen de pages.json) ----------
const tocBlock = [];
const T = (title) => new Paragraph({ alignment: AlignmentType.CENTER, spacing: { before: 0, after: 240, line: DOUBLE }, children: [R(title, { bold: true })] });
const entry = (text, page, indent = 0, bold = false) => new Paragraph({ tabStops: [{ type: TabStopType.RIGHT, position: TW, leader: 'dot' }], indent: { left: indent, right: 400, hanging: indent ? 0 : 0 }, spacing: { before: 0, after: 80, line: 300 }, children: [R(text, { bold }), R('\t' + (page ?? '?'), { bold })] });
function buildIndices() {
  const pg = k => PAGES[k];
  tocBlock.push(T('Índice'));
  toc.filter(e => e.kind[0] === 'h').forEach(e => tocBlock.push(entry(e.text, pg(e.text), e.kind === 'h2' ? 480 : 0, e.kind === 'h1')));
  tocBlock.push(pb(), T('Índice de tablas'));
  toc.filter(e => e.kind === 'tab').forEach(e => tocBlock.push(entry(e.text, pg(e.key))));
  tocBlock.push(pb(), T('Índice de figuras'));
  toc.filter(e => e.kind === 'fig').forEach(e => tocBlock.push(entry(e.text, pg(e.key))));
  tocBlock.push(pb());
}
buildIndices();
fs.writeFileSync(__dirname + '/toc.json', JSON.stringify(toc));

const doc = new Document({
  creator: 'Equipo del curso Prueba y Calidad de Software', title: 'Taller 2 — Diseño y ejecución de casos de prueba', language: 'es-PE',
  styles: { default: { document: { run: { font: F, size: 24, language: { value: 'es-PE' } }, paragraph: { spacing: { line: DOUBLE, lineRule: LineRuleType.AUTO } } },
    heading1: { run: { font: F, size: 24, bold: true, color: '000000' }, paragraph: { alignment: AlignmentType.CENTER, spacing: { before: 240, after: 240, line: DOUBLE }, keepNext: true, outlineLevel: 0 } },
    heading2: { run: { font: F, size: 24, bold: true, color: '000000' }, paragraph: { alignment: AlignmentType.LEFT, spacing: { before: 120, after: 120, line: DOUBLE }, keepNext: true, outlineLevel: 1 } },
    heading3: { run: { font: F, size: 24, bold: true, italics: true, color: '000000' }, paragraph: { spacing: { before: 0, after: 0, line: DOUBLE }, keepNext: true, outlineLevel: 2 } } } },
  numbering: { config: [{ reference: 'b', levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 1080, hanging: 360 } } } }] },
    ...casos.map(c => ({ reference: 'p' + c.id, levels: [{ level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 340, hanging: 300 } } } }] }))] },
  sections: [{ properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440, header: 708 } }, titlePage: true },
    headers: { default: new Header({ children: [new Paragraph({ alignment: AlignmentType.RIGHT, children: [new TextRun({ children: [PageNumber.CURRENT], font: F, size: 24 })] })] }), first: new Header({ children: [new Paragraph({ children: [] })] }) },
    children: [...cover, ...tocBlock, ...body] }],
});
Packer.toBuffer(doc).then(b => { fs.writeFileSync(OUT, b); console.log('ok', fig, tab, toc.length); });
