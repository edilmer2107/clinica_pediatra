<?php

namespace App\Services\Pagos;

use App\Exceptions\ReglaNegocioException;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\User;
use App\Services\AuditService;
use App\Services\Facturacion\FacturacionService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pasarela de pagos Mercado Pago (Checkout Pro vía Preferences API).
 *
 * Flujo: se crea una preferencia con el saldo del comprobante → el pagador es redirigido
 * a Mercado Pago (tarjeta, Yape u otros medios) → al volver o al recibir el webhook,
 * el sistema CONSULTA el pago a la API (no confía en los parámetros recibidos) y, si está
 * aprobado, registra el pago en el comprobante una sola vez (idempotente).
 */
class MercadoPagoService
{
    public function __construct(
        private readonly FacturacionService $facturacion,
        private readonly AuditService $audit,
    ) {}

    public static function configurado(): bool
    {
        return filled(config('services.mercadopago.access_token'));
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.mercadopago.api_url'), '/'))
            ->withToken((string) config('services.mercadopago.access_token'))
            ->acceptJson()->timeout(20);
    }

    /** Crea la preferencia de pago y devuelve el registro con la URL del checkout. */
    public function crearPreferencia(Invoice $factura, User $usuario, string $origen = 'caja'): OnlinePayment
    {
        if (! self::configurado()) {
            throw new ReglaNegocioException('La pasarela de pagos no está configurada (falta el Access Token de Mercado Pago).');
        }
        if (! in_array($factura->estado, ['pendiente', 'parcial'], true) || $factura->saldo() <= 0) {
            throw new ReglaNegocioException('El comprobante no tiene saldo pendiente de pago.');
        }

        $pago = OnlinePayment::create([
            'invoice_id' => $factura->id, 'proveedor' => 'mercadopago', 'monto' => $factura->saldo(),
            'estado' => 'creado', 'iniciado_por' => $usuario->id, 'origen' => $origen,
        ]);

        $cuerpo = [
            'items' => [[
                'id' => $factura->numero,
                'title' => "Comprobante {$factura->numero} - Clínica Pediátrica",
                'description' => "Atención de {$factura->patient->nombre_completo}",
                'quantity' => 1,
                'currency_id' => 'PEN',
                'unit_price' => round($factura->saldo(), 2),
            ]],
            'external_reference' => $pago->referenciaExterna(),
            'back_urls' => [
                'success' => route('pagos.retorno'),
                'failure' => route('pagos.retorno'),
                'pending' => route('pagos.retorno'),
            ],
            'statement_descriptor' => 'CLINICA PEDIATRICA',
        ];
        // Mercado Pago no admite dominios locales en las URL de retorno ni en notificaciones
        if (! $this->esUrlLocal(route('pagos.retorno'))) {
            $cuerpo['auto_return'] = 'approved';
            $cuerpo['notification_url'] = route('pagos.webhook');
        }
        if ($factura->tutor?->email) {
            $cuerpo['payer'] = ['email' => $factura->tutor->email, 'name' => $factura->tutor->nombres, 'surname' => $factura->tutor->apellidos];
        }

        $respuesta = $this->http()->post('/checkout/preferences', $cuerpo);
        if (! $respuesta->successful()) {
            $pago->update(['estado' => 'cancelled', 'detalle_estado' => 'Error al crear la preferencia (HTTP '.$respuesta->status().')', 'respuesta' => $respuesta->json()]);
            Log::warning('Mercado Pago: error al crear preferencia', ['status' => $respuesta->status()]);
            throw new ReglaNegocioException('Mercado Pago rechazó la solicitud (HTTP '.$respuesta->status().'). Verifique las credenciales de la pasarela.');
        }

        $pago->update([
            'preferencia_id' => $respuesta->json('id'),
            'url_checkout' => $respuesta->json('init_point') ?? $respuesta->json('sandbox_init_point'),
        ]);
        $this->audit->registrar('crear_pago_en_linea', 'facturacion', "Generación de enlace de pago en línea (Mercado Pago) para {$factura->numero} por S/ {$pago->monto}.", $pago);

        return $pago;
    }

