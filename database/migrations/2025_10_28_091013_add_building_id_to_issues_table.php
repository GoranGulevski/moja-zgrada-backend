<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            // ✅ Додаваме building_id како nullable за да не фрла грешки
            if (!Schema::hasColumn('issues', 'building_id')) {
                $table->foreignId('building_id')
                    ->nullable()
                    ->constrained('buildings')
                    ->onDelete('cascade')
                    ->after('user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            if (Schema::hasColumn('issues', 'building_id')) {
                $table->dropConstrainedForeignId('building_id');
            }
        });
    }
};
