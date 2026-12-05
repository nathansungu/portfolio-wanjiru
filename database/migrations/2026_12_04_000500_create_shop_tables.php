<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category', 40)->default('General');
            $table->text('description');
            $table->unsignedInteger('price_kes');
            $table->unsignedSmallInteger('pages')->default(0);
            $table->string('cover_color', 9)->default('#1F2A37');
            $table->json('inclusions');
            // Path on the private disk. NULL until the owner uploads the PDF.
            $table->string('file_path')->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('total_kes');
            $table->string('payment_method');
            $table->string('phone')->nullable();
            $table->string('status')->default('pending')->index();
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Books are unpublished, never deleted, so purchases keep their book.
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            // Snapshot of what was bought and at what price.
            $table->string('title');
            $table->unsignedInteger('price_kes');
            $table->timestamps();

            $table->unique(['order_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('books');
    }
};
