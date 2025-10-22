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
        Schema::create('user_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('shift_template_id')->constrained()->onDelete('cascade');
            $table->date('date'); // Fecha específica de asignación
            $table->time('start_time')->nullable(); // Puede sobrescribir el horario del template
            $table->time('end_time')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Índice único para evitar duplicados (un usuario no puede tener 2 turnos el mismo día)
            $table->unique(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_shifts');
    }
};
