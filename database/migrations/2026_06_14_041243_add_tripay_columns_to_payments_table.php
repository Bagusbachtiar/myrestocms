<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('channel_code')->nullable()->after('method');
            $table->string('tripay_reference')->nullable()->unique()->after('channel_code');
            $table->string('pay_code')->nullable()->after('tripay_reference');
            $table->text('pay_url')->nullable()->after('pay_code');
            $table->text('checkout_url')->nullable()->after('pay_url');
            $table->text('qr_url')->nullable()->after('checkout_url');
            $table->unsignedBigInteger('expired_time')->nullable()->after('qr_url');
            $table->json('instructions')->nullable()->after('expired_time');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'channel_code', 'tripay_reference', 'pay_code',
                'pay_url', 'checkout_url', 'qr_url', 'expired_time', 'instructions',
            ]);
        });
    }
};
