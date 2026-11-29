<?php

namespace Tests\Unit;

use App\Services\Pacientes\PercentilOmsService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Módulo 1 — Cálculo automatizado de percentiles OMS (método LMS).
 */
class PercentilOmsTest extends TestCase
{
    private PercentilOmsService $oms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->oms = new PercentilOmsService();
    }

    #[TestDox('TU-01 La mediana OMS (peso al nacer, niño: 3.3464 kg) da Z = 0 y percentil 50')]
    public function test_mediana_da_z_cero(): void
    {
        $this->assertEqualsWithDelta(0.0, $this->oms->zScore('wfa', 'M', 0, 3.3464), 0.01);
        $this->assertSame(50.0, $this->oms->percentil(0));
    }

    #[TestDox('TU-02 El valor para Z = −2 a los 12 meses (niño) coincide con la tabla OMS (7.7 kg)')]
    public function test_valor_menos_dos_de_coincide_con_tabla_oms(): void
    {
        $this->assertEqualsWithDelta(7.7, $this->oms->valorParaZ('wfa', 'M', 365, -2), 0.05);
    }

    #[TestDox('TU-03 Percentiles de referencia: Z −1.881 ≈ P3 y Z +1.881 ≈ P97')]
    public function test_percentiles_de_referencia(): void
    {
        $this->assertEqualsWithDelta(3.0, $this->oms->percentil(-1.881), 0.1);
        $this->assertEqualsWithDelta(97.0, $this->oms->percentil(1.881), 0.1);
    }

    #[TestDox('TU-04 Cálculo con edad exacta: el resultado cambia entre 365 y 380 días para el mismo peso')]
    public function test_interpolacion_por_edad_exacta(): void
    {
        $this->assertGreaterThan($this->oms->zScore('wfa', 'F', 380, 9.0), $this->oms->zScore('wfa', 'F', 365, 9.0));
    }

    /** Valores límite del umbral de alerta (Z = −2) */
    public static function limitesPesoBajo(): array
    {
        return [
            'Z −1.99 (sin alerta)' => [-1.99, false],
            'Z −2.00 (sin alerta, el límite no se incluye)' => [-2.00, false],
            'Z −2.01 (alerta bajo peso)' => [-2.01, true],
        ];
    }

    #[DataProvider('limitesPesoBajo')]
    #[TestDox('TU-05 Valores límite de alerta por peso bajo: $z')]
    public function test_limite_alerta_peso_bajo(float $z, bool $alerta): void
    {
        $alertas = $this->oms->alertasPorRango(['z_peso_edad' => $z]);
        $this->assertSame($alerta, $alertas !== []);
    }

    #[TestDox('TU-06 IMC: Z > +2 es sobrepeso y Z > +3 es obesidad')]
    public function test_alerta_sobrepeso_y_obesidad(): void
    {
        $this->assertStringContainsString('Sobrepeso', $this->oms->alertasPorRango(['z_imc_edad' => 2.5])[0]['mensaje']);
        $this->assertStringContainsString('Obesidad', $this->oms->alertasPorRango(['z_imc_edad' => 3.2])[0]['mensaje']);
    }

    #[TestDox('TU-07 Cruce de percentiles: de Z 0.11 a −2.30 se cruzan 3 líneas (P50, P15, P3)')]
    public function test_lineas_cruzadas(): void
    {
        $this->assertSame(3, PercentilOmsService::lineasCruzadas(0.11, -2.30));
        $this->assertSame(1, PercentilOmsService::lineasCruzadas(-0.61, -1.40));
        $this->assertSame(0, PercentilOmsService::lineasCruzadas(0.10, 0.50));
    }

    #[TestDox('TU-08 IMC = peso / talla² (16 kg y 100 cm → 16.00)')]
    public function test_calculo_imc(): void
    {
        $this->assertSame(16.0, PercentilOmsService::imc(16, 100));
    }

    #[TestDox('TU-09 Rechaza edades fuera del rango OMS 0-60 meses y medidas no positivas')]
    public function test_rechaza_entradas_invalidas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->oms->zScore('wfa', 'M', 1857, 20);
    }

    #[TestDox('TU-10 Rechaza peso igual a cero')]
    public function test_rechaza_peso_cero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->oms->zScore('wfa', 'M', 100, 0);
    }
}
