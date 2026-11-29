<?php

namespace Tests\Codeception\Functional;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Tutor;
use App\Reportes\CatalogoReportes;
use Tests\Codeception\Support\FunctionalTester;

/**
 * CE-09..CE-18 Flujos de negocio completos por rol, a través de la interfaz.
 */
class FlujosPorRolCest
{
    public function ce09RecepcionRegistraPaciente(FunctionalTester $I): void
    {
        $I->wantTo('CE-09 registrar un paciente con su tutor y consentimiento (recepción)');
        $I->amLoggedAs($I->usuarioDemo('recepcion'));
        $I->amOnPage('/pacientes/registrar');
        $I->submitForm('form[action$="/pacientes"]', [
            'nombres' => 'Lucía', 'apellidos' => 'Prueba Codeception', 'sexo' => 'F',
            'fecha_nacimiento' => now()->subYears(2)->toDateString(), 'seguro' => 'SIS',
            'tutor' => ['dni' => '40000001', 'nombres' => 'Carmen', 'apellidos' => 'Prueba', 'telefono' => '987000111'],
            'parentesco' => 'Madre', 'acepta_tratamiento_datos' => '1',
        ]);
        $I->seeRecord('patients', ['apellidos' => 'Prueba Codeception']);
        $I->seeRecord('consents', ['patient_id' => Patient::where('apellidos', 'Prueba Codeception')->value('id'), 'acepta_tratamiento_datos' => true]);
        $I->see('Lucía Prueba Codeception');
    }

    public function ce10RegistroSinConsentimiento(FunctionalTester $I): void
    {
        $I->wantTo('CE-10 impedir el registro sin aceptar el tratamiento de datos');
        $I->amLoggedAs($I->usuarioDemo('recepcion'));
        $I->amOnPage('/pacientes/registrar');
        $I->submitForm('form[action$="/pacientes"]', [
            'nombres' => 'Sin', 'apellidos' => 'Consentimiento', 'sexo' => 'M',
            'fecha_nacimiento' => now()->subYear()->toDateString(),
            'tutor' => ['dni' => '40000002', 'nombres' => 'Pedro', 'apellidos' => 'Prueba', 'telefono' => '987000112'],
            'parentesco' => 'Padre', 'acepta_tratamiento_datos' => '',
        ]);
        $I->dontSeeRecord('patients', ['apellidos' => 'Consentimiento']);
        $I->seeFormErrorMessage('acepta_tratamiento_datos');
    }

    public function ce11ValidacionDeEntradas(FunctionalTester $I): void
    {
        $I->wantTo('CE-11 rechazar DNI de 7 dígitos, celular inválido y nombres con etiquetas HTML');
        $I->amLoggedAs($I->usuarioDemo('recepcion'));
        $I->amOnPage('/pacientes/registrar');
        $I->submitForm('form[action$="/pacientes"]', [
            'nombres' => '<script>alert(1)</script>', 'apellidos' => 'Prueba', 'sexo' => 'M',
            'fecha_nacimiento' => now()->subYear()->toDateString(), 'dni' => '1234567',
            'tutor' => ['dni' => '4000000', 'nombres' => 'Ana', 'apellidos' => 'Prueba', 'telefono' => '12345'],
            'parentesco' => 'Madre', 'acepta_tratamiento_datos' => '1',
        ]);
        $I->seeFormErrorMessage('nombres');
        $I->seeFormErrorMessage('dni');
        $I->seeFormErrorMessage('tutor.telefono');
        $I->dontSeeRecord('patients', ['apellidos' => 'Prueba', 'sexo' => 'M', 'dni' => '1234567']);
    }

    public function ce12RecepcionAgendaCitaYDetectaCruce(FunctionalTester $I): void
    {
        $I->wantTo('CE-12 agendar una cita y rechazar otra del mismo médico en el mismo horario');
        $I->amLoggedAs($I->usuarioDemo('recepcion'));
        $fecha = now()->addDays(10);
        while ($fecha->isSunday()) {
            $fecha->addDay();
        }
        $datos = ['patient_id' => Patient::first()->id, 'doctor_id' => $I->usuarioDemo('medico')->id, 'fecha' => $fecha->toDateString(),
            'hora' => '08:15', 'duracion_minutos' => 30, 'modalidad' => 'presencial', 'servicio' => 'general', 'motivo' => 'Control'];
        $I->amOnPage('/citas/agendar');
        $I->submitForm('form[action$="/citas"]', $datos);
        $I->seeRecord('appointments', ['doctor_id' => $datos['doctor_id'], 'fecha_hora' => $fecha->toDateString().' 08:15:00']);

        $I->amOnPage('/citas/agendar');
        $I->submitForm('form[action$="/citas"]', ['patient_id' => Patient::skip(1)->first()->id, 'hora' => '08:30'] + $datos);
        $I->see('ya tiene una cita en ese horario');
        $I->assertSame(1, \App\Models\Appointment::where('doctor_id', $datos['doctor_id'])
            ->whereBetween('fecha_hora', [$fecha->copy()->setTime(8, 0), $fecha->copy()->setTime(9, 0)])->count());
    }

