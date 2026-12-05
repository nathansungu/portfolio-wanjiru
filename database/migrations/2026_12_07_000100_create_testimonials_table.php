<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Testimonials move from a JSON blob in site_settings to their own table; saved ones are carried over. */
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('quote', 300);
            $table->string('name', 60);
            $table->string('role', 80)->default('');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });

        $saved = DB::table('site_settings')->where('key', 'about.testimonials')->value('value');
        $rows = $saved ? (json_decode($saved, true) ?: []) : [];

        foreach (array_values($rows) as $i => $t) {
            DB::table('testimonials')->insert([
                'quote' => mb_substr((string) ($t['quote'] ?? ''), 0, 300),
                'name' => mb_substr((string) ($t['name'] ?? ''), 0, 60),
                'role' => mb_substr((string) ($t['role'] ?? ''), 0, 80),
                'is_published' => true,
                'sort_order' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('site_settings')->where('key', 'about.testimonials')->delete();
        Cache::forget('site_settings.all');
    }

    public function down(): void
    {
        $rows = DB::table('testimonials')->orderBy('sort_order')->orderBy('id')->get(['quote', 'name', 'role'])
            ->map(fn ($t) => ['quote' => $t->quote, 'name' => $t->name, 'role' => $t->role])->all();

        if ($rows !== []) {
            DB::table('site_settings')->updateOrInsert(
                ['key' => 'about.testimonials'],
                ['value' => json_encode($rows), 'created_at' => now(), 'updated_at' => now()],
            );
            Cache::forget('site_settings.all');
        }

        Schema::dropIfExists('testimonials');
    }
};
