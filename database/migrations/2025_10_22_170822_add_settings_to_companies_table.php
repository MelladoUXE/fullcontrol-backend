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
        Schema::table('companies', function (Blueprint $table) {
            // Horarios laborales
            $table->time('work_start_time')->default('09:00:00')->after('address');
            $table->time('work_end_time')->default('18:00:00')->after('work_start_time');
            
            // Días laborables (JSON: [1,2,3,4,5] = Lunes a Viernes)
            $table->json('working_days')->default('[1,2,3,4,5]')->after('work_end_time');
            
            // Políticas de horas extras
            $table->decimal('overtime_multiplier', 3, 2)->default(1.50)->after('working_days');
            $table->integer('max_overtime_hours_per_day')->default(4)->after('overtime_multiplier');
            $table->integer('max_overtime_hours_per_week')->default(12)->after('max_overtime_hours_per_day');
            
            // Políticas de descansos
            $table->integer('min_break_minutes')->default(30)->after('max_overtime_hours_per_week');
            $table->integer('max_break_minutes')->default(120)->after('min_break_minutes');
            $table->boolean('break_required')->default(true)->after('max_break_minutes');
            
            // Festivos (JSON array de fechas)
            $table->json('holidays')->nullable()->after('break_required');
            
            // Zona horaria
            $table->string('timezone')->default('Europe/Madrid')->after('holidays');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'work_start_time',
                'work_end_time',
                'working_days',
                'overtime_multiplier',
                'max_overtime_hours_per_day',
                'max_overtime_hours_per_week',
                'min_break_minutes',
                'max_break_minutes',
                'break_required',
                'holidays',
                'timezone',
            ]);
        });
    }
};
