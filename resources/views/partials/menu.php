<?php

/**
 * Menú lateral: [sección => [[etiqueta, ruta, permiso, patrón activo, ícono]]]
 */
return [
    'General' => [
        ['Panel principal', 'dashboard', null, 'dashboard', 'inicio'],
        ['Manual de usuario', 'ayuda.manual', null, 'ayuda.*', 'libro'],
    ],
    'Pacientes' => [
        ['Pacientes', 'pacientes.index', 'pacientes.ver', 'pacientes.*', 'nino'],
        ['Tutores', 'tutores.index', 'pacientes.ver', 'tutores.*', 'familia'],
        ['Vacunación', 'vacunacion.index', 'vacunas.ver', 'vacunacion.*', 'vacuna'],
    ],
    'Atención clínica' => [
        ['Citas', 'citas.index', 'citas.ver', 'citas.*', 'calendario'],
        ['Consultas', 'consultas.index', 'consultas.ver', 'consultas.*', 'estetoscopio'],
        ['Recetas', 'recetas.index', 'recetas.ver', 'recetas.*', 'receta'],
        ['Laboratorio e imágenes', 'laboratorio.index', 'laboratorio.resultados', 'laboratorio.*', 'laboratorio'],
    ],
    'Farmacia' => [
        ['Medicamentos', 'medicamentos.index', 'inventario.ver', 'medicamentos.*', 'pastilla'],
        ['Lotes y stock', 'lotes.index', 'inventario.ver', 'lotes.*', 'cajas'],
        ['Dispensación', 'dispensaciones.index', 'dispensacion.realizar', 'dispensaciones.*', 'entrega'],
        ['Libro de controlados', 'controlados.index', 'controlados.gestionar', 'controlados.*', 'escudo'],
        ['Retiros de mercado', 'retiros.index', 'inventario.gestionar', 'retiros.*', 'alerta'],
        ['Conciliación', 'conciliaciones.index', 'inventario.gestionar', 'conciliaciones.*', 'balanza'],
        ['Errores de medicación', 'errores.index', 'inventario.gestionar', 'errores.*', 'alerta'],
    ],
    'Facturación' => [
        ['Cuentas de pacientes', 'cuentas.index', 'facturacion.ver', 'cuentas.*', 'billete'],
        ['Comprobantes', 'facturas.index', 'facturacion.ver', 'facturas.*', 'recibo'],
    ],
    'Comunicación' => [
        ['Notificaciones', 'notificaciones.index', 'notificaciones.enviar', 'notificaciones.*', 'campana'],
    ],
    'Reportes' => [
        ['Reportes', 'reportes.index', null, 'reportes.*', 'grafico'],
    ],
    'Administración' => [
        ['Usuarios', 'usuarios.index', 'usuarios.gestionar', 'usuarios.*', 'usuarios'],
        ['Bitácora de auditoría', 'auditoria.index', 'auditoria.ver', 'auditoria.*', 'candado'],
        ['Interoperabilidad FHIR', 'fhir.index', 'fhir.exportar', 'fhir.*', 'red'],
        ['API e integraciones', 'api-tokens.index', 'usuarios.gestionar', 'api-tokens.*', 'llave'],
    ],
];
