<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            // 🔗 Поврзано со payment
            $table->foreignId('payment_id')
                ->constrained('payments')
                ->onDelete('cascade');

            // 🧾 Основни полиња
            $table->string('number')->unique();  
            $table->string('file_path')->nullable();


            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
