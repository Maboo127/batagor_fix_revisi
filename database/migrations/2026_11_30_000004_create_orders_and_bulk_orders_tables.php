<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->string('customer_name');
            $table->string('whatsapp_number')->index();
            $table->string('event_type');
            $table->date('event_date')->index();
            $table->string('delivery_time');
            $table->string('fulfillment_type')->default('pickup');
            $table->text('delivery_address')->nullable();
            $table->json('items_summary');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('additional_fee', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('dp_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('payment_scheme')->default('full');
            $table->string('status')->default('pending_review')->index();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->date('queue_date')->index();
            $table->unsignedInteger('queue_number');
            $table->string('queue_code');
            $table->string('order_source')->default('web');
            $table->string('order_type')->default('dine_in')->index();
            $table->string('table_number')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->foreignId('bulk_order_id')->nullable()->constrained('bulk_orders')->nullOnDelete();
            $table->string('status')->default('waiting_payment')->index();
            $table->string('payment_status')->default('unpaid')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('additional_fee', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->decimal('estimated_cogs', 14, 2)->default(0);
            $table->text('customer_notes')->nullable();
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('status_history')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['queue_date', 'queue_number']);
            $table->index(['queue_date', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name');
            $table->string('variant_name')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('customization_total', 12, 2)->default(0);
            $table->decimal('unit_cogs', 12, 2)->default(0);
            $table->decimal('line_subtotal', 14, 2);
            $table->text('item_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_item_customizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('product_customization_id')->nullable()->constrained('product_customizations')->nullOnDelete();
            $table->string('group_name');
            $table->string('option_name');
            $table->decimal('extra_price', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_customizations');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('bulk_orders');
    }
};
