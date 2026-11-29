<?php

namespace Tests;

use App\Models\Lot;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Siembra roles y permisos (necesarios para usuarios y middleware). */
    protected function sembrarRoles(): void
    {
        $this->seed(\Database\Seeders\RolesPermisosSeeder::class);
    }

    protected function usuario(string $rol = 'administrador', array $datos = []): User
    {
        static $n = 0;
        $n++;
        $u = User::create($datos + [
            'name' => ucfirst($rol)." Prueba {$n}", 'email' => "{$rol}{$n}@prueba.test",
            'password' => 'Clinica2026!', 'activo' => true,
        ]);
        $u->assignRole($rol);

        return $u;
    }

    protected function paciente(int $edadDias = 400, bool $consentimiento = true, string $sexo = 'M', array $datos = []): Patient
    {
        static $n = 0;
        $n++;
        $p = Patient::create($datos + [
            'nombres' => "Niño{$n}", 'apellidos' => 'Prueba Test', 'sexo' => $sexo,
            'fecha_nacimiento' => today()->subDays($edadDias),
        ]);
        $t = Tutor::create(['dni' => str_pad((string) (60000000 + $n), 8, '0'), 'nombres' => 'Tutor', 'apellidos' => "Prueba {$n}", 'telefono' => '987654321', 'email' => "tutor{$n}@prueba.test"]);
        $p->tutors()->attach($t->id, ['parentesco' => 'Madre', 'es_principal' => true, 'puede_retirar_medicamentos' => true]);
        if ($consentimiento) {
            $p->consents()->create(['tutor_id' => $t->id, 'version' => '1.0', 'acepta_tratamiento_datos' => true,
                'acepta_atencion_medica' => true, 'acepta_notificaciones' => true, 'aceptado_at' => now()]);
        }

        return $p->fresh('tutors');
    }

    protected function medicamento(array $datos = []): Medication
    {
        static $n = 0;
        $n++;

        return Medication::create($datos + [
            'codigo' => "TST-{$n}", 'nombre' => "Amoxicilina{$n}", 'principio_activo' => 'amoxicilina', 'concentracion' => '250 mg/5 mL',
            'forma_farmaceutica' => 'Suspensión oral', 'unidad' => 'frasco', 'mg_por_unidad' => 3000, 'mg_por_ml' => 50,
            'dosis_min_mg_kg_dia' => 40, 'dosis_max_mg_kg_dia' => 90, 'dosis_max_diaria_mg' => 3000, 'precio_venta' => 12.5, 'stock_minimo' => 1,
        ]);
    }

    protected function lote(Medication $m, array $datos = []): Lot
    {
        static $n = 0;
        $n++;

        return Lot::create($datos + [
            'medication_id' => $m->id, 'numero_lote' => "L-TST-{$n}", 'fecha_vencimiento' => today()->addYear(),
            'cantidad_inicial' => 20, 'cantidad_actual' => 20, 'estado' => 'activo', 'fecha_ingreso' => today(), 'ubicacion' => 'A-1',
        ]);
    }
}
