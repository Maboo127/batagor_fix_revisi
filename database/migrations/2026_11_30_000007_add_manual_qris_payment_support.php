<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('payment_status');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('evidence_path')->nullable()->after('payment_url');
            $table->text('customer_note')->nullable()->after('evidence_path');
            $table->foreignId('verified_by')->nullable()->after('verified_via_webhook')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['evidence_path', 'customer_note']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
