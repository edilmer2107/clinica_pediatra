<?php

namespace App\Support;

/**
 * Catálogo de APIs y servicios externos integrados (Administración → API e integraciones).
 */
class Integraciones
{
    /** @return array<int, array<string, mixed>> */
    public static function catalogo(): array
    {
        return [
            [
                'nombre' => 'Mercado Pago – Checkout Pro',
                'endpoint' => 'https://api.mercadopago.com',
                'uso' => 'Pago en línea de comprobantes con tarjeta de crédito/débito, Yape y otros medios de Mercado Pago; confirmación por webhook.',
                'autenticacion' => 'Bearer (Access Token) + firma HMAC-SHA256 del webhook',
                'activa' => fn () => filled(config('services.mercadopago.access_token')),
            ],
            [
                'nombre' => 'Brevo – Transactional Email API',
                'endpoint' => 'https://api.brevo.com/v3/smtp/email',
                'uso' => 'Envío de correos a tutores: citas, vacunas vencidas, recetas y resultados.',
                'autenticacion' => 'Cabecera api-key',
                'activa' => fn () => config('mail.default') === 'brevo' && filled(config('services.brevo.key')),
                'inactiva' => 'Simulado (log)',
            ],
            [
                'nombre' => 'SMS Gateway for Android – Cloud API',
                'endpoint' => 'https://api.sms-gate.app/3rdparty/v1/message',
                'uso' => 'Envío de SMS a tutores desde el celular de la clínica.',
                'autenticacion' => 'Basic (usuario y contraseña de la app)',
                'activa' => fn () => config('clinica.sms.driver') === 'android',
                'inactiva' => 'Simulado (log)',
            ],
            [
                'nombre' => 'Nager.Date – Public Holidays API',
                'endpoint' => 'https://date.nager.at/api/v3/PublicHolidays/{año}/PE',
                'uso' => 'Feriados nacionales del Perú: impide agendar citas en feriados.',
                'autenticacion' => 'Pública (sin clave)',
                'activa' => fn () => (bool) config('clinica.feriados.habilitado'),
            ],
            [
                'nombre' => 'Jitsi Meet',
                'endpoint' => config('clinica.telemedicina_url'),
                'uso' => 'Salas de videollamada para citas de telemedicina (enlace único por cita).',
                'autenticacion' => 'Pública (sala con nombre aleatorio)',
                'activa' => fn () => true,
            ],
            [
                'nombre' => 'API REST propia – HL7 FHIR R4',
                'endpoint' => '/api/v1/fhir',
                'uso' => 'Intercambio de información clínica con laboratorios, aseguradoras o la HCE nacional (Patient, Observation, Immunization, Condition, MedicationRequest).',
                'autenticacion' => 'Bearer (token Sanctum emitido por el administrador)',
                'activa' => fn () => true,
            ],
        ];
    }
}
