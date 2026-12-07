<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('db_error_logs', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64)->index();
            $table->string('operation', 16);
            $table->unsignedBigInteger('record_id')->nullable()->index();
            $table->string('error_code', 32)->index();
            $table->text('error_message');
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('
                DROP TRIGGER IF EXISTS trg_orders_before_insert_validate;
                CREATE TRIGGER trg_orders_before_insert_validate
                BEFORE INSERT ON orders
                FOR EACH ROW
                BEGIN
                    IF NEW.total_amount < 0 OR NEW.subtotal < 0 THEN
                        INSERT INTO db_error_logs (table_name, operation, record_id, error_code, error_message, payload)
                        VALUES (
                            "orders",
                            "INSERT",
                            NULL,
                            "ERR_NEG_ORDER_AMOUNT",
                            "Subtotal atau total pesanan tidak boleh bernilai negatif.",
                            JSON_OBJECT("order_number", NEW.order_number, "subtotal", NEW.subtotal, "total_amount", NEW.total_amount)
                        );
                        SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Database Error: subtotal atau total_amount pesanan tidak boleh negatif.";
                    END IF;
                END
            ');

            DB::unprepared('
                DROP TRIGGER IF EXISTS trg_orders_before_update_validate;
                CREATE TRIGGER trg_orders_before_update_validate
                BEFORE UPDATE ON orders
                FOR EACH ROW
                BEGIN
                    IF NEW.total_amount < 0 OR NEW.subtotal < 0 THEN
                        INSERT INTO db_error_logs (table_name, operation, record_id, error_code, error_message, payload)
                        VALUES (
                            "orders",
                            "UPDATE",
                            OLD.id,
                            "ERR_NEG_ORDER_AMOUNT",
                            "Subtotal atau total pesanan tidak boleh bernilai negatif.",
                            JSON_OBJECT("order_number", OLD.order_number, "old_total", OLD.total_amount, "new_total", NEW.total_amount)
                        );
                        SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Database Error: subtotal atau total_amount pesanan tidak boleh negatif.";
                    END IF;
                END
            ');

            DB::unprepared('
                DROP TRIGGER IF EXISTS trg_payments_before_update_validate;
                CREATE TRIGGER trg_payments_before_update_validate
                BEFORE UPDATE ON payments
                FOR EACH ROW
                BEGIN
                    IF NEW.paid_amount < 0 OR NEW.paid_amount > NEW.expected_amount THEN
                        INSERT INTO db_error_logs (table_name, operation, record_id, error_code, error_message, payload)
                        VALUES (
                            "payments",
                            "UPDATE",
                            OLD.id,
                            "ERR_INVALID_PAID_AMOUNT",
                            "Nominal paid_amount tidak valid (negatif atau melebihi expected_amount).",
                            JSON_OBJECT("payment_code", OLD.payment_code, "expected", NEW.expected_amount, "paid", NEW.paid_amount)
                        );
                        SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Database Error: paid_amount tidak valid.";
                    END IF;
                END
            ');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_before_insert_validate');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_before_update_validate');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_payments_before_update_validate');
        }

        Schema::dropIfExists('db_error_logs');
    }
};
