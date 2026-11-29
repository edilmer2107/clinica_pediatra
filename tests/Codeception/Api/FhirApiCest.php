<?php

namespace Tests\Codeception\Api;

use App\Models\Patient;
use Codeception\Util\HttpCode;
use Tests\Codeception\Support\ApiTester;

/**
 * CA-01..CA-12 API REST HL7 FHIR R4 (/api/v1/fhir) con autenticación Sanctum.
 */
class FhirApiCest
{
    private function token(ApiTester $I, array $permisos = ['fhir:read']): string
    {
        return $I->usuarioDemo('admin')->createToken('codeception', $permisos)->plainTextToken;
    }

    public function ca01MetadataPublica(ApiTester $I): void
    {
        $I->wantTo('CA-01 consultar el CapabilityStatement sin token');
        $I->sendGet('/api/v1/fhir/metadata');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['resourceType' => 'CapabilityStatement', 'fhirVersion' => '4.0.1']);
    }

    public function ca02SinToken(ApiTester $I): void
    {
        $I->wantTo('CA-02 rechazar con 401 una consulta de pacientes sin token');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendGet('/api/v1/fhir/Patient');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function ca03TokenFalso(ApiTester $I): void
    {
        $I->wantTo('CA-03 rechazar con 401 un token falsificado');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amBearerAuthenticated('1|tokenFalsoDePrueba1234567890');
        $I->sendGet('/api/v1/fhir/Patient');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function ca04TokenSinPermiso(ApiTester $I): void
    {
        $I->wantTo('CA-04 rechazar con 403 un token válido sin la habilidad fhir:read');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amBearerAuthenticated($this->token($I, ['otro:permiso']));
        $I->sendGet('/api/v1/fhir/Patient');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function ca05BusquedaPorNombre(ApiTester $I): void
    {
        $I->wantTo('CA-05 buscar pacientes por nombre y recibir un Bundle searchset');
        $p = Patient::firstOrFail();
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet('/api/v1/fhir/Patient', ['name' => $p->apellidos]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeHttpHeader('Content-Type', 'application/fhir+json');
        $I->seeResponseContainsJson(['resourceType' => 'Bundle', 'type' => 'searchset']);
        $I->seeResponseContainsJson(['resource' => ['resourceType' => 'Patient', 'id' => (string) $p->id]]);
        $I->seeRecord('audit_logs', ['accion' => 'api_fhir_busqueda']);
    }

    public function ca06BusquedaPorHistoriaClinica(ApiTester $I): void
    {
        $I->wantTo('CA-06 buscar por identificador (historia clínica)');
        $p = Patient::firstOrFail();
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet('/api/v1/fhir/Patient', ['identifier' => $p->historia_clinica]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['total' => 1]);
    }

    public function ca07InyeccionSqlEnIdentificador(ApiTester $I): void
    {
        $I->wantTo('CA-07 rechazar con 422 un intento de inyección SQL en el identificador');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet('/api/v1/fhir/Patient', ['identifier' => "1' OR '1'='1"]);
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
    }

    public function ca08InyeccionEnNombreNoFiltraDatos(ApiTester $I): void
    {
        $I->wantTo('CA-08 tratar como texto un intento de inyección en el nombre (0 resultados)');
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet('/api/v1/fhir/Patient', ['name' => "x%' OR 1=1 --"]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['total' => 0]);
    }

    public function ca09PacienteExistente(ApiTester $I): void
    {
        $I->wantTo('CA-09 obtener un recurso Patient con identificador y tutor');
        $p = Patient::firstOrFail();
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet("/api/v1/fhir/Patient/{$p->id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['resourceType' => 'Patient', 'id' => (string) $p->id]);
        $I->seeResponseJsonMatchesJsonPath('$.name[0].family');
        $I->seeResponseJsonMatchesJsonPath('$.birthDate');
    }

    public function ca10PacienteInexistente(ApiTester $I): void
    {
        $I->wantTo('CA-10 responder 404 para un paciente inexistente');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet('/api/v1/fhir/Patient/999999');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function ca11Everything(ApiTester $I): void
    {
        $I->wantTo('CA-11 exportar la historia completa ($everything) como Bundle');
        $p = Patient::has('immunizations')->firstOrFail();
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet("/api/v1/fhir/Patient/{$p->id}/\$everything");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['resourceType' => 'Bundle']);
        $I->seeResponseContainsJson(['resource' => ['resourceType' => 'Immunization']]);
    }

    public function ca12TipoDeRecursoNoSoportado(ApiTester $I): void
    {
        $I->wantTo('CA-12 responder 404 para un tipo de recurso no soportado');
        $p = Patient::firstOrFail();
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amBearerAuthenticated($this->token($I));
        $I->sendGet("/api/v1/fhir/Patient/{$p->id}/Account");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function ca13TokenRevocado(ApiTester $I): void
    {
        $I->wantTo('CA-13 rechazar un token después de revocarlo');
        $usuario = $I->usuarioDemo('admin');
        $nuevo = $usuario->createToken('revocable', ['fhir:read']);
        $nuevo->accessToken->delete();
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amBearerAuthenticated($nuevo->plainTextToken);
        $I->sendGet('/api/v1/fhir/Patient');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }
}
