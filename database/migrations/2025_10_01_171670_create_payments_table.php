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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // корисник кој ја прави уплатата
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // основни полиња
            $table->decimal('amount', 10, 2);               // износ
            $table->string('description')->nullable();      // опис
            $table->enum('status', ['Unpaid', 'Paid'])->default('Unpaid'); // статус

            // ново барани полиња
            $table->string('type')->default('maintenance'); // тип на сметка (пример: maintenance, electricity, water...)
            $table->date('issued_at')->nullable();          // датум на издавање

            $table->timestamps(); // created_at + updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
