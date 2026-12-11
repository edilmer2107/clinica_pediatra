<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Superadministrador: rol con acceso total que ningún otro usuario puede modificar,
 * desactivar ni eliminar. Se asigna a la cuenta del responsable del sistema.
 *
 * La bitácora conserva user_id y user_name de cada registro; se retira la clave
 * foránea hacia users para que eliminar un usuario no intente modificar la
 * bitácora inmutable (ni rompa la cadena de hashes).
 */
return new class extends Migration
{
    private const CORREO_SUPERADMIN = 'edilmereli@gmail.com';

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $rol = Role::findOrCreate('superadmin', 'web');
        $rol->syncPermissions(Permission::where('guard_name', 'web')->pluck('name')->all());

        $usuario = User::where('email', self::CORREO_SUPERADMIN)->first();
        if ($usuario) {
            $roles = Role::whereIn('name', ['superadmin', 'administrador'])->pluck('name')->all();
            $usuario->assignRole($roles);
            $usuario->forceFill(['activo' => true])->save();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where('name', 'superadmin')->where('guard_name', 'web')->first()?->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }
};
