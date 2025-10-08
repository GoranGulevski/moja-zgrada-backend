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
        Schema::create('apartments', function (Blueprint $table) {
            $table->id();
            $table->string('number');                  // број на стан (пример: "2B")
            $table->unsignedBigInteger('building_id'); // FK кон зграда
            $table->timestamps();

            $table->foreign('building_id')
                  ->references('id')
                  ->on('buildings')
                  ->onDelete('cascade'); // ако се избрише зграда, се бришат и становите
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('apartments', function (Blueprint $table) {
            $table->dropForeign(['building_id']);
        });

        Schema::dropIfExists('apartments');
    }
};
