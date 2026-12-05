<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // The owner who created the order or recorded its payment by hand. NULL = paid through checkout.
            $table->foreignId('recorded_by')->nullable()->after('failure_reason')->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable()->after('recorded_by');
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn(['notes', 'cancelled_at']);
        });
    }
};
