<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // Path on the public disk. NULL = the cover is drawn from cover_color.
            $table->string('cover_path')->nullable()->after('cover_color');
        });
    }

    public function down(): void
    {
        Schema::table('books', fn (Blueprint $t) => $t->dropColumn('cover_path'));
    }
};
