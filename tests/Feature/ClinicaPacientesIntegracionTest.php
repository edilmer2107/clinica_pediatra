<?php

namespace Tests\Feature;

use App\Exceptions\ReglaNegocioException;
use App\Models\Appointment;
use App\Models\Vaccine;
use App\Models\VaccineScheduleDose;
use App\Services\Clinica\CitaService;
use App\Services\Clinica\RecetaService;
use App\Services\Pacientes\PacienteService;
use App\Services\Pacientes\VacunacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Módulos 1 y 2 — Pacientes, vacunación, citas y recetas (integración).
 */
class ClinicaPacientesIntegracionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sembrarRoles();
        $this->actingAs($this->usuario('enfermeria'));
    }

    private function dosis(int $edadDias = 60): VaccineScheduleDose
    {
        $med = $this->medicamento(['es_vacuna' => true, 'unidad' => 'dosis', 'mg_por_unidad' => null]);
        $v = Vaccine::create(['codigo' => 'V'.uniqid(), 'nombre' => 'Pentavalente', 'enfermedades' => 'x', 'via' => 'IM', 'medication_id' => $med->id, 'precio' => 20]);

        return $v->scheduleDoses()->create(['numero_dosis' => 1, 'nombre_dosis' => '1ra', 'edad_dias' => $edadDias, 'tolerancia_dias' => 30, 'grupo_edad' => 'Menor de 1 año', 'orden' => 1]);
    }

    #[TestDox('TI-12 Registro de paciente sin consentimiento informado es rechazado (Ley 29733)')]
    public function test_registro_sin_consentimiento(): void
    {
        $this->expectException(ReglaNegocioException::class);
        app(PacienteService::class)->registrar(
            ['nombres' => 'Ana', 'apellidos' => 'Prueba', 'sexo' => 'F', 'fecha_nacimiento' => today()->subYear()],
            ['dni' => '41111111', 'nombres' => 'Rosa', 'apellidos' => 'Prueba', 'telefono' => '987654321'],
            ['parentesco' => 'Madre'], ['acepta_tratamiento_datos' => false]);
    }

    #[TestDox('TI-13 Aplicar vacuna descuenta exactamente 1 dosis del lote de farmacia')]
    public function test_vacuna_descuenta_stock(): void
    {
        $d = $this->dosis(60);
        $lote = $this->lote($d->vaccine->medication, ['cantidad_actual' => 10]);
        app(VacunacionService::class)->aplicar($this->paciente(70), $d, $lote, auth()->user(), ['fecha_aplicacion' => today()]);
        $this->assertSame(9, $lote->fresh()->cantidad_actual);
    }

    #[TestDox('TI-14 No permite aplicar dos veces la misma dosis')]
    public function test_dosis_duplicada(): void
    {
        $d = $this->dosis(60);
        $lote = $this->lote($d->vaccine->medication);
        $p = $this->paciente(70);
        app(VacunacionService::class)->aplicar($p, $d, $lote, auth()->user());
        $this->expectException(ReglaNegocioException::class);
        app(VacunacionService::class)->aplicar($p, $d, $lote, auth()->user());
    }

    #[TestDox('TI-15 No permite vacunar antes de la edad mínima (dosis a 60 días, niño de 40 días)')]
    public function test_vacuna_antes_de_edad(): void
    {
        $d = $this->dosis(60);
        $this->expectException(ReglaNegocioException::class);
        app(VacunacionService::class)->aplicar($this->paciente(40), $d, $this->lote($d->vaccine->medication), auth()->user());
    }

    #[TestDox('TI-16 No permite vacunar sin consentimiento vigente')]
    public function test_vacuna_sin_consentimiento(): void
    {
        $d = $this->dosis(0);
        $this->expectException(ReglaNegocioException::class);
        app(VacunacionService::class)->aplicar($this->paciente(10, false), $d, $this->lote($d->vaccine->medication), auth()->user());
    }

    private function citaDatos(array $extra = []): array
    {
        $fecha = today()->addDays(3);
        while ($fecha->isSunday()) {
            $fecha->addDay();
        }

        return $extra + ['patient_id' => $this->paciente()->id, 'doctor_id' => $this->usuario('medico')->id,
            'fecha_hora' => $fecha->copy()->setTime(10, 0), 'duracion_minutos' => 30, 'modalidad' => 'presencial', 'servicio' => 'general'];
    }

    #[TestDox('TI-17 Impide dos citas del mismo médico en horarios que se cruzan')]
    public function test_cruce_de_horario(): void
    {
        $d = $this->citaDatos();
        app(CitaService::class)->agendar($d);
        $this->expectException(ReglaNegocioException::class);
        app(CitaService::class)->agendar(['patient_id' => $this->paciente()->id, 'fecha_hora' => $d['fecha_hora']->copy()->addMinutes(15)] + $d);
    }

    #[TestDox('TI-18 Telemedicina genera un enlace de videollamada único')]
    public function test_enlace_telemedicina(): void
    {
        $cita = app(CitaService::class)->agendar($this->citaDatos(['modalidad' => 'telemedicina']));
        $this->assertStringStartsWith(config('clinica.telemedicina_url'), $cita->enlace_telemedicina);
        $this->assertSame('telemedicina', $cita->servicio);
    }

    #[TestDox('TI-19 Cancelación con menos de 24 h es rechazada; con más de 24 h es aceptada')]
    public function test_cancelacion_politica(): void
    {
        $cercana = Appointment::create(['patient_id' => $this->paciente()->id, 'doctor_id' => $this->usuario('medico')->id, 'fecha_hora' => now()->addHours(5),
            'duracion_minutos' => 30, 'modalidad' => 'presencial', 'servicio' => 'general', 'estado' => 'programada']);
        try {
            app(CitaService::class)->cancelar($cercana, 'Prueba');
            $this->fail('Debió rechazarse la cancelación con menos de 24 h');
        } catch (ReglaNegocioException) {
            $this->assertSame('programada', $cercana->fresh()->estado);
        }

        $lejana = app(CitaService::class)->agendar($this->citaDatos());
        app(CitaService::class)->cancelar($lejana, 'Prueba');
        $this->assertSame('cancelada', $lejana->fresh()->estado);
    }

    #[TestDox('TI-20 API de feriados: rechaza una cita el 08/12 (Inmaculada Concepción)')]
    public function test_cita_en_feriado(): void
    {
        config(['clinica.feriados.habilitado' => true]);
        $anio = now()->month === 12 && now()->day >= 8 ? now()->year + 1 : now()->year;
        Http::fake(['*' => Http::response([['date' => "{$anio}-12-08", 'localName' => 'Inmaculada Concepción', 'global' => true]], 200)]);
        $fecha = \Carbon\Carbon::create($anio, 12, 8, 10);
        $this->expectExceptionMessage('feriado nacional');
        app(CitaService::class)->agendar(['fecha_hora' => $fecha] + $this->citaDatos());
    }

    #[TestDox('TI-21 Receta: sobredosis sin justificación es bloqueada')]
    public function test_receta_sobredosis(): void
    {
        $this->actingAs($medico = $this->usuario('medico'));
        $med = $this->medicamento();
        $this->expectExceptionMessage('Debe justificar la dosis');
        app(RecetaService::class)->emitir($this->paciente(1500), $medico, ['peso_kg' => 16, 'items' => [
            ['medication_id' => $med->id, 'metodo_calculo' => 'peso', 'dosis_indicada' => 200, 'frecuencia_horas' => 8, 'duracion_dias' => 5, 'via' => 'oral'],
        ]]);
    }

    #[TestDox('TI-22 Receta: interacción grave (claritromicina + ondansetrón) es bloqueada sin justificación')]
    public function test_receta_interaccion_grave(): void
    {
        $this->actingAs($medico = $this->usuario('medico'));
        \App\Models\DrugInteraction::create(['principio_a' => 'claritromicina', 'principio_b' => 'ondansetron', 'severidad' => 'grave', 'descripcion' => 'QT prolongado']);
        $a = $this->medicamento(['principio_activo' => 'claritromicina', 'dosis_min_mg_kg_dia' => 15, 'dosis_max_mg_kg_dia' => 15]);
        $b = $this->medicamento(['principio_activo' => 'ondansetron', 'dosis_min_mg_kg_dia' => 0.15, 'dosis_max_mg_kg_dia' => 0.45, 'dosis_max_diaria_mg' => 24]);
        $this->expectExceptionMessage('Interacción medicamentosa GRAVE');
        app(RecetaService::class)->emitir($this->paciente(1500), $medico, ['peso_kg' => 16, 'items' => [
            ['medication_id' => $a->id, 'metodo_calculo' => 'peso', 'dosis_indicada' => 15, 'frecuencia_horas' => 12, 'duracion_dias' => 7, 'via' => 'oral'],
            ['medication_id' => $b->id, 'metodo_calculo' => 'peso', 'dosis_indicada' => 0.3, 'frecuencia_horas' => 8, 'duracion_dias' => 2, 'via' => 'oral'],
        ]]);
    }

    #[TestDox('TI-23 Receta: respeta la alergia registrada del paciente')]
    public function test_receta_alergia(): void
    {
        $this->actingAs($medico = $this->usuario('medico'));
        $med = $this->medicamento();
        $p = $this->paciente(1500);
        $p->update(['alergias' => 'Amoxicilina']);
        $this->expectExceptionMessage('alérgico');
        app(RecetaService::class)->emitir($p, $medico, ['peso_kg' => 16, 'items' => [
            ['medication_id' => $med->id, 'metodo_calculo' => 'peso', 'dosis_indicada' => 50, 'frecuencia_horas' => 8, 'duracion_dias' => 5, 'via' => 'oral'],
        ]]);
    }
}
