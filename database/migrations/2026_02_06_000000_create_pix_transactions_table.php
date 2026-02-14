<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pix_transactions')) {
            return;
        }

        Schema::create('pix_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique(); // correlationID (OpenPix) or txid (Efí)
            $table->string('provider', 20);
            $table->string('provider_reference', 128)->nullable();

            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency', 10)->default('BRL');

            $table->json('order_ids')->nullable();
            $table->string('checkout_token', 120)->nullable();

            $table->string('status', 30)->default('pending');
            $table->text('brcode')->nullable();
            $table->longText('qr_image')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->index(['provider', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pix_transactions');
    }
};
