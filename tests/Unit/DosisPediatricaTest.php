<?php

namespace Tests\Unit;

use App\Models\Medication;
use App\Services\Clinica\DosisPediatricaService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Módulo 2 — Prescripción con validación de dosis pediátrica.
 */
class DosisPediatricaTest extends TestCase
{
    private DosisPediatricaService $dosis;

    private Medication $amoxicilina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dosis = new DosisPediatricaService();
        $this->amoxicilina = new Medication([
            'nombre' => 'Amoxicilina', 'principio_activo' => 'amoxicilina', 'mg_por_unidad' => 3000, 'mg_por_ml' => 50,
            'dosis_min_mg_kg_dia' => 40, 'dosis_max_mg_kg_dia' => 90, 'dosis_max_diaria_mg' => 3000,
        ]);
    }

    #[TestDox('TU-11 Cálculo por peso: 16 kg × 50 mg/kg/día c/8 h × 10 d = 800 mg/día, 266.667 mg/toma, 5.33 mL, 3 frascos')]
    public function test_calculo_por_peso(): void
    {
        $r = $this->dosis->calcular($this->amoxicilina, 'peso', 50, 16, null, 8, 10);
        $this->assertSame(800.0, $r['dosis_diaria_mg']);
        $this->assertEqualsWithDelta(266.667, $r['dosis_por_toma_mg'], 0.001);
        $this->assertSame(5.33, $r['volumen_por_toma_ml']);
        $this->assertSame(3, $r['tomas_dia']);
        $this->assertSame(3, $r['cantidad']);
        $this->assertFalse($r['alerta_dosis']);
    }

    public static function limitesDosis(): array
    {
        return [
            'mínimo exacto 40 (sin alerta)' => [40, false],
            '39.99 (bajo el mínimo)' => [39.99, true],
            'máximo exacto 90 (sin alerta)' => [90, false],
            '90.01 (excede el máximo)' => [90.01, true],
        ];
    }

    #[DataProvider('limitesDosis')]
    #[TestDox('TU-12 Valores límite del rango terapéutico (10 kg): $mgKgDia mg/kg/día')]
    public function test_limites_rango_terapeutico(float $mgKgDia, bool $alerta): void
    {
        $r = $this->dosis->calcular($this->amoxicilina, 'peso', $mgKgDia, 10, null, 8, 7);
        $this->assertSame($alerta, $r['alerta_dosis']);
    }

    #[TestDox('TU-13 Alerta por dosis máxima absoluta: 40 kg × 90 mg/kg/día = 3600 mg > 3000 mg/día')]
    public function test_dosis_maxima_absoluta(): void
    {
        $r = $this->dosis->calcular($this->amoxicilina, 'peso', 90, 40, null, 12, 7);
        $this->assertTrue($r['alerta_dosis']);
        $this->assertStringContainsString('dosis máxima absoluta', implode(' ', $r['alertas']));
    }

    #[TestDox('TU-14 Superficie corporal (Mosteller): 16 kg y 100 cm → 0.667 m²')]
    public function test_superficie_corporal(): void
    {
        $this->assertSame(0.667, DosisPediatricaService::superficieCorporal(16, 100));
    }

    #[TestDox('TU-15 Cálculo por superficie corporal exige la talla')]
    public function test_superficie_requiere_talla(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->dosis->calcular($this->amoxicilina, 'sc', 100, 16, null, 8, 5);
    }

    #[TestDox('TU-16 Rechaza frecuencias que no dividen las 24 horas (c/5 h)')]
    public function test_frecuencia_invalida(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->dosis->calcular($this->amoxicilina, 'peso', 50, 16, null, 5, 5);
    }

    #[TestDox('TU-17 Rechaza peso cero o negativo')]
    public function test_peso_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->dosis->calcular($this->amoxicilina, 'peso', 50, 0, null, 8, 5);
    }
}
