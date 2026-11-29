{{-- Contenido del manual de usuario. $pdf = true en la versión descargable. --}}
@php
    $img = fn ($f) => ($pdf ?? false) ? public_path('manual/'.$f.'.jpg') : asset('manual/'.$f.'.jpg');
    $secciones = [
        'introduccion' => '1. Introducción',
        'acceso' => '2. Acceso al sistema y roles',
        'navegacion' => '3. Panel principal y navegación',
        'pacientes' => '4. Módulo 1: Pacientes pediátricos',
        'clinica' => '5. Módulo 2: Citas, consultas, recetas y laboratorio',
        'farmacia' => '6. Módulo 3: Farmacia e inventario',
        'facturacion' => '7. Módulo 4: Facturación y administración',
        'portal' => '8. Módulo 5: Portal de tutores',
        'notificaciones' => '9. Notificaciones por correo y SMS',
        'reportes' => '10. Reportes y exportación',
        'fhir' => '11. Interoperabilidad HL7 FHIR y API REST',
        'pagos' => '11-A. Pago en línea (tarjeta y Yape)',
        'faq' => '12. Mensajes frecuentes y solución de problemas',
    ];
@endphp

<div class="manual">
<h1>Manual de usuario</h1>
<p class="sub">Sistema Web para Clínica Pediátrica con Farmacia Integrada · Versión {{ config('clinica.version') }}</p>

<div class="indice">
    <h2>Contenido</h2>
    <ul style="list-style:none;margin-left:0">@foreach ($secciones as $id => $titulo)<li><a href="#{{ $id }}">{{ $titulo }}</a></li>@endforeach</ul>
</div>

<h2 id="introduccion">1. Introducción</h2>
<p>El sistema integra en una sola aplicación web la atención de pacientes pediátricos, la farmacia, la facturación y la comunicación con las familias. Funciona desde cualquier navegador moderno (Google Chrome, Mozilla Firefox o Microsoft Edge) en computadora, tableta o celular, sin instalar programas.</p>
<p>Cada persona ingresa con su propia cuenta y solo ve las opciones de su rol. Las operaciones sensibles (dispensación de controlados, cambios en recetas, anulación de comprobantes, accesos) quedan registradas en una bitácora de auditoría que no se puede modificar.</p>
<div class="aviso">Los datos cargados en el entorno de pruebas son <strong>ficticios</strong>. No registre información real de pacientes en este entorno.</div>

<h2 id="acceso">2. Acceso al sistema y roles</h2>
<h3>Iniciar sesión</h3>
<ol>
    <li>Abra la dirección del sistema en el navegador.</li>
    <li>Escriba su <strong>correo electrónico</strong> y su <strong>contraseña</strong>.</li>
    <li>Pulse <strong>Ingresar</strong>. Marque «Recordarme» solo en equipos personales.</li>
</ol>
<figure><img src="{{ $img('login') }}" alt="Pantalla de inicio de sesión"><figcaption>Pantalla de inicio de sesión.</figcaption></figure>
<div class="aviso">Por seguridad, después de <strong>5 intentos fallidos</strong> el correo queda bloqueado durante <strong>5 minutos</strong>. Espere y vuelva a intentarlo. Si la sesión permanece inactiva o el formulario se vence, el sistema mostrará «Sesión expirada»: recargue la página.</div>
<h3>Roles y permisos</h3>
<table>
    <thead><tr><th>Rol</th><th>Puede hacer</th><th>No puede hacer</th></tr></thead>
    <tbody>
        <tr><td>Administrador</td><td>Todo: usuarios, auditoría, anulación de comprobantes, FHIR, todos los reportes</td><td>—</td></tr>
        <tr><td>Médico pediatra</td><td>Consultas, recetas, laboratorio, ficha clínica, mediciones, ESAVI</td><td>Modificar el inventario de farmacia</td></tr>
        <tr><td>Enfermería</td><td>Mediciones, aplicar vacunas, ESAVI, registrar resultados de laboratorio, enviar recordatorios</td><td>Recetar, facturar</td></tr>
        <tr><td>Recepción</td><td>Registrar pacientes y tutores, consentimientos, agenda de citas</td><td>Ver o editar la historia clínica</td></tr>
        <tr><td>Farmacéutico</td><td>Inventario, lotes, dispensación, libro de controlados, retiros, conciliación, errores</td><td>Modificar la historia clínica</td></tr>
        <tr><td>Facturación</td><td>Cuentas, comprobantes y pagos</td><td>Ver la historia clínica, anular comprobantes</td></tr>
        <tr><td>Tutor</td><td>Portal: información de sus hijos vinculados</td><td>Ver información de otros pacientes</td></tr>
    </tbody>
