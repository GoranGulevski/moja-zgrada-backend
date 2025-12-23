<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('push_logs', function (Blueprint $table) {
            $table->id();

            // 🟦 Основни податоци за пораката
            $table->string('title');
            $table->text('body');

            // 🎯 Тип на таргет (all_users, residents, admins, building, user, custom_users)
            $table->string('target_type', 50);

            // ℹ️ Дополнителни полиња за таргет (опционални)
            $table->unsignedBigInteger('building_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable(); // за "Specific user"

            // 🔢 Листа на корисници за "Multiple users"
            $table->json('user_ids')->nullable();

            // 📦 Targets JSON (пример: { "buildings": [1,2], "roles": ["resident"] })
            $table->json('targets')->nullable();

            // 🧳 Дополнителни податоци за payload (route, params, итн.)
            $table->string('route')->nullable(); // пример: "payments" (deep link)
            $table->json('data')->nullable();

            // 📝 Meta за состојба, грешки, timing, итн.
            $table->json('meta')->nullable();

            // 📊 Статистика
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);

            // 👤 Кој админ креирал
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Индекси
            $table->index('target_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_logs');
    }
};
