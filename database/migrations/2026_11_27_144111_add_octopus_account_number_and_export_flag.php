<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('octopus_account_number')->nullable()->after('octopus_api_key');
        });

        Schema::table('meters', function (Blueprint $table) {
            $table->boolean('is_export')->default(false)->after('serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('meters', function (Blueprint $table) {
            $table->dropColumn('is_export');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('octopus_account_number');
        });
    }
};