</table>

<h2 id="navegacion">3. Panel principal y navegación</h2>
<p>Al ingresar verá el <strong>panel principal</strong> con indicadores según su rol: pacientes, citas del día, alertas de crecimiento, recetas por dispensar, lotes por vencer y cuentas por cobrar. A la izquierda está el <strong>menú</strong> agrupado por módulo; en celulares se abre con el botón ☰. Arriba a la derecha aparecen su nombre, su rol y el botón <strong>Cerrar sesión</strong>.</p>
<figure><img src="{{ $img('panel') }}" alt="Panel principal"><figcaption>Panel principal del administrador.</figcaption></figure>
<p>Los mensajes de color indican el resultado de cada acción: <span class="ok">verde</span> = correcto, <span class="adv">amarillo</span> = registrado con advertencias, <span class="err">rojo</span> = no se pudo realizar (el mensaje explica el motivo).</p>

<h2 id="pacientes">4. Módulo 1: Pacientes pediátricos</h2>
<h3>4.1 Registrar un paciente (Recepción)</h3>
<ol>
    <li>Menú <strong>Pacientes</strong> → <strong>Registrar paciente</strong>.</li>
    <li>Complete los datos del niño: nombres, apellidos, fecha de nacimiento (menor de 18 años), sexo, seguro y alergias.</li>
    <li>Complete los datos del <strong>tutor principal</strong>: DNI (8 dígitos), nombres, parentesco y celular (9 dígitos, empieza con 9). Si el DNI ya existe, se vincula el tutor registrado.</li>
    <li>Marque el <strong>consentimiento informado</strong>. Es obligatorio aceptar el tratamiento de datos del menor (Ley N.° 29733). Marque también «notificaciones» si el tutor desea recibir recordatorios.</li>
    <li>Pulse <strong>Registrar paciente</strong>. El sistema asigna la historia clínica (HC-000001, HC-000002…).</li>
</ol>
<h3>4.2 Ficha del paciente</h3>
<p>Desde <strong>Pacientes</strong> → <strong>Abrir</strong> se accede a la ficha con pestañas: Datos y tutores, Ficha clínica, Crecimiento (OMS), Desarrollo, Vacunas y Consultas.</p>
<figure><img src="{{ $img('paciente') }}" alt="Ficha del paciente"><figcaption>Ficha del paciente con sus pestañas.</figcaption></figure>
<ul>
    <li><strong>Vincular otro tutor:</strong> pestaña Datos y tutores → «+ Vincular otro tutor». Indique si es tutor principal y si puede retirar medicamentos.</li>
    <li><strong>Consentimientos:</strong> se pueden registrar nuevos o revocar los vigentes. Sin consentimiento vigente no se puede atender, agendar ni vacunar.</li>
    <li><strong>Cuenta del portal:</strong> abra el tutor y use «Crear acceso al portal de tutores» (contraseña de 8 caracteres con mayúsculas, minúsculas y números).</li>
</ul>
<h3>4.3 Ficha clínica pediátrica (Médico)</h3>
<p>Pestaña <strong>Ficha clínica</strong> → <strong>Completar ficha</strong>. Todos los antecedentes prenatales, natales y posnatales son obligatorios; si no hubo hallazgos escriba «Ninguna».</p>
<h3>4.4 Mediciones y percentiles OMS (Médico / Enfermería)</h3>
<ol>
    <li>Pestaña <strong>Crecimiento (OMS)</strong> → ingrese fecha, peso (kg), talla (cm) y perímetro cefálico (opcional).</li>
    <li>Pulse <strong>Calcular y guardar</strong>. El sistema calcula la puntuación Z y el percentil OMS para la edad exacta.</li>
