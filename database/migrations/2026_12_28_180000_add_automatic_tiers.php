<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Existing doctors keep the tier that was set by hand
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('auto_tier')->default(false)->after('tier');
        });

        // Tier an order was priced with, so invoices stay correct when the doctor's tier changes
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('tier_id')->nullable()->after('deposit');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('auto_tier');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tier_id');
        });
    }
};
