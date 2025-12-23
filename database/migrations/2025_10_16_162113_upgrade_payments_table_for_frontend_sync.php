<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Безбедни додавања (само ако недостасуваат)
            if (! Schema::hasColumn('payments', 'apartment_id')) {
                $table->foreignId('apartment_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('payments', 'month')) {
                // Чуваме како текст "Октомври 2025" за флексибилност
                $table->string('month')->nullable()->index();
            }

            if (! Schema::hasColumn('payments', 'base_amount')) {
                $table->integer('base_amount')->default(0);
            }

            if (! Schema::hasColumn('payments', 'price_per_m2')) {
                $table->integer('price_per_m2')->default(0);
            }

            // Оставаме старото 'amount' ако го имаш, но официјално користиме 'total_amount'
            if (! Schema::hasColumn('payments', 'total_amount')) {
                $table->integer('total_amount')->default(0)->index();
            }

            if (! Schema::hasColumn('payments', 'status')) {
                $table->string('status')->default('unpaid')->index(); // unpaid|pending|paid
            }

            if (! Schema::hasColumn('payments', 'description')) {
                $table->text('description')->nullable();
            }

            if (! Schema::hasColumn('payments', 'type')) {
                $table->string('type')->default('maintenance')->index();
            }

            if (! Schema::hasColumn('payments', 'issued_at')) {
                $table->timestamp('issued_at')->nullable()->index();
            }

            if (! Schema::hasColumn('payments', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Не бришеме колони за да не изгубиш податоци —
            // ако треба, тука можеш рачно да drop-неш.
        });
    }
};