</ol>
<figure><img src="{{ $img('crecimiento') }}" alt="Crecimiento OMS"><figcaption>Historial de mediciones, alertas y curvas de crecimiento OMS.</figcaption></figure>
<p><strong>Interpretación de alertas:</strong> Z menor que −2 (bajo peso, talla baja, emaciación, microcefalia); Z mayor que +2 (peso elevado, sobrepeso, macrocefalia); «Caída/Ascenso de N líneas de percentil» cuando, respecto a cualquier control de los últimos 6 meses, el niño cruza dos o más líneas (P3, P15, P50, P85, P97). Los valores en rojo requieren seguimiento. Los percentiles OMS se calculan de 0 a 5 años.</p>
<h3>4.5 Desarrollo psicomotor y PSC-35 (Médico)</h3>
<ul>
    <li><strong>Hitos:</strong> pestaña Desarrollo → marque cada hito como «Logrado» o «No logrado» → Guardar evaluación. Un hito no logrado después de su edad límite genera alerta.</li>
    <li><strong>PSC-35:</strong> botón Aplicar (de 4 a 16 años). Responda los 35 ítems (Nunca, Algunas veces, Frecuentemente). Es positivo con puntaje ≥ 28 (≥ 24 entre 4 y 5 años) o con alguna subescala alterada.</li>
</ul>
<h3>4.6 Vacunación (Enfermería)</h3>
<ol>
    <li>Pestaña <strong>Vacunas</strong>: cada dosis aparece como <em>aplicada</em>, <em>pendiente</em>, <em>próxima</em>, <em>vencida</em> o <em>futura</em>.</li>
    <li>En una dosis pendiente o vencida pulse <strong>Aplicar</strong>, elija el lote (el primero es el sugerido por vencimiento más próximo), la fecha y el sitio de aplicación.</li>
    <li>Pulse <strong>Registrar aplicación</strong>: el sistema <strong>descuenta automáticamente 1 dosis del inventario</strong> de farmacia y carga el servicio a la cuenta del paciente.</li>
</ol>
<figure><img src="{{ $img('vacunas') }}" alt="Calendario de vacunas"><figcaption>Calendario de vacunación del paciente.</figcaption></figure>
<p>No se puede aplicar una dosis antes de la edad mínima, repetir una dosis ni saltarse la dosis anterior. Con el botón <strong>Enviar recordatorio al tutor</strong> se avisa por correo y SMS de las vacunas vencidas.</p>
<h3>4.7 ESAVI</h3>
<p>En una vacuna aplicada pulse <strong>Registrar ESAVI</strong>, describa los síntomas, la gravedad y el desenlace. La ficha generada se puede imprimir o guardar en PDF para notificarla a la autoridad sanitaria.</p>

<h2 id="clinica">5. Módulo 2: Citas, consultas, recetas y laboratorio</h2>
<h3>5.1 Agendar una cita (Recepción)</h3>
<ol>
    <li>Menú <strong>Citas</strong> → <strong>Agendar cita</strong> (o desde la ficha del paciente).</li>
    <li>Elija paciente, médico, modalidad (presencial o telemedicina), fecha, hora, duración y servicio.</li>
    <li>Deje marcada «Enviar confirmación al tutor» para avisar por correo y SMS. En telemedicina se genera automáticamente el enlace de videollamada.</li>
</ol>
<p>El horario de atención es de lunes a sábado de 08:00 a 19:00. El sistema impide que un médico o un paciente tengan dos citas a la misma hora.</p>
<figure><img src="{{ $img('citas') }}" alt="Agenda de citas"><figcaption>Agenda diaria con acciones por cita.</figcaption></figure>
<p><strong>Acciones en la agenda:</strong> Atender, Confirmar, Recordar (envía recordatorio), Reprogramar, No asistió (solo después de la hora) y Cancelar. <strong>Política de la clínica:</strong> solo se puede cancelar o reprogramar hasta <strong>24 horas antes</strong> de la cita.</p>
<h3>5.2 Atender una consulta (Médico)</h3>
<ol>
    <li>En la agenda pulse <strong>Atender</strong> (o <strong>Nueva consulta</strong> desde la ficha del paciente).</li>
    <li>El sistema elige la <strong>plantilla por edad</strong> (neonato, lactante, preescolar, escolar o adolescente) con los campos de interrogatorio obligatorios.</li>
    <li>Registre signos vitales, el examen físico por sistemas, al menos un diagnóstico CIE-10, el plan y las indicaciones → <strong>Guardar consulta</strong>.</li>
    <li>En la consulta puede registrar la antropometría, emitir recetas, solicitar exámenes y cargar procedimientos. Al terminar pulse <strong>Cerrar consulta</strong>.</li>
