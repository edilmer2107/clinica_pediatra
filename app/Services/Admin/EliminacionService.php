<?php

namespace App\Services\Admin;

use App\Exceptions\ReglaNegocioException;
use App\Models\Patient;
use App\Models\Tutor;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Eliminación definitiva de registros, reservada al superadministrador.
 * Cada eliminación queda registrada en la bitácora de auditoría.
 */
class EliminacionService
{
    public function __construct(private readonly AuditService $audit) {}

    public function eliminarUsuario(User $usuario, User $actor): void
    {
        if ($usuario->is($actor)) {
            throw new ReglaNegocioException('No puede eliminar su propia cuenta.');
        }
        if ($usuario->esSuperadmin()) {
            throw new ReglaNegocioException('El superadministrador no puede ser eliminado.');
        }

        try {
            DB::transaction(function () use ($usuario) {
                $this->audit->registrar('eliminar_usuario', 'administracion', "Eliminación del usuario {$usuario->email} ({$usuario->rolPrincipal()}).", $usuario, $usuario->only(['name', 'email', 'dni']));
                $usuario->tokens()->delete();
                DB::table('sessions')->where('user_id', $usuario->id)->delete();
                $usuario->syncRoles([]);
                $usuario->delete();
            });
        } catch (QueryException) {
            throw new ReglaNegocioException("No se puede eliminar a {$usuario->name}: tiene consultas, recetas, órdenes o dispensaciones registradas a su nombre. Desactive la cuenta en su lugar.");
        }
    }

    public function eliminarPaciente(Patient $paciente): void
    {
        DB::transaction(function () use ($paciente) {
            $this->audit->registrar('eliminar_paciente', 'pacientes', "Eliminación definitiva del paciente {$paciente->historia_clinica} ({$paciente->nombre_completo}) y de todo su historial.", $paciente, $paciente->only(['historia_clinica', 'nombres', 'apellidos', 'dni']));

            // Registros que no se eliminan en cascada (claves foráneas restrictivas)
            DB::table('dispensations')->where('patient_id', $paciente->id)->delete();
            DB::table('charges')->where('patient_id', $paciente->id)->delete();
            DB::table('invoices')->where('patient_id', $paciente->id)->delete();

            // El resto (citas, consultas, recetas, vacunas, mediciones, cuentas, consentimientos…) se elimina en cascada
            $paciente->forceDelete();
        });
    }

    public function eliminarTutor(Tutor $tutor, User $actor): void
    {
        $cuenta = $tutor->user;

        DB::transaction(function () use ($tutor, $cuenta, $actor) {
            $this->audit->registrar('eliminar_tutor', 'pacientes', "Eliminación del tutor DNI {$tutor->dni} ({$tutor->nombre_completo}).", $tutor, $tutor->only(['dni', 'nombres', 'apellidos', 'email']));
            $tutor->delete();
            if ($cuenta && ! $cuenta->is($actor) && ! $cuenta->esSuperadmin()) {
                $cuenta->tokens()->delete();
                DB::table('sessions')->where('user_id', $cuenta->id)->delete();
                $cuenta->syncRoles([]);
                $cuenta->delete();
            }
        });
    }
}
