<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->integer('returned_quantity')->default(0)->after('quantity');
            $table->string('return_status')->default('borrowed')->after('returned_quantity');
            $table->timestamp('returned_at')->nullable()->after('return_status');
            $table->string('return_condition')->nullable()->after('returned_at');
            $table->text('return_notes')->nullable()->after('return_condition');
            $table->foreignId('received_by')->nullable()->after('return_notes')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->dropForeign(['received_by']);
            $table->dropColumn([
                'returned_quantity',
                'return_status',
                'returned_at',
                'return_condition',
                'return_notes',
                'received_by',
            ]);
        });
    }
};
