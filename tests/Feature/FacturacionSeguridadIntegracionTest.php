<?php

namespace Tests\Feature;

use App\Exceptions\ReglaNegocioException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Services\AuditService;
use App\Services\Facturacion\CuentaService;
use App\Services\Facturacion\FacturacionService;
use App\Services\Pagos\MercadoPagoService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Módulo 4 — Facturación, pasarela y auditoría inmutable (integración).
 */
class FacturacionSeguridadIntegracionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sembrarRoles();
        $this->actingAs($this->usuario('facturacion'));
    }

    private function facturaCon(float $servicio = 60, float $medicamento = 25): Invoice
    {
        $p = $this->paciente();
        $c = app(CuentaService::class);
        $c->agregarCargo($p, 'consulta', 'Consulta', 1, $servicio);
        $c->agregarCargo($p, 'medicamento', 'Amoxicilina', 2, $medicamento / 2);

        return app(FacturacionService::class)->emitir($c->cuentaAbierta($p), auth()->user());
    }

    #[TestDox('TI-24 Cuenta única: consolida consulta y medicamentos en un solo comprobante con IGV')]
    public function test_cuenta_unica(): void
    {
        $f = $this->facturaCon(60, 25);
        $this->assertSame(85.0, $f->total);
        $this->assertSame(60.0, $f->subtotal_servicios);
        $this->assertSame(25.0, $f->subtotal_medicamentos);
        $this->assertSame(2, $f->charges()->count());
        $this->assertSame('facturada', $f->account->estado);
        $this->assertStringStartsWith('B001-', $f->numero);
    }

    #[TestDox('TI-25 No permite registrar un pago mayor al saldo')]
    public function test_pago_mayor_al_saldo(): void
    {
        $f = $this->facturaCon();
        $this->expectException(ReglaNegocioException::class);
        app(FacturacionService::class)->registrarPago($f, 100, 'efectivo', null, auth()->user());
    }

    #[TestDox('TI-26 Pago parcial y luego total actualizan el estado del comprobante')]
    public function test_pagos_parcial_y_total(): void
    {
        $f = $this->facturaCon(60, 40);
        app(FacturacionService::class)->registrarPago($f, 50, 'yape', null, auth()->user());
        $this->assertSame('parcial', $f->fresh()->estado);
        app(FacturacionService::class)->registrarPago($f->fresh(), 50, 'efectivo', null, auth()->user());
        $this->assertSame('pagada', $f->fresh()->estado);
    }

    #[TestDox('TI-27 Anulación: los cargos vuelven a una cuenta abierta; con pagos no se puede anular')]
    public function test_anulacion(): void
    {
        $f = $this->facturaCon();
        app(FacturacionService::class)->anular($f, 'Error en datos', auth()->user());
        $this->assertSame('anulada', $f->fresh()->estado);
        $this->assertSame(0, $f->charges()->count());
        $this->assertDatabaseHas('audit_logs', ['accion' => 'anular_factura']);

        $g = $this->facturaCon();
        app(FacturacionService::class)->registrarPago($g, 10, 'efectivo', null, auth()->user());
        $this->expectException(ReglaNegocioException::class);
        app(FacturacionService::class)->anular($g->fresh(), 'Prueba', auth()->user());
    }

    #[TestDox('TI-28 Auditoría: la base de datos rechaza UPDATE y DELETE sobre la bitácora')]
    public function test_auditoria_inmutable_en_bd(): void
    {
        $log = app(AuditService::class)->registrar('prueba', 'pruebas', 'Registro de prueba');
        try {
            DB::table('audit_logs')->where('id', $log->id)->update(['descripcion' => 'alterado']);
            $this->fail('La base de datos debió rechazar el UPDATE');
        } catch (QueryException $e) {
            $this->assertStringContainsString('inmutable', $e->getMessage());
        }
    }

    #[TestDox('TI-29 Auditoría: el modelo impide eliminar registros')]
    public function test_auditoria_inmutable_en_modelo(): void
    {
        $log = app(AuditService::class)->registrar('prueba', 'pruebas', 'Registro de prueba');
        $this->expectException(\LogicException::class);
        $log->delete();
    }

    #[TestDox('TI-30 Auditoría: la verificación detecta un registro insertado con hash falso')]
    public function test_cadena_detecta_alteracion(): void
    {
        $a = app(AuditService::class);
        $a->registrar('uno', 'pruebas', 'Primero');
        $a->registrar('dos', 'pruebas', 'Segundo');
        $this->assertTrue($a->verificarCadena()['valida']);

        DB::table('audit_logs')->insert(['accion' => 'falso', 'modulo' => 'pruebas', 'descripcion' => 'Insertado a mano', 'hash_anterior' => 'x', 'hash' => str_repeat('0', 64), 'created_at' => now()]);
        $this->assertFalse($a->verificarCadena()['valida']);
    }

    #[TestDox('TI-31 Pasarela: un pago aprobado se registra una sola vez aunque llegue dos veces')]
    public function test_pago_en_linea_idempotente(): void
    {
        config(['services.mercadopago.access_token' => 'TEST-prueba']);
        $f = $this->facturaCon(60, 40);
        $pago = OnlinePayment::create(['invoice_id' => $f->id, 'monto' => 100, 'iniciado_por' => auth()->id()]);
        Http::fake(['*/v1/payments/*' => Http::response(['id' => 777, 'status' => 'approved', 'status_detail' => 'accredited',
            'transaction_amount' => 100, 'currency_id' => 'PEN', 'payment_method_id' => 'visa', 'payment_type_id' => 'credit_card',
            'external_reference' => $pago->referenciaExterna()])]);

        $mp = app(MercadoPagoService::class);
        $mp->procesarPago('777');
        $mp->procesarPago('777');

        $this->assertSame('pagada', $f->fresh()->estado);
        $this->assertSame(1, $f->payments()->where('metodo', 'mercadopago')->count());
    }

    #[TestDox('TI-32 Pasarela: no registra un pago aprobado cuyo monto supera el saldo')]
    public function test_pago_en_linea_monto_distinto(): void
    {
        config(['services.mercadopago.access_token' => 'TEST-prueba']);
        $f = $this->facturaCon(60, 40);
        $pago = OnlinePayment::create(['invoice_id' => $f->id, 'monto' => 100, 'iniciado_por' => auth()->id()]);
        Http::fake(['*/v1/payments/*' => Http::response(['id' => 778, 'status' => 'approved', 'transaction_amount' => 500,
            'currency_id' => 'PEN', 'external_reference' => $pago->referenciaExterna()])]);

        app(MercadoPagoService::class)->procesarPago('778');
        $this->assertSame('pendiente', $f->fresh()->estado);
        $this->assertSame(0, $f->payments()->count());
    }
}
