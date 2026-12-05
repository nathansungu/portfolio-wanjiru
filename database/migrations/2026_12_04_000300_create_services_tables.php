<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description');
            $table->unsignedInteger('price_kes');
            $table->string('turnaround')->default('To be agreed');
            $table->json('inclusions');
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Services are unpublished, never deleted, so requests always keep their service.
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            // Snapshot so the record stays accurate if the service is later edited.
            $table->string('service_name');
            $table->unsignedInteger('price_kes');
            $table->text('notes')->nullable();
            $table->string('status')->default('submitted')->index();
            $table->timestamps();

            $table->index(['user_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('services');
    }
};
