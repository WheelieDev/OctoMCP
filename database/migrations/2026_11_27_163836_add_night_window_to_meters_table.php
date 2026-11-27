<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Economy 7 night hours, as HH:MM in GMT (which is how meters keep
     * them, all year). Null until the user confirms them; the default is used.
     */
    public function up(): void
    {
        Schema::table('meters', function (Blueprint $table) {
            $table->string('night_starts_at', 5)->nullable()->after('is_export');
            $table->string('night_ends_at', 5)->nullable()->after('night_starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('meters', function (Blueprint $table) {
            $table->dropColumn(['night_starts_at', 'night_ends_at']);
        });
    }
};
