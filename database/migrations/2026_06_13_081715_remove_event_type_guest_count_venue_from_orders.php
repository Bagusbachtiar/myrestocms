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
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['event_type', 'guest_count', 'venue']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('event_type', ['wedding','corporate','birthday','gathering','other'])->default('other')->after('status');
            $table->unsignedInteger('guest_count')->default(0)->after('event_time');
            $table->string('venue')->nullable()->after('guest_count');
        });
    }
};
