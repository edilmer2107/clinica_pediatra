<?php

namespace Tests\Unit;

use App\Models\Appointment;
use App\Models\Patient;
use App\Reportes\Facturacion\CuentasPorCobrar;
use App\Services\Clinica\CitaService;
use App\Services\Clinica\LaboratorioService;
use App\Services\Clinica\PlantillaHistoriaService;
use App\Services\Facturacion\FacturacionService;
use App\Services\Farmacia\ConciliacionService;
use App\Services\Pacientes\DesarrolloService;
use App\Services\Pacientes\Psc35Service;
use App\Services\Pacientes\VacunacionService;
use App\Services\Pagos\MercadoPagoService;
use App\Services\Portal\SmsGateway;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Reglas de negocio de los cinco módulos (sin base de datos).
 */
class ReglasNegocioTest extends TestCase
{
    // ---------- Política de 24 horas (Módulo 2) ----------
    public static function limitesPolitica(): array
    {
        return [
            '24 h exactas (permitido)' => [24 * 60, true],
            '23 h 59 min (no permitido)' => [24 * 60 - 1, false],
            '48 h (permitido)' => [48 * 60, true],
        ];
    }

    #[DataProvider('limitesPolitica')]
    #[TestDox('TU-18 Política de cancelación: $minutos minutos antes')]
    public function test_politica_24_horas(int $minutos, bool $permitido): void
    {
        $ahora = now()->startOfMinute();
        $cita = new Appointment(['fecha_hora' => $ahora->copy()->addMinutes($minutos)]);
        $this->assertSame($permitido, CitaService::dentroDePolitica($cita, $ahora));
    }

    // ---------- Estado de vacunas (Módulo 1) ----------
    #[TestDox('TU-19 Estado de una dosis según la edad (dosis a 60 días, tolerancia 30)')]
    public function test_estado_de_dosis(): void
    {
        $this->assertSame('futura', VacunacionService::estado(20, 60, 30));
        $this->assertSame('proxima', VacunacionService::estado(40, 60, 30));
        $this->assertSame('pendiente', VacunacionService::estado(57, 60, 30));
        $this->assertSame('pendiente', VacunacionService::estado(90, 60, 30));
        $this->assertSame('vencida', VacunacionService::estado(91, 60, 30));
    }

    // ---------- PSC-35 (Módulo 1) ----------
    private function respuestas(int $total, array $fijas = []): array
    {
        $r = array_fill(1, 35, 0);
        foreach ($fijas as $i => $v) {
            $r[$i] = $v;
        }
        $falta = $total - array_sum($r);
        foreach ([1, 2, 3, 5, 6, 10, 12, 15, 17, 18, 20, 21, 23, 24, 25, 26, 28, 30] as $i) {
            if ($falta <= 0) {
                break;
            }
            $sumar = min(2 - $r[$i], $falta);
            $r[$i] += $sumar;
            $falta -= $sumar;
        }

        return $r;
    }

    #[TestDox('TU-20 PSC-35 (6 a 16 años): puntaje 28 es positivo y 27 es negativo')]
    public function test_psc35_punto_de_corte_escolar(): void
    {
        $s = new Psc35Service();
        $this->assertTrue($s->evaluar($this->respuestas(28), 8)['positivo']);
        $this->assertFalse($s->evaluar($this->respuestas(27), 8)['positivo']);
    }

    #[TestDox('TU-21 PSC-35 (4 a 5 años): el punto de corte es 24')]
    public function test_psc35_punto_de_corte_preescolar(): void
    {
        $s = new Psc35Service();
        $this->assertTrue($s->evaluar($this->respuestas(24), 5)['positivo']);
        $this->assertFalse($s->evaluar($this->respuestas(23), 5)['positivo']);
    }

    #[TestDox('TU-22 PSC-35: subescala de atención ≥ 7 marca positivo aunque el total sea bajo')]
    public function test_psc35_subescala_atencion(): void
    {
        $r = $this->respuestas(0, [4 => 2, 7 => 2, 8 => 2, 9 => 1]);
        $res = (new Psc35Service())->evaluar($r, 9);
        $this->assertSame(7, $res['puntaje_atencion']);
        $this->assertTrue($res['positivo']);
    }

