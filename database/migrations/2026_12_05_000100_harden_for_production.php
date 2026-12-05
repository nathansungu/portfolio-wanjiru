<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private array $softDeletes = ['users', 'posts', 'books', 'services', 'campaigns'];

    public function up(): void
    {
        foreach ($this->softDeletes as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('checkout_request_id')->nullable()->unique()->after('payment_reference');
            $table->string('merchant_request_id')->nullable()->after('checkout_request_id');
            $table->string('mpesa_receipt')->nullable()->after('merchant_request_id');
            $table->string('failure_reason')->nullable()->after('mpesa_receipt');
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('subscribed_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscribers', fn (Blueprint $t) => $t->dropColumn('confirmed_at'));

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['checkout_request_id']);
            $table->dropColumn(['checkout_request_id', 'merchant_request_id', 'mpesa_receipt', 'failure_reason']);
        });

        foreach ($this->softDeletes as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
