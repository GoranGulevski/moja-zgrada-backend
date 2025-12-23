<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            if (!Schema::hasColumn('issues', 'apartment_id')) {
                $table->foreignId('apartment_id')
                    ->nullable()
                    ->constrained('apartments')
                    ->onDelete('set null')
                    ->after('building_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            if (Schema::hasColumn('issues', 'apartment_id')) {
                $table->dropConstrainedForeignId('apartment_id');
            }
        });
    }
};