</ol>
<h3>5.3 Emitir una receta con cálculo de dosis (Médico)</h3>
<ol>
    <li>En la consulta, sección <strong>Nueva receta electrónica</strong>, verifique el peso y la talla.</li>
    <li>Por cada medicamento elija el método (mg/kg/día o mg/m²/día), la dosis, la frecuencia, los días y la vía.</li>
    <li>Pulse <strong>Calcular dosis y validar</strong>: verá la dosis diaria, la dosis por toma (y mL), las tomas al día y las unidades a dispensar.</li>
    <li>Si aparece una alerta de dosis fuera de rango, corrija la dosis o escriba una <strong>justificación</strong>. Si hay una <strong>interacción grave</strong>, la receta se bloquea salvo justificación clínica.</li>
    <li>Pulse <strong>Emitir receta</strong>.</li>
</ol>
<figure><img src="{{ $img('receta') }}" alt="Receta con cálculo de dosis"><figcaption>Cálculo de dosis con alerta de dosis que excede el máximo pediátrico.</figcaption></figure>
<p>Mientras la receta no se haya dispensado, el médico puede <strong>modificar la posología</strong> (indicando el motivo) o <strong>anularla</strong>; ambas acciones quedan en la auditoría. La receta se descarga en PDF.</p>
<h3>5.4 Laboratorio e imágenes</h3>
<ul>
    <li><strong>Solicitar (Médico):</strong> en la consulta marque los exámenes, la prioridad y pulse Generar orden.</li>
    <li><strong>Registrar resultados (Enfermería / Médico):</strong> menú Laboratorio e imágenes → Registrar. Ingrese valores o informes y adjunte el archivo (PDF, JPG o PNG, máx. 5 MB). Los valores fuera del rango de referencia se marcan como <span class="err">ANORMAL</span>. Al completar la orden se avisa al tutor.</li>
</ul>

<h2 id="farmacia">6. Módulo 3: Farmacia e inventario</h2>
<h3>6.1 Medicamentos y lotes</h3>
<ul>
    <li><strong>Medicamentos:</strong> catálogo con rangos de dosis pediátrica, precio y stock vigente.</li>
    <li><strong>Ingresar lote:</strong> Lotes y stock → Ingresar lote. Indique número de lote, vencimiento (posterior a hoy), cantidad, costo, almacén y ubicación. Si el medicamento es controlado, la entrada se registra en el libro oficial.</li>
    <li><strong>Cuarentena:</strong> en el detalle del medicamento escriba el motivo y pulse Cuarentena; el lote queda bloqueado hasta liberarlo.</li>
</ul>
<figure><img src="{{ $img('fefo') }}" alt="Lotes y FEFO"><figcaption>Detalle del medicamento con sugerencia FEFO y lote vencido bloqueado.</figcaption></figure>
<p><strong>FEFO:</strong> el sistema sugiere dispensar primero el lote que vence antes. Los lotes vencidos, en cuarentena o retirados no se pueden dispensar.</p>
<h3>6.2 Dispensar una receta</h3>
<ol>
    <li>Menú <strong>Dispensación</strong>: lista de recetas pendientes. Pulse <strong>Dispensar</strong>.</li>
    <li>Revise paciente, alergias y médico. Para cada medicamento elija el lote (el primero es FEFO) y la cantidad. No se puede entregar más de lo pendiente ni un medicamento distinto al prescrito.</li>
    <li>Seleccione el <strong>tutor que retira</strong> (obligatorio para controlados) → <strong>Registrar dispensación</strong>. El importe se carga a la cuenta del paciente.</li>
</ol>
<p>Con <strong>Avisar listo</strong> se marca la receta como lista para retiro y se notifica al tutor.</p>
<h3>6.3 Libro de controlados, retiros, conciliación y errores</h3>
<ul>
    <li><strong>Libro de controlados:</strong> entradas y salidas con saldo acumulado, farmacéutico responsable y DNI del tutor. Exportable en PDF/Excel.</li>
    <li><strong>Retiros de mercado:</strong> busque el lote → Ver trazabilidad (pacientes y tutores que lo recibieron) → registre la alerta sanitaria y la disposición final.</li>
    <li><strong>Conciliación:</strong> Iniciar nueva conciliación → registre el conteo físico de cada lote → Cerrar. La meta de consistencia es ≥ 99 %; opcionalmente se ajusta el stock.</li>
    <li><strong>Errores de medicación:</strong> registre tipo, categoría, gravedad, descripción, medida correctiva y evidencia (PDF/JPG/PNG).</li>
</ul>
<figure><img src="{{ $img('controlados') }}" alt="Libro de controlados"><figcaption>Libro de estupefacientes y psicotrópicos.</figcaption></figure>

