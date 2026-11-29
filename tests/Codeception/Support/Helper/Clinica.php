<?php

namespace Tests\Codeception\Support\Helper;

use App\Models\User;
use Codeception\Module;
use Codeception\TestInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Utilidades compartidas: ingreso por formulario con las cuentas demo.
 */
class Clinica extends Module
{
    public const CLAVE = 'Clinica2026!';

    /** Limpia el limitador de intentos de login entre pruebas. */
    public function _before(TestInterface $test): void
    {
        Cache::flush();
    }

    /** Verifica una cabecera HTTP de la última respuesta. */
    public function veoCabecera(string $nombre, ?string $contiene = null): void
    {
        $valor = $this->getModule('Laravel')->client->getInternalResponse()->getHeader($nombre);
        $this->assertNotNull($valor, "No se encontró la cabecera {$nombre}");
        if ($contiene !== null) {
            $this->assertStringContainsString($contiene, $valor);
        }
    }

    public function ingresarComo(string $usuario): void
    {
        $I = $this->getModule('Laravel');
        $I->amOnPage('/login');
        $I->fillField('email', "{$usuario}@clinica.test");
        $I->fillField('password', self::CLAVE);
        $I->click('Ingresar');
    }

    public function usuarioDemo(string $usuario): User
    {
        return User::where('email', "{$usuario}@clinica.test")->firstOrFail();
    }
}
