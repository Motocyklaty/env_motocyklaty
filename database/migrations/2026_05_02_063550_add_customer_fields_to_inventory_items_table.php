<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {

            $table->string('customer_name')->nullable();
            $table->string('national_id')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();

            $table->decimal('cash', 10, 2)->nullable();
            $table->decimal('limit', 10, 2)->nullable();
            $table->decimal('admin_fees', 10, 2)->nullable();
            $table->decimal('paid', 10, 2)->nullable();
            $table->decimal('remaining', 10, 2)->nullable();

            $table->string('chassis_number')->nullable();
            $table->string('engine_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn([
                'customer_name',
                'national_id',
                'phone',
                'address',
                'cash',
                'limit',
                'admin_fees',
                'paid',
                'remaining',
                'chassis_number',
                'engine_number',
            ]);
        });
    }
};