<h2 id="facturacion">7. Módulo 4: Facturación y administración</h2>
<h3>7.1 Cuenta única y comprobantes (Facturación)</h3>
<ol>
    <li>Menú <strong>Cuentas de pacientes</strong>: cada paciente tiene una cuenta abierta que acumula consultas, procedimientos, vacunas, exámenes y medicamentos.</li>
    <li>Abra la cuenta, elija el cliente (tutor) y pulse <strong>Emitir comprobante único</strong>. Los precios incluyen IGV (18 %).</li>
    <li>En el comprobante registre el <strong>pago</strong> (efectivo, tarjeta, Yape, Plin o transferencia). Se permiten pagos parciales; no se puede pagar más que el saldo.</li>
</ol>
<figure><img src="{{ $img('cuenta') }}" alt="Cuenta única"><figcaption>Cuenta única del paciente.</figcaption></figure>
<p>Solo el <strong>administrador</strong> puede anular un comprobante sin pagos, indicando el motivo; los cargos vuelven a la cuenta del paciente.</p>
<h3>7.2 Usuarios y auditoría (Administrador)</h3>
<ul>
    <li><strong>Usuarios:</strong> crear cuentas del personal, asignar rol, activar o desactivar. Un usuario desactivado no puede ingresar.</li>
    <li><strong>Bitácora de auditoría:</strong> registro inmutable de accesos y operaciones sensibles, con filtros. El botón <strong>Verificar integridad de la cadena</strong> comprueba que ningún registro haya sido alterado.</li>
</ul>
<figure><img src="{{ $img('auditoria') }}" alt="Auditoría"><figcaption>Bitácora de auditoría.</figcaption></figure>

<h2 id="portal">8. Módulo 5: Portal de tutores</h2>
<ol>
    <li>El tutor ingresa con el correo y la contraseña que creó la clínica.</li>
    <li>En <strong>Mis hijos</strong> ve a todos los niños vinculados: próxima cita, último control y estado de vacunas.</li>
    <li>Al abrir a un niño ve las gráficas de crecimiento, el calendario de vacunas, el historial de consultas y puede <strong>descargar recetas y resultados en PDF</strong>.</li>
</ol>
<figure><img src="{{ $img('portal') }}" alt="Portal de tutores"><figcaption>Portal de tutores con visibilidad familiar.</figcaption></figure>
<p>El tutor solo puede ver a los niños vinculados a su cuenta. Las visualizaciones y descargas quedan registradas.</p>

<h2 id="notificaciones">9. Notificaciones por correo y SMS</h2>
<p>El sistema avisa al tutor por <strong>correo</strong> y por <strong>SMS</strong> solo si el tutor aceptó las notificaciones en su consentimiento y tiene correo o celular registrados.</p>
<table>
    <thead><tr><th>Aviso</th><th>Cuándo se envía</th></tr></thead>
    <tbody>
        <tr><td>Confirmación de cita</td><td>Al agendar, si se deja marcado «Enviar confirmación al tutor».</td></tr>
        <tr><td>Recordatorio de cita</td><td>Automático cada hora para las citas de las próximas 24 horas; o manual con el botón «Recordar» de la agenda.</td></tr>
        <tr><td>Vacunas vencidas</td><td>Automático los lunes a las 09:00; o manual con «Enviar recordatorio al tutor» en la pestaña Vacunas.</td></tr>
        <tr><td>Receta lista para retiro</td><td>Cuando farmacia pulsa «Avisar listo».</td></tr>
        <tr><td>Resultados disponibles</td><td>Cuando se completan todos los exámenes de una orden.</td></tr>
    </tbody>
</table>
<p>En <strong>Comunicación → Notificaciones</strong> se ve cada envío con su estado: pendiente, enviado, fallido o abierto. El administrador puede enviar un <strong>SMS de prueba</strong> para verificar la pasarela. El reporte «Efectividad de notificaciones» compara la apertura por canal.</p>

<h2 id="reportes">10. Reportes y exportación</h2>
<ol>
    <li>Menú <strong>Reportes</strong>: aparecen los reportes permitidos para su rol, agrupados por módulo.</li>
    <li>Elija el reporte, ajuste los filtros (fechas, profesional, servicio, tipo de paciente, etc.) y pulse <strong>Aplicar filtros</strong>.</li>
    <li>Use <strong>Imprimir</strong>, <strong>PDF</strong> o <strong>Excel</strong> para exportarlo con los mismos filtros.</li>
