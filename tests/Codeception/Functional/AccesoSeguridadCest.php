<?php

namespace Tests\Codeception\Functional;

use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Tests\Codeception\Support\FunctionalTester;

/**
 * CE-01..CE-08 Autenticación, sesiones y control de acceso por rol (RBAC).
 */
class AccesoSeguridadCest
{
    protected function roles(): array
    {
        return [
            ['usuario' => 'admin', 'destino' => '/panel'],
            ['usuario' => 'medico', 'destino' => '/panel'],
            ['usuario' => 'enfermeria', 'destino' => '/panel'],
            ['usuario' => 'recepcion', 'destino' => '/panel'],
            ['usuario' => 'farmacia', 'destino' => '/panel'],
            ['usuario' => 'facturacion', 'destino' => '/panel'],
            ['usuario' => 'tutor', 'destino' => '/portal'],
        ];
    }

    #[DataProvider('roles')]
    public function ce01IngresoValidoPorRol(FunctionalTester $I, Example $e): void
    {
        $I->wantTo("CE-01 ingresar como {$e['usuario']} y llegar a {$e['destino']}");
        $I->ingresarComo($e['usuario']);
        $I->seeAuthentication();
        $I->seeCurrentUrlEquals($e['destino']);
        $I->seeResponseCodeIs(200);
    }

    public function ce02CredencialesInvalidas(FunctionalTester $I): void
    {
        $I->wantTo('CE-02 rechazar credenciales inválidas sin revelar cuál dato falló');
        $I->amOnPage('/login');
        $I->fillField('email', 'admin@clinica.test');
        $I->fillField('password', 'ClaveIncorrecta1');
        $I->click('Ingresar');
        $I->dontSeeAuthentication();
        $I->see('Las credenciales no son válidas o la cuenta está inactiva.');
        $I->seeRecord('audit_logs', ['accion' => 'login_fallido']);
    }

    public function ce03BloqueoPorFuerzaBruta(FunctionalTester $I): void
    {
        $I->wantTo('CE-03 bloquear la cuenta tras 5 intentos fallidos (incluso con la clave correcta)');
        for ($i = 0; $i < 5; $i++) {
            $I->amOnPage('/login');
            $I->fillField('email', 'enfermeria@clinica.test');
            $I->fillField('password', 'intento'.$i);
            $I->click('Ingresar');
        }
        $I->ingresarComo('enfermeria');
        $I->dontSeeAuthentication();
        $I->see('Demasiados intentos fallidos');
        $I->seeRecord('audit_logs', ['accion' => 'login_bloqueado']);
    }

    public function ce04InvitadoRedirigidoAlLogin(FunctionalTester $I): void
    {
        $I->wantTo('CE-04 redirigir al login a un usuario sin sesión');
        foreach (['/panel', '/pacientes', '/farmacia/lotes', '/facturas', '/auditoria', '/portal'] as $url) {
            $I->amOnPage($url);
            $I->seeCurrentUrlEquals('/login');
        }
    }

    protected function matrizPermisos(): array
    {
        return [
            ['usuario' => 'recepcion', 'url' => '/citas/agendar', 'codigo' => 200],
            ['usuario' => 'recepcion', 'url' => '/farmacia/controlados', 'codigo' => 403],
            ['usuario' => 'recepcion', 'url' => '/auditoria', 'codigo' => 403],
            ['usuario' => 'medico', 'url' => '/consultas', 'codigo' => 200],
            ['usuario' => 'medico', 'url' => '/usuarios', 'codigo' => 403],
            ['usuario' => 'medico', 'url' => '/facturas', 'codigo' => 403],
            ['usuario' => 'enfermeria', 'url' => '/vacunacion', 'codigo' => 200],
            ['usuario' => 'enfermeria', 'url' => '/farmacia/conciliaciones', 'codigo' => 403],
            ['usuario' => 'farmacia', 'url' => '/farmacia/controlados', 'codigo' => 200],
            ['usuario' => 'farmacia', 'url' => '/consultas/nueva', 'codigo' => 403],
            ['usuario' => 'facturacion', 'url' => '/cuentas', 'codigo' => 200],
            ['usuario' => 'facturacion', 'url' => '/farmacia/dispensaciones', 'codigo' => 403],
            ['usuario' => 'tutor', 'url' => '/pacientes', 'codigo' => 403],
            ['usuario' => 'admin', 'url' => '/auditoria', 'codigo' => 200],
            ['usuario' => 'admin', 'url' => '/api-tokens', 'codigo' => 200],
        ];
    }

    #[DataProvider('matrizPermisos')]
    public function ce05MatrizDePermisos(FunctionalTester $I, Example $e): void
    {
        $I->wantTo("CE-05 {$e['usuario']} → {$e['url']} responde {$e['codigo']}");
        $I->amLoggedAs($I->usuarioDemo($e['usuario']));
        $I->amOnPage($e['url']);
        $I->seeResponseCodeIs($e['codigo']);
    }

    public function ce05bTutorNoUsaElPanelInterno(FunctionalTester $I): void
    {
        $I->wantTo('CE-05b redirigir al tutor del panel interno a su portal');
        $I->amLoggedAs($I->usuarioDemo('tutor'));
        $I->amOnPage('/panel');
        $I->seeCurrentUrlEquals('/portal');
    }

    public function ce06CierreDeSesion(FunctionalTester $I): void
    {
        $I->wantTo('CE-06 cerrar sesión y no poder volver con el botón atrás');
        $I->ingresarComo('admin');
        $I->seeAuthentication();
        $I->click('Salir');
        $I->dontSeeAuthentication();
        $I->amOnPage('/panel');
        $I->seeCurrentUrlEquals('/login');
    }

    public function ce07CabecerasDeSeguridad(FunctionalTester $I): void
    {
        $I->wantTo('CE-07 enviar cabeceras de seguridad HTTP en las respuestas');
        $I->amOnPage('/login');
        $I->veoCabecera('X-Frame-Options', 'SAMEORIGIN');
        $I->veoCabecera('X-Content-Type-Options', 'nosniff');
    }

    public function ce08RutaInexistente(FunctionalTester $I): void
    {
        $I->wantTo('CE-08 mostrar una página 404 propia sin detalles técnicos');
        $I->amLoggedAs($I->usuarioDemo('admin'));
        $I->amOnPage('/pacientes/999999');
        $I->seeResponseCodeIs(404);
        $I->see('Página no encontrada');
    }
}
