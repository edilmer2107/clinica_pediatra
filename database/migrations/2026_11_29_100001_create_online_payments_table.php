<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos en línea mediante pasarela (Mercado Pago Checkout Pro).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('proveedor', 20)->default('mercadopago');
            $table->string('preferencia_id')->nullable()->index();
            $table->string('pago_externo_id')->nullable()->unique(); // id del pago en Mercado Pago
            $table->string('estado', 20)->default('creado'); // creado | pending | in_process | approved | rejected | cancelled | refunded
            $table->string('detalle_estado')->nullable();
            $table->decimal('monto', 12, 2);
            $table->string('medio_pago', 40)->nullable();  // visa, master, yape...
            $table->string('tipo_medio', 40)->nullable();  // credit_card, debit_card, ticket...
            $table->text('url_checkout')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete(); // pago registrado en el comprobante
            $table->foreignId('iniciado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('origen', 15)->default('caja'); // caja | portal
            $table->json('respuesta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payments');
    }
};