    /**
     * Consulta un pago en la API de Mercado Pago y actualiza el estado local.
     * Si está aprobado, registra el pago en el comprobante (una sola vez).
     */
    public function procesarPago(string $pagoExternoId): ?OnlinePayment
    {
        if (! self::configurado() || ! preg_match('/^\d{1,20}$/', $pagoExternoId)) {
            return null;
        }

        $respuesta = $this->http()->get("/v1/payments/{$pagoExternoId}");
        if (! $respuesta->successful()) {
            Log::warning("Mercado Pago: no se pudo consultar el pago {$pagoExternoId}", ['status' => $respuesta->status()]);

            return null;
        }
        $mp = $respuesta->json();

        if (! preg_match('/^PAGO-(\d+)$/', (string) ($mp['external_reference'] ?? ''), $m)) {
            return null;
        }

        return DB::transaction(function () use ($m, $mp, $pagoExternoId) {
            $pago = OnlinePayment::lockForUpdate()->find((int) $m[1]);
            if (! $pago) {
                return null;
            }

            $pago->update([
                'pago_externo_id' => $pagoExternoId,
                'estado' => $mp['status'] ?? 'pending',
                'detalle_estado' => $mp['status_detail'] ?? null,
                'medio_pago' => $mp['payment_method_id'] ?? null,
                'tipo_medio' => $mp['payment_type_id'] ?? null,
                'respuesta' => array_intersect_key($mp, array_flip(['id', 'status', 'status_detail', 'transaction_amount', 'currency_id', 'payment_method_id', 'payment_type_id', 'date_approved', 'live_mode'])),
            ]);

            $monto = round((float) ($mp['transaction_amount'] ?? 0), 2);
            $factura = $pago->invoice()->lockForUpdate()->first();

            if (($mp['status'] ?? null) === 'approved' && ! $pago->payment_id) {
                if (($mp['currency_id'] ?? 'PEN') !== 'PEN' || $monto <= 0 || $monto > $factura->saldo()) {
                    Log::warning("Mercado Pago: pago {$pagoExternoId} aprobado no aplicable (monto {$monto}, saldo {$factura->saldo()}).");
                    $pago->update(['detalle_estado' => 'Aprobado en Mercado Pago, pero el monto no coincide con el saldo: requiere revisión manual.']);

                    return $pago;
                }

                $registro = $this->facturacion->registrarPago(
                    $factura, $monto, 'mercadopago',
                    "MP {$pagoExternoId} · {$pago->medio_pago}",
                    $pago->iniciadoPor ?? User::role('administrador')->first(),
                );
                $pago->update(['payment_id' => $registro->id]);
            }

            return $pago;
        });
    }

    /**
     * Valida la firma x-signature de un webhook (HMAC-SHA256), según la documentación de Mercado Pago:
     * manifest = "id:{data.id};request-id:{x-request-id};ts:{ts};" (se omiten los valores ausentes).
     */
    public static function firmaValida(?string $xSignature, ?string $xRequestId, ?string $dataId, string $secreto): bool
    {
        $ts = null;
        $v1 = null;
        foreach (explode(',', (string) $xSignature) as $parte) {
            $kv = explode('=', $parte, 2);
            if (count($kv) !== 2) {
                continue;
            }
            [$k, $v] = [trim($kv[0]), trim($kv[1])];
            if ($k === 'ts') {
                $ts = $v;
            } elseif ($k === 'v1') {
                $v1 = $v;
            }
        }
        if (! $ts || ! $v1) {
            return false;
        }

        $partes = [];
        if ($dataId !== null && $dataId !== '') {
            $partes[] = 'id:'.strtolower($dataId);
        }
        if ($xRequestId !== null && $xRequestId !== '') {
            $partes[] = 'request-id:'.$xRequestId;
        }
        $partes[] = 'ts:'.$ts;
        $manifest = implode(';', $partes).';';

        return hash_equals(hash_hmac('sha256', $manifest, $secreto), $v1);
    }

    private function esUrlLocal(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with((string) $host, '.test');
    }
}