    public function ce13FacturacionRegistraPago(FunctionalTester $I): void
    {
        $I->wantTo('CE-13 registrar el pago total de un comprobante pendiente');
        $I->amLoggedAs($I->usuarioDemo('facturacion'));
        $factura = Invoice::where('estado', 'pendiente')->firstOrFail();
        $I->amOnPage("/facturas/{$factura->id}");
        $I->submitForm('form[action$="/facturas/'.$factura->id.'/pagos"]', ['monto' => $factura->saldo(), 'metodo' => 'yape', 'referencia' => 'OP-123']);
        $I->seeRecord('invoices', ['id' => $factura->id, 'estado' => 'pagada']);
    }

    public function ce14PagoMayorAlSaldo(FunctionalTester $I): void
    {
        $I->wantTo('CE-14 rechazar un pago mayor al saldo del comprobante');
        $I->amLoggedAs($I->usuarioDemo('facturacion'));
        $factura = Invoice::where('estado', 'pendiente')->firstOrFail();
        $I->amOnPage("/facturas/{$factura->id}");
        $I->submitForm('form[action$="/facturas/'.$factura->id.'/pagos"]', ['monto' => $factura->saldo() + 50, 'metodo' => 'efectivo']);
        $I->seeRecord('invoices', ['id' => $factura->id, 'estado' => 'pendiente']);
    }

    public function ce15TutorVeSoloSusHijos(FunctionalTester $I): void
    {
        $I->wantTo('CE-15 que el tutor solo acceda a la información de sus propios hijos (IDOR)');
        $usuario = $I->usuarioDemo('tutor');
        $tutor = Tutor::where('user_id', $usuario->id)->firstOrFail();
        $propios = $tutor->patients()->pluck('patients.id');
        $ajeno = Patient::whereNotIn('id', $propios)->firstOrFail();

        $I->amLoggedAs($usuario);
        $I->amOnPage('/portal');
        foreach ($tutor->patients as $hijo) {
            $I->see($hijo->nombres);
        }
        $I->amOnPage("/portal/hijos/{$propios->first()}");
        $I->seeResponseCodeIs(200);
        $I->amOnPage("/portal/hijos/{$ajeno->id}");
        $I->seeResponseCodeIs(403);
    }

    public function ce16ReportesEnPantallaPdfYExcel(FunctionalTester $I): void
    {
        $I->wantTo('CE-16 generar los 18 reportes en pantalla, PDF y Excel (administrador)');
        $I->amLoggedAs($I->usuarioDemo('admin'));
        foreach (CatalogoReportes::todos() as $r) {
            $I->amOnPage("/reportes/{$r->clave()}");
            $I->seeResponseCodeIs(200);
            $I->amOnPage("/reportes/{$r->clave()}?formato=pdf");
            $I->seeResponseCodeIs(200);
            $I->veoCabecera('Content-Type', 'application/pdf');
            $I->amOnPage("/reportes/{$r->clave()}?formato=excel");
            $I->seeResponseCodeIs(200);
        }
    }

    public function ce17RangoDeFechasInvalido(FunctionalTester $I): void
    {
        $I->wantTo('CE-17 rechazar un reporte con fecha "hasta" anterior a "desde"');
        $I->amLoggedAs($I->usuarioDemo('admin'));
        $I->amOnPage('/reportes');
        $I->amOnPage('/reportes/ingresos-consolidados?desde=2026-11-30&hasta=2026-11-01');
        $I->seeFormErrorMessage('hasta');
    }

    public function ce18VerificacionDeAuditoria(FunctionalTester $I): void
    {
        $I->wantTo('CE-18 verificar la integridad de la cadena de auditoría desde la interfaz');
        $I->amLoggedAs($I->usuarioDemo('admin'));
        $I->amOnPage('/auditoria');
        $I->click('Verificar integridad de la cadena');
        $I->see('íntegra');
    }
}
