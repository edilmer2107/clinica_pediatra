<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Services\Pagos\MercadoPagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class PagoEnLineaController extends Controller
{
    /** Caja: genera el enlace de pago y redirige al checkout de Mercado Pago. */
    public function caja(Request $request, Invoice $factura, MercadoPagoService $mp): RedirectResponse
    {
        $this->authorize('facturacion.gestionar');
        $pago = $mp->crearPreferencia($factura, $request->user(), 'caja');

        return redirect()->away($pago->url_checkout);
    }

    /** Portal: el tutor paga un comprobante de uno de sus hijos. */
    public function portal(Request $request, Invoice $factura, MercadoPagoService $mp): RedirectResponse
    {
        $tutor = $request->user()->tutor;
        abort_unless($tutor && $tutor->patients()->whereKey($factura->patient_id)->exists(), 403, 'No tiene acceso a este comprobante.');
        $pago = $mp->crearPreferencia($factura, $request->user(), 'portal');

        return redirect()->away($pago->url_checkout);
    }

    /**
     * Retorno desde Mercado Pago (success/failure/pending). Los parámetros de la URL NO se
     * consideran confiables: el estado se obtiene consultando la API con el payment_id.
     */
    public function retorno(Request $request, MercadoPagoService $mp): RedirectResponse
    {
        $request->validate(['payment_id' => ['nullable', 'regex:/^\d{1,20}$/'], 'external_reference' => ['nullable', 'regex:/^PAGO-\d+$/']]);

        $pago = $request->filled('payment_id') ? $mp->procesarPago($request->query('payment_id')) : null;
        if (! $pago && preg_match('/^PAGO-(\d+)$/', (string) $request->query('external_reference'), $m)) {
            $pago = OnlinePayment::find((int) $m[1]);
        }

        $usuario = $request->user();
        if (! $pago || ! $usuario) {
            return redirect()->route($usuario?->esTutor() ? 'portal.index' : 'dashboard')
                ->with('warning', 'No se pudo confirmar el pago. Si fue aprobado, se registrará automáticamente al recibir la notificación de Mercado Pago.');
        }

        [$tipo, $mensaje] = match ($pago->estado) {
            'approved' => ['success', "Pago aprobado por S/ ".number_format($pago->monto, 2)." ({$pago->medio_pago}). El comprobante {$pago->invoice->numero} fue actualizado."],
            'pending', 'in_process' => ['warning', 'El pago quedó pendiente (por ejemplo, Yape o pago en efectivo). Se registrará cuando Mercado Pago lo confirme.'],
            default => ['error', 'El pago no fue aprobado ('.($pago->detalle_estado ?? $pago->estado).'). Puede intentarlo nuevamente.'],
        };

        return $usuario->esTutor()
            ? redirect()->route('portal.comprobantes')->with($tipo, $mensaje)
            : redirect()->route('facturas.show', $pago->invoice_id)->with($tipo, $mensaje);
    }

    /** Webhook de Mercado Pago (notificaciones de pagos), con validación de firma HMAC. */
    public function webhook(Request $request, MercadoPagoService $mp): Response
    {
        $dataId = (string) ($request->query('data_id') ?? $request->query('data.id') ?? $request->input('data.id', ''));
        $tipo = (string) ($request->query('type') ?? $request->input('type', ''));

        $secreto = (string) config('services.mercadopago.webhook_secret');
        if ($secreto !== '' && ! MercadoPagoService::firmaValida($request->header('x-signature'), $request->header('x-request-id'), $dataId, $secreto)) {
            Log::warning('Webhook de Mercado Pago con firma inválida', ['ip' => $request->ip()]);

            return response('Firma inválida', 401);
        }

        if ($tipo === 'payment' && preg_match('/^\d{1,20}$/', $dataId)) {
            $mp->procesarPago($dataId);
        }

        return response('OK', 200);
    }
}
