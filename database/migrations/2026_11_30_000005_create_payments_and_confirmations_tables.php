<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('bulk_order_id')->nullable()->constrained('bulk_orders')->cascadeOnDelete();
            $table->string('payment_code')->unique();
            $table->string('gateway')->default('midtrans');
            $table->string('payment_method')->nullable();
            $table->string('payment_type')->default('full');
            $table->decimal('expected_amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status')->default('pending')->index();
            $table->string('snap_token')->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->boolean('verified_via_webhook')->default(false);
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['bulk_order_id', 'status']);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->cascadeOnDelete();
            $table->string('gateway');
            $table->string('external_transaction_id')->nullable()->index();
            $table->string('order_code')->nullable()->index();
            $table->string('transaction_status')->index();
            $table->string('fraud_status')->nullable();
            $table->string('payment_type')->nullable();
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->boolean('signature_valid')->default(false);
            $table->boolean('is_processed')->default(false);
            $table->json('payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('confirmed_ip', 45)->nullable();
            $table->text('confirmed_user_agent')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_confirmations');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payments');
    }
};