    #[TestDox('TU-23 PSC-35 rechaza edades fuera de 4-16 años y respuestas inválidas')]
    public function test_psc35_entradas_invalidas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Psc35Service())->evaluar(array_fill(1, 35, 0), 3);
    }

    #[TestDox('TU-24 PSC-35 rechaza una respuesta con valor 3')]
    public function test_psc35_valor_invalido(): void
    {
        $respuestas = array_fill(1, 35, 0);
        $respuestas[10] = 3;
        $this->expectException(InvalidArgumentException::class);
        (new Psc35Service())->evaluar($respuestas, 8);
    }

    // ---------- Plantilla por edad (Módulo 2) ----------
    public static function limitesPlantilla(): array
    {
        return [
            '28 días → neonato' => [28, 'neonato'],
            '29 días → lactante' => [29, 'lactante'],
            '2 años → preescolar' => [731, 'preescolar'],
            '6 años → escolar' => [2192, 'escolar'],
            '12 años → adolescente' => [4384, 'adolescente'],
        ];
    }

    #[DataProvider('limitesPlantilla')]
    #[TestDox('TU-25 Plantilla de historia clínica por edad: $dias días')]
    public function test_plantilla_por_edad(int $dias, string $esperada): void
    {
        $p = new Patient(['fecha_nacimiento' => today()->subDays($dias)]);
        $this->assertSame($esperada, PlantillaHistoriaService::determinar($p, today()));
    }

    // ---------- Hitos del desarrollo ----------
    #[TestDox('TU-26 Hito no logrado genera alerta solo después de la edad límite')]
    public function test_alerta_hito(): void
    {
        $this->assertFalse(DesarrolloService::esAlerta(false, 18, 18));
        $this->assertTrue(DesarrolloService::esAlerta(false, 19, 18));
        $this->assertFalse(DesarrolloService::esAlerta(true, 30, 18));
    }

    // ---------- Laboratorio ----------
    #[TestDox('TU-27 Valor anormal fuera del rango de referencia (Hb 11.0-14.5)')]
    public function test_valor_anormal(): void
    {
        $this->assertFalse(LaboratorioService::esAnormal(11.0, 11.0, 14.5));
        $this->assertTrue(LaboratorioService::esAnormal(10.99, 11.0, 14.5));
        $this->assertTrue(LaboratorioService::esAnormal(14.51, 11.0, 14.5));
        $this->assertFalse(LaboratorioService::esAnormal(null, 11.0, 14.5));
    }

    // ---------- Conciliación (Módulo 3) ----------
    #[TestDox('TU-28 Consistencia de inventario: 1000 unidades teóricas y 10 de diferencia = 99.00 %')]
    public function test_calculo_consistencia(): void
    {
        $this->assertSame(99.0, ConciliacionService::calcularConsistencia(1000, 10));
        $this->assertSame(100.0, ConciliacionService::calcularConsistencia(0, 0));
    }

    #[TestDox('TU-29 Requisito: la consistencia debe ser SUPERIOR al 99 % (99.00 % no cumple)')]
    public function test_consistencia_exactamente_99_no_cumple(): void
    {
        $filas = [['#1', '01/12/2026', 'Med', 'L1', 'A-1', 1000, 990, -10]];
        $resumen = (new \App\Reportes\Farmacia\Conciliacion())->resumen([], $filas);
        $this->assertStringContainsString('NO cumple', $resumen['Consistencia']);
    }

    // ---------- Facturación (Módulo 4) ----------
    #[TestDox('TU-30 Totales con IGV incluido: S/ 118 → op. gravada 100 e IGV 18')]
    public function test_totales_igv(): void
    {
        $cargos = [(object) ['tipo' => 'consulta', 'subtotal' => 60], (object) ['tipo' => 'medicamento', 'subtotal' => 58]];
        $t = FacturacionService::calcularTotales($cargos);
        $this->assertSame(['servicios' => 60.0, 'medicamentos' => 58.0, 'total' => 118.0, 'subtotal' => 100.0, 'igv' => 18.0], $t);
    }

    #[TestDox('TU-31 Antigüedad de saldos: 30 → 0-30, 31 → 31-60, 90 → 61-90, 91 → más de 90')]
    public function test_tramos_antiguedad(): void
    {
        $this->assertSame('0-30', CuentasPorCobrar::tramo(30));
        $this->assertSame('31-60', CuentasPorCobrar::tramo(31));
        $this->assertSame('61-90', CuentasPorCobrar::tramo(90));
        $this->assertSame('90+', CuentasPorCobrar::tramo(91));
    }

    // ---------- Pasarela y comunicación ----------
    #[TestDox('TU-32 Firma HMAC-SHA256 del webhook: válida se acepta, alterada se rechaza')]
    public function test_firma_webhook(): void
    {
        $ts = '1742505638683';
        $firma = 'ts='.$ts.',v1='.hash_hmac('sha256', "id:123456;request-id:req-1;ts:{$ts};", 'secreto');
        $this->assertTrue(MercadoPagoService::firmaValida($firma, 'req-1', '123456', 'secreto'));
        $this->assertFalse(MercadoPagoService::firmaValida($firma, 'req-1', '999999', 'secreto'));
        $this->assertFalse(MercadoPagoService::firmaValida('ts=1,v1=abc', 'req-1', '123456', 'secreto'));
        $this->assertFalse(MercadoPagoService::firmaValida(null, null, '123456', 'secreto'));
    }

    #[TestDox('TU-33 Normalización de celular peruano a formato internacional +51')]
    public function test_normaliza_celular(): void
    {
        $sms = new SmsGateway();
        $this->assertSame('+51987654321', $sms->normalizar('987 654 321'));
        $this->assertSame('+51987654321', $sms->normalizar('+51987654321'));
    }
}
