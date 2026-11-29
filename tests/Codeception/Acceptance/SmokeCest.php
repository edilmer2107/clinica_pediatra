<?php

namespace Tests\Codeception\Acceptance;

use Tests\Codeception\Support\AcceptanceTester;

/**
 * CS-01..CS-07 Prueba de humo (smoke test) por HTTP real. Solo lectura: se puede
 * ejecutar contra el entorno local o contra el despliegue en Render.
 *   CLINICA_URL=https://clinica-pediatrica-wr1u.onrender.com vendor/bin/codecept run Acceptance
 */
class SmokeCest
{
    private const CLAVE = 'Clinica2026!';

    private function ingresar(AcceptanceTester $I, string $usuario): void
    {
        $I->amOnPage('/login');
        $I->submitForm('form[action$="/login"]', ['email' => "{$usuario}@clinica.test", 'password' => self::CLAVE]);
    }

    public function cs01PaginaDeLogin(AcceptanceTester $I): void
    {
        $I->wantTo('CS-01 cargar la página de inicio de sesión con la versión del sistema');
        $I->amOnPage('/');
        $I->seeCurrentUrlEquals('/login');
        $I->seeResponseCodeIs(200);
        $I->see('Ingresar');
        $I->see('Versión');
        $I->seeElement('img[src*="logo"]');
    }

    public function cs02IngresoAdministrador(AcceptanceTester $I): void
    {
        $I->wantTo('CS-02 ingresar como administrador y ver el panel con indicadores');
        $this->ingresar($I, 'admin');
        $I->seeCurrentUrlEquals('/panel');
        $I->see('Pacientes');
        $I->see('Bitácora de auditoría');
    }

    public function cs03MenuCompleto(AcceptanceTester $I): void
    {
        $I->wantTo('CS-03 abrir todas las pantallas del menú del administrador sin errores');
        $this->ingresar($I, 'admin');
        foreach (['/pacientes', '/tutores', '/vacunacion', '/vacunacion/esavi', '/citas', '/consultas', '/recetas', '/laboratorio',
            '/farmacia/medicamentos', '/farmacia/lotes', '/farmacia/dispensaciones', '/farmacia/controlados', '/farmacia/retiros',
            '/farmacia/conciliaciones', '/farmacia/errores', '/cuentas', '/facturas', '/notificaciones', '/reportes',
            '/usuarios', '/auditoria', '/fhir', '/api-tokens', '/ayuda'] as $url) {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
        }
    }

    public function cs04ManualPdf(AcceptanceTester $I): void
    {
        $I->wantTo('CS-04 descargar el manual de usuario en PDF');
        $this->ingresar($I, 'recepcion');
        $I->amOnPage('/ayuda/manual.pdf');
        $I->seeResponseCodeIs(200);
        $I->assertStringStartsWith('%PDF', $I->grabPageSource());
    }

    public function cs05PortalDelTutor(AcceptanceTester $I): void
    {
        $I->wantTo('CS-05 ingresar al portal del tutor y ver a sus hijos');
        $this->ingresar($I, 'tutor');
        $I->seeCurrentUrlEquals('/portal');
        $I->see('Camila');
        $I->amOnPage('/portal/comprobantes');
        $I->seeResponseCodeIs(200);
    }

    public function cs06ApiPublica(AcceptanceTester $I): void
    {
        $I->wantTo('CS-06 consultar el metadata FHIR de la API');
        $I->amOnPage('/api/v1/fhir/metadata');
        $I->seeResponseCodeIs(200);
        $I->see('CapabilityStatement');
    }

    public function cs07CierreDeSesion(AcceptanceTester $I): void
    {
        $I->wantTo('CS-07 cerrar sesión');
        $this->ingresar($I, 'medico');
        $I->submitForm('form[action$="/logout"]', []);
        $I->amOnPage('/panel');
        $I->seeCurrentUrlEquals('/login');
    }
}