</ol>
<figure><img src="{{ $img('reportes') }}" alt="Reportes"><figcaption>Catálogo de reportes por módulo.</figcaption></figure>

<h2 id="fhir">11. Interoperabilidad HL7 FHIR</h2>
<ul>
    <li><strong>Exportar:</strong> Interoperabilidad FHIR → seleccione el paciente → Exportar JSON. Se descarga un archivo con datos del paciente, tutores, mediciones y percentiles (LOINC), vacunas (CVX), diagnósticos (CIE-10) y recetas.</li>
    <li><strong>Importar (Administrador):</strong> cargue un archivo JSON tipo Bundle. Se crea o identifica al paciente por DNI y se importan sus mediciones; los percentiles se recalculan. Luego registre el consentimiento del tutor.</li>
</ul>

<h3>API REST propia (Administrador)</h3>
<ol>
    <li>Menú <strong>API e integraciones</strong>: muestra todas las APIs externas del sistema y su estado.</li>
    <li>Para que un sistema externo (laboratorio, aseguradora) consulte datos, escriba su nombre, elija la vigencia y pulse <strong>Generar token de acceso</strong>. Copie el token en ese momento: no se vuelve a mostrar.</li>
    <li>El sistema externo envía la cabecera <code>Authorization: Bearer &lt;token&gt;</code> a <code>/api/v1/fhir/Patient/…</code>. Cada consulta queda en la auditoría. Los tokens se pueden <strong>revocar</strong> en cualquier momento.</li>
</ol>

<figure><img src="{{ $img('api') }}" alt="API e integraciones"><figcaption>Pantalla de APIs e integraciones.</figcaption></figure>

<h2 id="pagos">11-A. Pago en línea (tarjeta y Yape)</h2>
<ul>
    <li><strong>En caja (Facturación):</strong> abra el comprobante y pulse <strong>Cobrar en línea (tarjeta / Yape)</strong>. Se abre la página segura de Mercado Pago por el saldo pendiente.</li>
    <li><strong>Desde el portal (Tutor):</strong> menú <strong>Mis comprobantes</strong> → <strong>Pagar en línea</strong>.</li>
    <li>Al aprobarse, el sistema verifica el pago con Mercado Pago y lo registra automáticamente en el comprobante (método «mercadopago»). Los pagos con Yape pueden quedar <em>pendientes</em> hasta que Mercado Pago los confirme.</li>
    <li>La clínica no recibe ni guarda datos de tarjetas: el pago se procesa en Mercado Pago.</li>
</ul>
<p><strong>Citas en feriados:</strong> el sistema consulta los feriados nacionales del Perú y no permite agendar citas en esas fechas.</p>

<h2 id="faq">12. Mensajes frecuentes y solución de problemas</h2>
<table>
    <thead><tr><th>Mensaje</th><th>Qué significa / qué hacer</th></tr></thead>
    <tbody>
        <tr><td>Demasiados intentos fallidos</td><td>Espere 5 minutos y vuelva a intentar con la contraseña correcta.</td></tr>
        <tr><td>403 · Acceso denegado</td><td>Su rol no tiene permiso para esa opción. Solicite acceso al administrador si corresponde.</td></tr>
        <tr><td>419 · Sesión expirada</td><td>El formulario estuvo abierto mucho tiempo. Recargue la página y vuelva a enviarlo.</td></tr>
        <tr><td>Sin consentimiento informado vigente</td><td>Registre el consentimiento del tutor en la pestaña Datos y tutores.</td></tr>
        <tr><td>Solo pueden cancelarse hasta 24 horas antes</td><td>Política de la clínica; la cita ya no puede cancelarse ni reprogramarse.</td></tr>
        <tr><td>Debe justificar la dosis</td><td>La dosis está fuera del rango pediátrico: corrija la dosis o escriba la justificación clínica.</td></tr>
        <tr><td>Interacción medicamentosa GRAVE</td><td>Cambie uno de los medicamentos o registre la justificación clínica.</td></tr>
        <tr><td>El lote está vencido / en cuarentena</td><td>Elija otro lote vigente (el sistema sugiere el más adecuado).</td></tr>
        <tr><td>Excede lo pendiente en la receta</td><td>Reduzca la cantidad a entregar.</td></tr>
        <tr><td>La página tarda en cargar la primera vez</td><td>El servidor de pruebas se suspende por inactividad; espere unos 50 segundos.</td></tr>
    </tbody>
</table>
</div>
