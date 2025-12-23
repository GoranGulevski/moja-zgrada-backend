<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // 🔗 Поврзан user
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');

            // 💰 Детали за плаќањето
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('description')->nullable();
            $table->enum('status', ['paid', 'unpaid'])->default('unpaid');
            $table->enum('type', ['maintenance', 'utility', 'repair'])->default('maintenance');
            $table->date('issued_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
