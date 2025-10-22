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
        Schema::create('shift_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Ej: "Turno Mañana", "Turno Tarde", "Turno Noche"
            $table->string('color')->default('#3b82f6'); // Color para visualización
            $table->time('start_time'); // Hora de inicio (08:00)
            $table->time('end_time'); // Hora de fin (16:00)
            $table->integer('break_minutes')->default(0); // Minutos de descanso
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shift_templates');
    }
};
