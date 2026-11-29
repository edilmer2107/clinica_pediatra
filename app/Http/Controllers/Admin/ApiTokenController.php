<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Gestión de tokens de acceso a la API REST (Sanctum). El token en texto plano se muestra una sola vez;
 * en la base de datos solo se guarda su hash SHA-256.
 */
class ApiTokenController extends Controller
{
    public function index(): View
    {
        $tokens = PersonalAccessToken::with('tokenable')->latest()->get();

        return view('admin.api.index', [
            'tokens' => $tokens,
            'tokenNuevo' => session('token_nuevo'),
            'apis' => \App\Support\Integraciones::catalogo(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\d\s\-_.]+$/u'],
            'dias' => ['required', 'integer', 'in:1,7,30,90'],
        ]);

        $token = $request->user()->createToken($datos['nombre'], ['fhir:read'], now()->addDays((int) $datos['dias']));
        $audit->registrar('crear_token_api', 'interoperabilidad', "Emisión del token de API «{$datos['nombre']}» (vence en {$datos['dias']} días).", $token->accessToken);

        return redirect()->route('api-tokens.index')->with('token_nuevo', $token->plainTextToken)
            ->with('success', 'Token creado. Cópielo ahora: no se volverá a mostrar.');
    }

    public function destroy(PersonalAccessToken $token, AuditService $audit): RedirectResponse
    {
        $nombre = $token->name;
        $token->delete();
        $audit->registrar('revocar_token_api', 'interoperabilidad', "Revocación del token de API «{$nombre}».");

        return back()->with('success', "Token «{$nombre}» revocado.");
    }
}
