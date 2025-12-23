<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apartment_user', function (Blueprint $table) {
            $table->id();

            // 🔹 Релации
            $table->foreignId('apartment_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // 🔹 Дополнителни полиња (како што имаш во моделот)
            $table->string('role_in_apartment')->nullable(); // пример: сопственик, станар итн.

            $table->timestamps();

            // 🔹 Опционално уникатност
            $table->unique(['apartment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apartment_user');
    }
};
