<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlinePayment extends Model
{
    protected $guarded = ['id'];

    public const ESTADOS = [
        'creado' => 'Enlace generado',
        'pending' => 'Pendiente',
        'in_process' => 'En proceso',
        'approved' => 'Aprobado',
        'rejected' => 'Rechazado',
        'cancelled' => 'Cancelado',
        'refunded' => 'Reembolsado',
        'charged_back' => 'Contracargo',
    ];

    protected function casts(): array
    {
        return ['monto' => 'float', 'respuesta' => 'array'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function iniciadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'iniciado_por');
    }

    public function referenciaExterna(): string
    {
        return 'PAGO-'.$this->id;
    }
}
