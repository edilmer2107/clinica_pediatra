<?php

namespace Tests\Feature;

use App\Exceptions\ReglaNegocioException;
use App\Models\ControlledDrugEntry;
use App\Models\Prescription;
use App\Services\Farmacia\ControladosService;
use App\Services\Farmacia\DispensacionService;
use App\Services\Farmacia\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Módulo 3 — Farmacia e inventario (integración con PostgreSQL).
 */
class FarmaciaIntegracionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sembrarRoles();
        $this->actingAs($this->usuario('farmaceutico'));
    }

    private function receta(int $cantidad = 2, ?\App\Models\Medication $med = null): Prescription
    {
        $med ??= $this->medicamento();
        $p = $this->paciente();
        $r = Prescription::create(['patient_id' => $p->id, 'doctor_id' => $this->usuario('medico')->id, 'peso_kg' => 15, 'estado' => 'emitida']);
        $r->items()->create(['medication_id' => $med->id, 'metodo_calculo' => 'peso', 'dosis_indicada' => 50, 'dosis_diaria_mg' => 750,
            'frecuencia_horas' => 8, 'dosis_por_toma_mg' => 250, 'duracion_dias' => 7, 'via' => 'oral', 'cantidad' => $cantidad]);

        return $r->load('items', 'patient.tutors');
    }

    #[TestDox('TI-01 FEFO: sugiere el lote que vence primero y excluye vencidos y en cuarentena')]
    public function test_fefo(): void
    {
        $m = $this->medicamento();
        $tarde = $this->lote($m, ['fecha_vencimiento' => today()->addYear()]);
        $pronto = $this->lote($m, ['fecha_vencimiento' => today()->addMonth()]);
        $this->lote($m, ['fecha_vencimiento' => today()->subDay()]);
        $this->lote($m, ['fecha_vencimiento' => today()->addDays(5), 'estado' => 'cuarentena']);

        $lotes = app(InventarioService::class)->lotesFefo($m);
        $this->assertSame([$pronto->id, $tarde->id], $lotes->pluck('id')->all());
    }

    #[TestDox('TI-02 Bloquea descontar stock de un lote vencido')]
    public function test_bloquea_lote_vencido(): void
    {
        $lote = $this->lote($this->medicamento(), ['fecha_vencimiento' => today()->subDay()]);
        $this->expectException(ReglaNegocioException::class);
        app(InventarioService::class)->descontar($lote, 1, 'dispensacion');
    }

    #[TestDox('TI-03 Bloquea descontar stock de un lote en cuarentena')]
    public function test_bloquea_lote_cuarentena(): void
    {
        $lote = $this->lote($this->medicamento(), ['estado' => 'cuarentena']);
        $this->expectException(ReglaNegocioException::class);
        app(InventarioService::class)->descontar($lote, 1, 'dispensacion');
    }

    #[TestDox('TI-04 Al agotar el stock el lote pasa a estado agotado y queda el movimiento')]
    public function test_lote_agotado(): void
    {
        $lote = $this->lote($this->medicamento(), ['cantidad_actual' => 2]);
        $actualizado = app(InventarioService::class)->descontar($lote, 2, 'dispensacion');
        $this->assertSame(0, $actualizado->cantidad_actual);
        $this->assertSame('agotado', $actualizado->estado);
        $this->assertDatabaseHas('inventory_movements', ['lot_id' => $lote->id, 'cantidad' => -2, 'saldo_lote' => 0]);
    }

    #[TestDox('TI-05 Dispensación: rechaza un medicamento distinto al prescrito')]
    public function test_rechaza_medicamento_distinto(): void
    {
        $r = $this->receta();
        $otro = $this->medicamento();
        $lote = $this->lote($otro);
        $this->expectException(ReglaNegocioException::class);
        app(DispensacionService::class)->dispensar($r, [['prescription_item_id' => $r->items[0]->id, 'medication_id' => $otro->id, 'lot_id' => $lote->id, 'cantidad' => 1]], auth()->user(), null);
    }

    #[TestDox('TI-06 Dispensación: rechaza una cantidad mayor a la prescrita (3 > 2)')]
    public function test_rechaza_cantidad_excesiva(): void
    {
        $r = $this->receta(2);
        $lote = $this->lote($r->items[0]->medication);
        $this->expectException(ReglaNegocioException::class);
        app(DispensacionService::class)->dispensar($r, [['prescription_item_id' => $r->items[0]->id, 'medication_id' => $r->items[0]->medication_id, 'lot_id' => $lote->id, 'cantidad' => 3]], auth()->user(), null);
    }

    #[TestDox('TI-07 Dispensación válida: descuenta stock, carga la cuenta única y completa la receta')]
    public function test_dispensacion_valida(): void
    {
        $r = $this->receta(2);
        $lote = $this->lote($r->items[0]->medication, ['cantidad_actual' => 10]);
        app(DispensacionService::class)->dispensar($r, [['prescription_item_id' => $r->items[0]->id, 'medication_id' => $r->items[0]->medication_id, 'lot_id' => $lote->id, 'cantidad' => 2]], auth()->user(), $r->patient->tutors[0]->id);

        $this->assertSame(8, $lote->fresh()->cantidad_actual);
        $this->assertSame('dispensada', $r->fresh()->estado);
        $this->assertDatabaseHas('charges', ['patient_id' => $r->patient_id, 'tipo' => 'medicamento', 'subtotal' => 25.00]);
    }

    #[TestDox('TI-08 Controlados: exige identificar al tutor que retira')]
    public function test_controlado_exige_tutor(): void
    {
        $med = $this->medicamento(['es_controlado' => true, 'tipo_control' => 'psicotropico', 'principio_activo' => 'diazepam']);
        $r = $this->receta(1, $med);
        $lote = $this->lote($med);
        $this->expectException(ReglaNegocioException::class);
        app(DispensacionService::class)->dispensar($r, [['prescription_item_id' => $r->items[0]->id, 'medication_id' => $med->id, 'lot_id' => $lote->id, 'cantidad' => 1]], auth()->user(), null);
    }

    #[TestDox('TI-09 Libro de controlados: saldo acumulado y rechazo de saldo negativo')]
    public function test_libro_controlados_saldo(): void
    {
        $med = $this->medicamento(['es_controlado' => true, 'tipo_control' => 'estupefaciente']);
        $lote = $this->lote($med);
        $s = app(ControladosService::class);
        $s->registrar($med, $lote, 'entrada', 10, auth()->id());
        $s->registrar($med, $lote, 'salida', 4, auth()->id(), ['tutor_dni' => '12345678']);
        $this->assertSame(6, $s->saldoActual($med));

        $this->expectException(ReglaNegocioException::class);
        $s->registrar($med, $lote, 'salida', 7, auth()->id(), ['tutor_dni' => '12345678']);
    }

    #[TestDox('TI-10 Libro de controlados: la salida exige el DNI del tutor')]
    public function test_salida_controlado_sin_dni(): void
    {
        $med = $this->medicamento(['es_controlado' => true, 'tipo_control' => 'estupefaciente']);
        $lote = $this->lote($med);
        app(ControladosService::class)->registrar($med, $lote, 'entrada', 5, auth()->id());
        $this->expectException(ReglaNegocioException::class);
        app(ControladosService::class)->registrar($med, $lote, 'salida', 1, auth()->id());
        $this->assertSame(1, ControlledDrugEntry::count());
    }

    #[TestDox('TI-11 Dispensación de controlado queda registrada en la auditoría')]
    public function test_controlado_auditado(): void
    {
        $med = $this->medicamento(['es_controlado' => true, 'tipo_control' => 'psicotropico', 'principio_activo' => 'diazepam']);
        $lote = $this->lote($med);
        app(ControladosService::class)->registrar($med, $lote, 'entrada', 5, auth()->id());
        $r = $this->receta(1, $med);
        app(DispensacionService::class)->dispensar($r, [['prescription_item_id' => $r->items[0]->id, 'medication_id' => $med->id, 'lot_id' => $lote->id, 'cantidad' => 1]], auth()->user(), $r->patient->tutors[0]->id);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'dispensacion_controlado']);
    }
}
