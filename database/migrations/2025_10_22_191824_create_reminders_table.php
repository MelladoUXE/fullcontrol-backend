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
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // null = para todos
            $table->string('type'); // clock_in, clock_out, approve_entries, weekly_report, monthly_report
            $table->string('frequency'); // daily, weekly, monthly, custom
            $table->time('time'); // hora del recordatorio
            $table->json('days')->nullable(); // [1,2,3,4,5] para lunes-viernes, null si es diario
            $table->integer('day_of_month')->nullable(); // día del mes para recordatorios mensuales
            $table->text('message')->nullable(); // mensaje personalizado
            $table->json('recipients')->nullable(); // roles o usuarios específicos: ['admin', 'manager'] o [1,2,3]
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
