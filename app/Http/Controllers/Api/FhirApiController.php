<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\AuditService;
use App\Services\Interoperabilidad\FhirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API REST propia del sistema (HL7 FHIR R4), protegida con tokens de acceso (Laravel Sanctum).
 * Pensada para la integración con laboratorios externos, aseguradoras o la historia clínica nacional.
 */
class FhirApiController extends Controller
{
    public function __construct(private readonly FhirService $fhir, private readonly AuditService $audit) {}

    /** GET /api/v1/fhir/metadata — declaración de capacidades (pública). */
    public function metadata(): JsonResponse
    {
        return $this->fhirJson([
            'resourceType' => 'CapabilityStatement',
            'status' => 'active',
            'date' => now()->toDateString(),
            'kind' => 'instance',
            'software' => ['name' => config('app.name'), 'version' => config('clinica.version')],
            'fhirVersion' => '4.0.1',
            'format' => ['json'],
            'rest' => [[
                'mode' => 'server',
                'security' => ['description' => 'Token Bearer emitido por el administrador de la clínica (Authorization: Bearer <token>).'],
                'resource' => [
                    ['type' => 'Patient', 'interaction' => [['code' => 'read'], ['code' => 'search-type']], 'searchParam' => [['name' => 'identifier', 'type' => 'token'], ['name' => 'name', 'type' => 'string']]],
                    ['type' => 'Observation', 'interaction' => [['code' => 'search-type']]],
                    ['type' => 'Immunization', 'interaction' => [['code' => 'search-type']]],
                ],
            ]],
        ]);
    }

    /** GET /api/v1/fhir/Patient?identifier=&name= */
    public function buscar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'identifier' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/'],
            'name' => ['nullable', 'string', 'max:60'],
            '_count' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $pacientes = Patient::query()
            ->when($datos['identifier'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('dni', $v)->orWhere('historia_clinica', $v)))
            ->when($datos['name'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nombres', 'ilike', "%{$v}%")->orWhere('apellidos', 'ilike', "%{$v}%")))
            ->orderBy('id')->limit($datos['_count'] ?? 20)->get();

        $this->audit->registrar('api_fhir_busqueda', 'interoperabilidad', "Búsqueda FHIR Patient vía API por {$request->user()->name} ({$pacientes->count()} resultados).");

        return $this->fhirJson([
            'resourceType' => 'Bundle', 'type' => 'searchset', 'total' => $pacientes->count(),
            'entry' => $pacientes->map(fn ($p) => [
                'fullUrl' => url("/api/v1/fhir/Patient/{$p->id}"),
                'resource' => $this->fhir->recursoPaciente($p),
            ])->values()->all(),
        ]);
    }

    /** GET /api/v1/fhir/Patient/{id} */
    public function paciente(Request $request, Patient $paciente): JsonResponse
    {
        $this->audit->registrar('api_fhir_lectura', 'interoperabilidad', "Lectura FHIR Patient {$paciente->historia_clinica} vía API por {$request->user()->name}.", $paciente);

        return $this->fhirJson($this->fhir->recursoPaciente($paciente));
    }

    /** GET /api/v1/fhir/Patient/{id}/$everything — Bundle con toda la información clínica. */
    public function todo(Request $request, Patient $paciente): JsonResponse
    {
        $this->audit->registrar('api_fhir_exportacion', 'interoperabilidad', "Exportación FHIR \$everything de {$paciente->historia_clinica} vía API por {$request->user()->name}.", $paciente);

        return $this->fhirJson($this->fhir->exportarPaciente($paciente));
    }

    /** GET /api/v1/fhir/Patient/{id}/Observation y /Immunization */
    public function recursos(Request $request, Patient $paciente, string $tipo): JsonResponse
    {
        abort_unless(in_array($tipo, ['Observation', 'Immunization', 'Condition', 'MedicationRequest', 'RelatedPerson'], true), 404);
        $bundle = $this->fhir->exportarPaciente($paciente);
        $entradas = array_values(array_filter($bundle['entry'], fn ($e) => $e['resource']['resourceType'] === $tipo));

        $this->audit->registrar('api_fhir_lectura', 'interoperabilidad', "Lectura FHIR {$tipo} de {$paciente->historia_clinica} vía API por {$request->user()->name}.", $paciente);

        return $this->fhirJson(['resourceType' => 'Bundle', 'type' => 'searchset', 'total' => count($entradas), 'entry' => $entradas]);
    }

    private function fhirJson(array $datos, int $estado = 200): JsonResponse
    {
        return response()->json($datos, $estado, ['Content-Type' => 'application/fhir+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
