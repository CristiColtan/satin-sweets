<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->boolean('is_default')->default(false);
            $table->string('address', 255)->change();
        });

        // aceleași limite ca la validarea din checkout
        Schema::table('order_details', function (Blueprint $table) {
            $table->string('first_name', 255)->change();
            $table->string('last_name', 255)->change();
            $table->string('email', 255)->change();
            $table->string('address', 255)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->string('first_name', 45)->change();
            $table->string('last_name', 45)->change();
            $table->string('email', 45)->change();
            $table->string('address', 45)->change();
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn('is_default');
            $table->string('address', 45)->change();
        });
    }
};
