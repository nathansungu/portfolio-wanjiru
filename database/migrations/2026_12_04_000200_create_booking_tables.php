<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availability_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique(); // 0 = Sunday
            $table->boolean('enabled')->default(false);
            $table->unsignedTinyInteger('start_hour')->default(9);
            $table->unsignedTinyInteger('end_hour')->default(17);
            $table->timestamps();
        });

        // Default week: Monday to Friday, 09:00-17:00.
        DB::table('availability_rules')->insert(
            collect(range(0, 6))->map(fn (int $day) => [
                'day_of_week' => $day,
                'enabled' => $day >= 1 && $day <= 5,
                'start_hour' => 9,
                'end_hour' => 17,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all(),
        );

        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('type');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('mode');
            $table->dateTime('starts_at')->index();
            $table->text('notes')->nullable();
            $table->string('status')->default('confirmed')->index();
            // Holds starts_at while the appointment is active and NULL once cancelled.
            // The unique index makes double-booking impossible at the database level.
            $table->dateTime('active_slot')->nullable()->unique();
            $table->boolean('wants_reminders')->default(true);
            $table->timestamp('reminder_24h_sent_at')->nullable();
            $table->timestamp('reminder_1h_sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('blocked_dates');
        Schema::dropIfExists('availability_rules');
    }
};
