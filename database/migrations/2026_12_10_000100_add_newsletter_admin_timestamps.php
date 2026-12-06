<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            // Last "send to new subscribers": the next one only reaches people who confirmed after it.
            $table->timestamp('topped_up_at')->nullable()->after('sent_at');
        });

        Schema::table('subscribers', function (Blueprint $table) {
            // Last confirmation email: limits re-sends so nobody's inbox can be flooded.
            $table->timestamp('confirmation_sent_at')->nullable()->after('confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn('topped_up_at'));
        Schema::table('subscribers', fn (Blueprint $table) => $table->dropColumn('confirmation_sent_at'));
    }
};
